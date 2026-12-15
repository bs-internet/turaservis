<?php

declare(strict_types=1);

namespace App\Services\Panel\Service;

use App\Enums\CustomerType;
use App\Enums\ServiceStatusCode;
use App\Events\Panel\Equipment\EquipmentCreatedEvent;
use App\Events\Panel\Equipment\EquipmentTransferredEvent;
use App\Events\Panel\Service\ServiceCancelledEvent;
use App\Events\Panel\Service\ServiceDeliveredEvent;
use App\Events\Panel\Service\ServiceDiagnosedEvent;
use App\Events\Panel\Service\ServiceNoteAddedEvent;
use App\Events\Panel\Service\ServiceRecordCreatedEvent;
use App\Events\Panel\Service\ServiceRecordUpdatedEvent;
use App\Events\Panel\Service\ServiceStatusChangedEvent;
use App\Exceptions\ServiceGuardException;
use App\Models\Account;
use App\Models\Equipment;
use App\Models\ServiceDiagnosis;
use App\Models\ServiceNote;
use App\Models\ServiceRecord;
use App\Models\ServiceStatus;
use App\Models\User;
use App\Services\Panel\Equipment\EquipmentCatalogService;
use App\Services\Panel\Members\MemberService;
use App\Support\Activity\AttributeChanges;
use App\Support\CustomFields\CustomFieldRegistry;
use App\Support\CustomFields\CustomFields;
use App\Support\Service\Cargo;
use App\Support\Service\ServiceNumberGenerator;
use App\Support\Service\ServiceTransitions;
use App\Support\Service\TrackingAccess;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Servis kaydının yaşam döngüsü: kabul → durum geçişleri → teslim / iptal.
 *
 * Kabul tek bir transaction'dır: müşteri ve cihaz formda yeni girildiyse
 * kayıtla birlikte oluşur; biri hata verirse hiçbiri yazılmaz.
 */
class ServiceRecordService
{
    public function __construct(
        private readonly ServiceNumberGenerator $numbers,
        private readonly ServiceTransitions $transitions,
        private readonly MemberService $members,
        private readonly EquipmentCatalogService $catalog,
    ) {}

    /**
     * @param  array{q?: string, status?: string}  $filters
     * @param  (Closure(Builder<ServiceRecord>): mixed)|null  $extend
     * @return LengthAwarePaginator<int, ServiceRecord>
     */
    public function paginate(array $filters, ?Closure $extend = null): LengthAwarePaginator
    {
        $status = (string) ($filters['status'] ?? '');

        return ServiceRecord::query()
            // Modül daraltmaları ve filtreleri (ExtensionRegistry::applyList).
            ->when($extend !== null, fn ($query) => $extend($query))
            ->with(['customer:id,title,type', 'customer.member:id,account_id,name,phone,email', 'equipment.brand:id,name', 'equipment.category:id,name', 'status', 'cargoDelivery:id,service_record_id'])
            ->search($filters['q'] ?? null)
            // "active" = serviste olanların hepsi (kapanmamış); diğerleri durum kodu.
            ->when($status === 'active', fn ($query) => $query->open())
            ->when($status !== '' && $status !== 'active' && $status !== 'all', fn ($query) => $query->withStatusCode($status))
            ->latest('received_at')
            ->paginate(25)
            ->withQueryString();
    }

    /**
     * Servis kayıtü.
     *
     * @param  array<string, mixed>  $data  IntakeServiceRecordRequest::validated()
     */
    public function intake(array $data, User $causer): ServiceRecord
    {
        return DB::transaction(function () use ($data, $causer): ServiceRecord {
            // Kayıt cihaz üzerinden açılır: kayıtlı cihazın müşterisi
            // cihazdan gelir; yeni cihazda müşteri seçilir ya da eklenir.
            if (! empty($data['equipment_id'])) {
                // Cihaz satırı kilitlenir: aynı cihaza eşzamanlı iki kabul açılmaz.
                $equipment = Equipment::query()->lockForUpdate()->with('customer')->findOrFail($data['equipment_id']);

                $openNumber = $equipment->serviceRecords()->open()->value('number');
                if ($openNumber !== null) {
                    throw new ServiceGuardException("Bu cihaz zaten serviste ({$openNumber}). Aynı cihaza ikinci kayıt açılamaz; açık kayıt üzerinden devam edin.");
                }

                // Devir: cihaz el değiştirdi, yeni sahibi seçildi ya da eklendi.
                // Eski servis kayıtları eski sahibinde kalır.
                if (! empty($data['transfer'])) {
                    $customer = $this->resolveCustomer($data, $causer);
                    $this->transferEquipment($equipment, $customer, $causer);
                } else {
                    $customer = $equipment->customer ?? throw new ServiceGuardException('Cihazın müşteri kaydı bulunamadı.');
                }
            } else {
                $customer = $this->resolveCustomer($data, $causer);
                $equipment = $this->createEquipment($data, $customer, $causer);
            }

            $open = ServiceStatus::query()->where('code', ServiceStatusCode::Open->value)->firstOrFail();

            $record = ServiceRecord::query()->create([
                'number' => $this->numbers->next(),
                'account_id' => $customer->id,
                'equipment_id' => $equipment->id,
                'service_status_id' => $open->id,
                'received_by' => $causer->id,
                'complaint' => $data['complaint'] ?? '',
                'faults' => $data['faults'] ?? null,
                'damages' => $data['damages'] ?? null,
                'accessories' => $data['accessories'] ?? null,
                'tracking_code' => TrackingAccess::generate(),
                'intake_note' => $data['intake_note'] ?? null,
                'dropoff_name' => $data['dropoff_name'] ?? null,
                'dropoff_phone' => filled($data['dropoff_name'] ?? null) ? ($data['dropoff_phone'] ?? null) : null,
                'dropoff_relation' => filled($data['dropoff_name'] ?? null) ? ($data['dropoff_relation'] ?? null) : null,
                'received_at' => now(),
                // Kargoyla geldiyse firma adı dondurulur; getiren künyesi boşalır.
                ...Cargo::arrival($data),
            ]);

            $record->statusChanges()->create([
                'from_code' => null,
                'from_name' => null,
                'to_code' => $open->code,
                'to_name' => $open->name,
                'changed_by' => $causer->id,
                'changed_at' => $record->received_at,
            ]);

            // Yeni yazılan aksesuar adları Aksesuarlar listesine eklenir.
            $this->catalog->rememberAccessories($record->accessories, $causer);
            CustomFields::save(CustomFieldRegistry::SERVICE, $record->id, $data['custom_fields'] ?? null, $equipment->equipment_category_id);

            ServiceRecordCreatedEvent::dispatch($record, $causer, $data);

            return $record;
        });
    }

    /**
     * Kayıt bilgilerini düzeltir (şikâyet, tanımlı arızalar, aksesuarlar, kayıt notu).
     *
     * @param  array<string, mixed>  $data  UpdateServiceIntakeRequest::validated()
     */
    public function updateIntake(ServiceRecord $record, array $data, User $causer): void
    {
        DB::transaction(function () use ($record, $data, $causer): void {
            $this->lock($record);
            $blocker = $this->transitions->editBlocker($record);

            if ($blocker !== null) {
                throw new ServiceGuardException($blocker);
            }

            // Kargo alanları yalnız işaretle birlikte (Cargo::arrival) yazılır.
            $record->fill([...array_diff_key($data, array_flip(['arrival_carrier_id', 'arrival_tracking_number'])), 'complaint' => $data['complaint'] ?? '']);

            if (array_key_exists('dropoff_name', $data) && blank($data['dropoff_name'])) {
                $record->fill(['dropoff_phone' => null, 'dropoff_relation' => null]);
            }

            if (array_key_exists('arrived_by_cargo', $data)) {
                $record->fill(Cargo::arrival($data));
            }
            $changes = AttributeChanges::pending($record);
            $record->save();
            $changes = [
                ...$changes,
                ...CustomFields::save(CustomFieldRegistry::SERVICE, $record->id, $data['custom_fields'] ?? null, $record->equipment()->withTrashed()->value('equipment_category_id')),
            ];

            if ($changes !== []) {
                $this->catalog->rememberAccessories($record->accessories, $causer);
                ServiceRecordUpdatedEvent::dispatch($record, $causer, $changes);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $input  Doğrulanmış istek (modül alanları `extensions` içinde).
     */
    public function changeStatus(ServiceRecord $record, string $to, ?string $note, User $causer, array $input = []): void
    {
        DB::transaction(function () use ($record, $to, $note, $causer, $input): void {
            $this->lock($record);
            $blockers = $this->transitions->blockers($record, $to);

            if ($blockers !== []) {
                throw new ServiceGuardException($blockers[0]);
            }

            // Teslim öncesi kontrol (doğrulanmış; maddeler ad olarak saklanır).
            if ($to === ServiceStatusCode::Ready->value && is_array($input['checks'] ?? null) && $input['checks'] !== []) {
                $record->checks()->create([
                    'user_id' => $causer->id,
                    'items' => array_values(array_unique(array_map('strval', $input['checks']))),
                    'note' => $input['check_note'] ?? null,
                ]);
            }

            $this->moveTo($record, ServiceStatus::query()->where('code', $to)->firstOrFail(), $note, $causer, $input);
        });
    }

    /**
     * @param  array{recipient_name: string, recipient_phone?: ?string, recipient_relation?: ?string, note?: ?string}  $data
     */
    public function deliver(ServiceRecord $record, array $data, User $causer): void
    {
        DB::transaction(function () use ($record, $data, $causer): void {
            $this->lock($record);
            $blockers = $this->transitions->closingBlockers($record, ServiceTransitions::ACTION_DELIVER);

            if ($blockers !== []) {
                throw new ServiceGuardException($blockers[0]);
            }

            $now = now();

            $delivery = $record->delivery()->create([
                ...Cargo::delivery($data),
                // Kargoda alıcı boşsa müşterinin adı.
                'recipient_name' => filled($data['recipient_name'] ?? null) ? $data['recipient_name'] : (string) $record->customer()->value('title'),
                'recipient_phone' => $data['recipient_phone'] ?? null,
                'recipient_relation' => $data['recipient_relation'] ?? null,
                'note' => $data['note'] ?? null,
                'delivered_by' => $causer->id,
                'delivered_at' => $now,
            ]);

            $record->delivered_at = $now;
            $this->moveTo($record, ServiceStatus::query()->where('code', ServiceStatusCode::Delivered->value)->firstOrFail(), null, $causer);

            ServiceDeliveredEvent::dispatch($record, $delivery, $causer, $data);
        });
    }

    public function cancel(ServiceRecord $record, string $reason, User $causer): void
    {
        DB::transaction(function () use ($record, $reason, $causer): void {
            $this->lock($record);
            $blockers = $this->transitions->closingBlockers($record, ServiceTransitions::ACTION_CANCEL);

            if ($blockers !== []) {
                throw new ServiceGuardException($blockers[0]);
            }

            $record->cancelled_at = now();
            $record->cancel_reason = $reason;
            $this->moveTo($record, ServiceStatus::query()->where('code', ServiceStatusCode::Cancelled->value)->firstOrFail(), $reason, $causer);

            ServiceCancelledEvent::dispatch($record, $causer);
        });
    }

    public function addNote(ServiceRecord $record, string $note, User $causer): ServiceNote
    {
        return DB::transaction(function () use ($record, $note, $causer): ServiceNote {
            $model = $record->notes()->create([
                'user_id' => $causer->id,
                'note' => $note,
            ]);

            ServiceNoteAddedEvent::dispatch($record, $model, $causer);

            return $model;
        });
    }

    /**
     * Arıza tespitini girer ya da günceller. Her giriş yeni sürümdür; önceki
     * tespit geçmiş olarak kalır. Kayıt işleme alınmış ve açık olmalı.
     *
     * @param  array{finding: string, work?: ?string, internal_note?: ?string}  $data
     */
    public function diagnose(ServiceRecord $record, array $data, User $causer): ServiceDiagnosis
    {
        return DB::transaction(function () use ($record, $data, $causer): ServiceDiagnosis {
            $this->lock($record);
            $blocker = $this->transitions->diagnosisBlocker($record);

            if ($blocker !== null) {
                throw new ServiceGuardException($blocker);
            }

            $diagnosis = $record->diagnoses()->create([
                'revision' => (int) $record->diagnoses()->max('revision') + 1,
                'user_id' => $causer->id,
                'finding' => $data['finding'],
                'work' => $data['work'] ?? null,
                'internal_note' => $data['internal_note'] ?? null,
            ]);

            ServiceDiagnosedEvent::dispatch($record, $diagnosis, $causer);

            return $diagnosis;
        });
    }

    /**
     * Kaydı işlem boyunca kilitler ve en güncel hâlini yükler. Durum, teslim,
     * iptal, kalem ve tahsilat işlemleri bunun içinde denetlenir; aynı anda
     * gelen iki istek (çift tıklama, iki personel) sırayla işlenir ve ikincisi
     * güncel duruma göre reddedilir. Açık bir DB::transaction içinde çağrılır.
     */
    public function lock(ServiceRecord $record): void
    {
        ServiceRecord::query()->whereKey($record->getKey())->lockForUpdate()->value('id');
        $record->refresh();
    }

    /**
     * Kilitler ve kapanmış kayıtta işlemi durdurur.
     */
    public function lockOpen(ServiceRecord $record): void
    {
        $this->lock($record);
        $this->ensureOpen($record);
    }

    public function ensureOpen(ServiceRecord $record): void
    {
        if ($record->isClosed()) {
            throw new ServiceGuardException('Kapanmış servis kaydı değiştirilemez.');
        }
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function moveTo(ServiceRecord $record, ServiceStatus $to, ?string $note, User $causer, array $input = []): void
    {
        $from = $record->status;

        $record->service_status_id = $to->id;
        $record->save();
        $record->setRelation('status', $to);

        $change = $record->statusChanges()->create([
            'from_code' => $from?->code,
            'from_name' => $from?->name,
            'to_code' => $to->code,
            'to_name' => $to->name,
            'note' => $note,
            'changed_by' => $causer->id,
            'changed_at' => now(),
        ]);

        ServiceStatusChangedEvent::dispatch($record, $change, $causer, $input);
    }

    /**
     * Cihazın sahibini değiştirir (devir). Aynı sahibe devir yok sayılır.
     */
    public function transferEquipment(Equipment $equipment, Account $to, User $causer): void
    {
        if ($equipment->account_id === $to->id) {
            return;
        }

        $from = $equipment->customer;
        $equipment->account_id = $to->id;
        $equipment->save();
        $equipment->setRelation('customer', $to);

        EquipmentTransferredEvent::dispatch($equipment, $from, $to, $causer);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolveCustomer(array $data, User $causer): Account
    {
        if (! empty($data['account_id'])) {
            return Account::query()->findOrFail($data['account_id']);
        }

        /** @var array<string, mixed> $input */
        $input = $data['customer'];

        // Yeni müşteri, Müşteriler ekranındaki kayıtla aynı kapıdan geçer
        // (member kullanıcı + hesap); üyeliği kapalı başlar.
        $type = $input['type'] ?? CustomerType::Individual->value;
        $corporate = $type === CustomerType::Corporate->value;

        $member = $this->members->create([
            'type' => $type,
            'name' => $input['name'],
            'phone' => $input['phone'] ?? null,
            'email' => $input['email'] ?? null,
            'custom_fields' => $input['custom_fields'] ?? null,
            // Kurumsalda unvan, vergi no ve cihazı getiren yetkili de kaydedilir.
            'legal_name' => $corporate ? ($input['legal_name'] ?? null) : null,
            'tax_number' => $corporate ? ($input['tax_number'] ?? null) : null,
            'contacts' => $corporate && filled($input['contact_name'] ?? null) ? [[
                'name' => $input['contact_name'],
                'position' => $input['contact_position'] ?? null,
                'phone' => $input['contact_phone'] ?? null,
            ]] : [],
        ], $causer);

        /** @var Account $account */
        $account = $member->account;

        return $account;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createEquipment(array $data, Account $customer, User $causer): Equipment
    {
        /** @var array<string, mixed> $input */
        $input = $data['equipment'];
        $serial = Equipment::normalizeSerial($input['serial_no'] ?? null);

        // Seri no kayıtlıysa (silinmiş olsa da) yeni cihaz açılmaz.
        if ($serial !== null && Equipment::withTrashed()->where('serial_no', $serial)->exists()) {
            throw new ServiceGuardException("{$serial} seri numaralı cihaz zaten kayıtlı. Seri no ile sorgulayıp seçin.");
        }

        $equipment = Equipment::query()->create([
            'account_id' => $customer->id,
            'equipment_category_id' => $input['equipment_category_id'] ?? null,
            'equipment_brand_id' => $input['equipment_brand_id'] ?? null,
            'model' => $input['model'] ?? null,
            'serial_no' => $serial,
        ]);
        CustomFields::save(CustomFieldRegistry::EQUIPMENT, $equipment->id, $input['custom_fields'] ?? null, $equipment->equipment_category_id);

        EquipmentCreatedEvent::dispatch($equipment, $causer);

        return $equipment;
    }
}
