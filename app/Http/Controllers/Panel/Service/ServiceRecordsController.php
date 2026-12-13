<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel\Service;

use App\Enums\ServiceStatusCode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Service\ChangeServiceStatusRequest;
use App\Http\Requests\Panel\Service\DeliverServiceRequest;
use App\Http\Requests\Panel\Service\DiagnoseServiceRequest;
use App\Http\Requests\Panel\Service\IntakeServiceRecordRequest;
use App\Http\Requests\Panel\Service\ServiceTextRequest;
use App\Http\Requests\Panel\Service\UpdateServiceIntakeRequest;
use App\Http\Resources\PaginatedResource;
use App\Http\Resources\Panel\Service\ServiceRecordResource;
use App\Http\Resources\Panel\Tools\Activity\ActivityResource;
use App\Models\Account;
use App\Models\Activity;
use App\Models\Equipment;
use App\Models\FaultDefinition;
use App\Models\ServiceItem;
use App\Models\ServiceRecord;
use App\Models\ServiceStatus;
use App\Models\User;
use App\Services\Panel\Service\ServiceChargeService;
use App\Services\Panel\Service\ServicePhotoService;
use App\Services\Panel\Service\ServiceRecordService;
use App\Support\CustomFields\CustomFieldRegistry;
use App\Support\CustomFields\CustomFields;
use App\Support\Options\FormOptions;
use App\Support\Phone\PhoneNumber;
use App\Support\Registry\ExtensionRegistry;
use App\Support\Service\Accessories;
use App\Support\Service\Cargo;
use App\Support\Service\DeliveryChecks;
use App\Support\Service\Faults;
use App\Support\Service\PriceList;
use App\Support\Service\ServiceRecordPage;
use App\Support\Service\ServiceStatusRegistry;
use App\Support\Service\ServiceTransitions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class ServiceRecordsController extends Controller
{
    public function index(Request $request, ServiceRecordService $service, ServiceStatusRegistry $registry, ExtensionRegistry $extensions): Response
    {
        $registry->sync();

        $filters = [
            'q' => $request->string('q')->toString(),
            'status' => $request->string('status')->toString() ?: 'active',
        ];

        // Sayılar da modül daraltmalarına uyar (ör. yalnız bana atananlar).
        $counts = $extensions->applyList('service', ServiceRecord::query(), $request)
            ->selectRaw('service_status_id, count(*) as aggregate')
            ->groupBy('service_status_id')
            ->pluck('aggregate', 'service_status_id');

        $statuses = ServiceStatus::query()->ordered()->get();

        $records = $service->paginate($filters, fn ($query) => $extensions->applyList('service', $query, $request));
        // Kaynağa çevrilmeden önce: PaginatedResource sayfalayıcının öğelerini dönüştürür.
        $rowExtensions = $extensions->rowsFor('service', $records->items(), $request->user());

        return Inertia::render('panel/service/index', [
            'records' => PaginatedResource::make($records, ServiceRecordResource::class, $request),
            'filters' => $filters,
            // Modüllerin eklediği sütun / filtre / eylemler ve satır değerleri.
            'extensions' => $extensions->listMeta('service', $request),
            'rowExtensions' => $rowExtensions,
            // Durum sekmeleri: kayıt sayısıyla. "Serviste" (active) = kapanmamış hepsi.
            'tabs' => $statuses
                ->filter(fn (ServiceStatus $status): bool => $registry->has($status->code) || (int) ($counts[$status->id] ?? 0) > 0)
                ->map(fn (ServiceStatus $status): array => [
                    'code' => $status->code,
                    'name' => $status->name,
                    'color' => $status->color,
                    'count' => (int) ($counts[$status->id] ?? 0),
                ])
                ->values(),
            'openCount' => $extensions->applyList('service', ServiceRecord::query(), $request)->open()->count(),
        ]);
    }

    public function create(Request $request, ServiceStatusRegistry $registry): Response|RedirectResponse
    {
        $registry->sync();

        $term = $request->string('customer_q')->toString();
        $serial = Equipment::normalizeSerial($request->string('serial')->toString());
        $customer = Account::query()->with('member')->find($request->string('customer')->toString());
        // Cihaz kartındaki "Servis kayıt": cihaz seçili gelir.
        $preselected = Equipment::query()
            ->with(['brand:id,name', 'category:id,name', 'customer.member'])
            ->find($request->string('equipment')->toString());

        // Serviste olan cihaza ikinci kayıt açılmaz: açık kayda gidilir.
        $openRecord = $preselected?->serviceRecords()->open()->first(['id', 'number']);
        if ($openRecord !== null) {
            return to_route('panel.service.show', $openRecord)->with('toast', [
                'type' => 'info',
                'message' => "Bu cihaz zaten serviste ({$openRecord->number}); açık kaydı açıldı.",
            ]);
        }

        return Inertia::render('panel/service/create', [
            // Kabul cihazdan başlar: seri no araması (partial reload:
            // only=['equipmentResults']). Tam eşleşme en üstte gelir.
            'equipmentResults' => fn (): array => $serial === null ? [] : Equipment::query()
                ->with(['brand:id,name', 'category:id,name', 'customer.member'])
                ->where('serial_no', 'like', '%'.addcslashes($serial, '%_\\').'%')
                // Serviste olan cihaza kayıt açılmaz: listede çıkmaz.
                ->whereDoesntHave('serviceRecords', fn ($query) => $query->open())
                ->orderByRaw('serial_no = ? desc', [$serial])
                ->orderBy('serial_no')
                ->limit(6)
                ->get()
                ->map(fn (Equipment $e): array => $this->equipmentOption($e, $e->serial_no === $serial))
                ->all(),
            // Okutulan seri no serviste olan bir cihazınsa "yeni cihaz"
            // önerilmez; açık kaydın numarası bildirilir.
            'inService' => fn (): ?array => $serial === null ? null : ServiceRecord::query()
                ->open()
                ->whereHas('equipment', fn ($query) => $query->where('serial_no', $serial))
                ->first(['id', 'number'])
                ?->only(['id', 'number']),
            'preselected' => $preselected === null ? null : $this->equipmentOption($preselected, true),
            // Üst çubuktaki "Seri no okut": kabul bu seri noyla başlar (tam
            // eşleşen cihaz seçilir, eşleşme yoksa yeni cihaz formu açılır).
            'initialSerial' => $preselected === null ? $serial : null,
            // Yeni cihazda müşteri araması (only=['customerResults']).
            'customerResults' => fn (): array => trim($term) === '' ? [] : Account::query()
                ->with('member')
                ->search($term)
                ->orderBy('title')
                ->limit(8)
                ->get()
                ->map(fn (Account $c): array => $this->customerOption($c))
                ->all(),
            'selectedCustomer' => $customer === null ? null : $this->customerOption($customer),
            'customerTypes' => FormOptions::customerTypes(),
            'categories' => FormOptions::categories(),
            // Kargoyla gelen cihazda seçilen firmalar.
            'carriers' => Cargo::options(),
            'brands' => FormOptions::brands(),
            // Partial reload (seri no / müşteri araması) öneri listesini istemez.
            'accessoryOptions' => fn (): array => Accessories::suggestions(),
            // Tanımlı arızalar; cihazın kategorisine göre ön yüzde süzülür.
            'faultOptions' => fn (): array => Faults::options(),
            'damageOptions' => fn (): array => Faults::options(FaultDefinition::DAMAGE),
            // Özel alanlar (kategoriye göre ön yüzde süzülür).
            'customFields' => fn (): array => [
                'service' => CustomFields::formFields(CustomFieldRegistry::SERVICE),
                'equipment' => CustomFields::formFields(CustomFieldRegistry::EQUIPMENT),
                'customer' => CustomFields::formFields(CustomFieldRegistry::CUSTOMER),
            ],
            // Modüllerin kabul alanlarına verisi (ör. Ekip: teknisyen listesi);
            // `service.intake.fields` yuvasında `context` olarak okunur.
            'intakeExtensions' => fn (): object => (object) hooks()->apply('service.intake.values', [], $request->user()),
        ]);
    }

    public function store(IntakeServiceRecordRequest $request, ServiceRecordService $service, ServicePhotoService $photos): RedirectResponse
    {
        $causer = $this->causer($request);
        $record = $service->intake(Arr::except($request->validated(), ['photos']), $causer);

        $toast = ['type' => 'success', 'message' => "{$record->number} numaralı servis kaydı açıldı."];

        /** @var list<UploadedFile> $files */
        $files = $request->file('photos', []);
        if ($files !== []) {
            // Kayıt açılmıştır: fotoğraf kaydedilemezse kayıt kaybolmaz.
            try {
                $photos->add($record, $files, $causer);
            } catch (Throwable $e) {
                report($e);

                $toast = ['type' => 'warning', 'message' => "{$record->number} açıldı ancak fotoğraflar kaydedilemedi; kayıt detayından yeniden çekin."];
            }
        }

        // "Kaydet ve yazdır": fiş adresi bir kerelik flash ile döner; ön yüz
        // tıklamada açtığı yeni sekmeye yükler.
        if ($request->boolean('print')) {
            Inertia::flash('receipt', route('panel.service.receipt', ['record' => $record->id, 'type' => 'intake', 'print' => 1]));
        }

        return to_route('panel.service.index')->with('toast', $toast);
    }

    /** Açık kaydı işleme alır ve detayını açar. */
    public function start(ChangeServiceStatusRequest $request, ServiceRecord $record, ServiceRecordService $service): RedirectResponse
    {
        $service->changeStatus($record, ServiceStatusCode::InProgress->value, null, $this->causer($request), $request->validated());

        return to_route('panel.service.show', $record)
            ->with('toast', ['type' => 'success', 'message' => "{$record->number} işleme alındı."]);
    }

    public function show(ServiceRecord $record, ServiceRecordPage $page, ServicePhotoService $photos, ServiceTransitions $transitions): Response
    {
        $record->load('diagnoses.user:id,name');

        return $page->render('panel/service/show', $record, [
            'diagnosisBlocker' => $transitions->diagnosisBlocker($record),
            'editBlocker' => $transitions->editBlocker($record),
            // Son teslim öncesi kontrol ("Hazır"a geçerken işaretlenen maddeler).
            'deliveryCheck' => fn (): ?array => DeliveryChecks::latest($record),
            'photos' => $photos->list($record),
            'photoLimit' => ServicePhotoService::LIMIT,
            'accessoryOptions' => fn (): array => Accessories::suggestions(),
            'faultOptions' => fn (): array => Faults::options(),
            'damageOptions' => fn (): array => Faults::options(FaultDefinition::DAMAGE),
            'customFields' => CustomFields::formFields(CustomFieldRegistry::SERVICE),
            'customFieldValues' => (object) CustomFields::values(CustomFieldRegistry::SERVICE, $record->id),
            'customFieldDisplay' => CustomFields::display(CustomFieldRegistry::SERVICE, $record->id),
        ]);
    }

    public function charges(ServiceRecord $record, ServiceRecordPage $page, ServiceTransitions $transitions): Response
    {
        return $page->render('panel/service/charges', $record, [
            'itemBlocker' => $transitions->itemBlocker($record),
            'itemTypes' => FormOptions::itemTypes(),
            'taxRates' => FormOptions::taxRates(),
            // Kalem formundaki "Fiyat listesinden seç" (kullanımdaki kalemler).
            'priceItems' => fn (): array => PriceList::options(),
            // Kalem düzenleme formunda modül alanlarının başlangıç değerleri
            // (service.item.form.values), kalem kimliğine göre.
            'itemExtensions' => (object) $record->loadMissing('items')->items
                ->mapWithKeys(fn (ServiceItem $item): array => [
                    $item->id => (object) hooks()->apply('service.item.form.values', [], $item),
                ])
                ->all(),
        ]);
    }

    /** Ödemeler sekmesi: tahsilat yalnız teslime hazır / teslim edilmiş kayıtta girilir. */
    public function payments(ServiceRecord $record, ServiceRecordPage $page, ServiceChargeService $charges): Response
    {
        return $page->render('panel/service/payments', $record, [
            'paymentBlocker' => $charges->paymentBlocker($record),
        ]);
    }

    public function notes(ServiceRecord $record, ServiceRecordPage $page): Response
    {
        return $page->render('panel/service/notes', $record);
    }

    public function history(ServiceRecord $record, ServiceRecordPage $page): Response
    {
        return $page->render('panel/service/history', $record, [
            // Kayda yazılan her işlem (kim, ne zaman, ne değişti).
            'activities' => ActivityResource::collection(
                Activity::query()
                    ->whereMorphedTo('subject', $record)
                    ->with('causer')
                    ->latest()
                    ->limit(100)
                    ->get(),
            ),
        ]);
    }

    public function update(UpdateServiceIntakeRequest $request, ServiceRecord $record, ServiceRecordService $service): RedirectResponse
    {
        /** @var array<string, mixed> $data */
        $data = $request->validated();

        $service->updateIntake($record, $data, $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => 'Kayıt bilgileri güncellendi.']);
    }

    public function status(ChangeServiceStatusRequest $request, ServiceRecord $record, ServiceRecordService $service): RedirectResponse
    {
        $service->changeStatus($record, $request->string('status')->toString(), $request->input('note'), $this->causer($request), $request->validated());

        return back()->with('toast', ['type' => 'success', 'message' => "Durum \"{$record->status->name}\" olarak değiştirildi."]);
    }

    public function deliver(DeliverServiceRequest $request, ServiceRecord $record, ServiceChargeService $charges): RedirectResponse
    {
        /** @var array<string, mixed> $data */
        $data = $request->validated();

        // Kalan borç teslim penceresinde sorulur; ödeme girildiyse tahsilat olarak kaydedilir.
        $charges->deliver($record, $data, $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => 'Cihaz teslim edildi.']);
    }

    public function cancel(ServiceTextRequest $request, ServiceRecord $record, ServiceRecordService $service): RedirectResponse
    {
        $service->cancel($record, $request->string('text')->toString(), $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => 'Servis kaydı iptal edildi.']);
    }

    /** Arıza tespiti: her kayıt yeni sürüm; önceki tespit geçmişte kalır. */
    public function diagnose(DiagnoseServiceRequest $request, ServiceRecord $record, ServiceRecordService $service): RedirectResponse
    {
        /** @var array{finding: string, work?: ?string, internal_note?: ?string} $data */
        $data = $request->validated();

        $diagnosis = $service->diagnose($record, $data, $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => $diagnosis->revision > 1 ? 'Arıza tespiti güncellendi.' : 'Arıza tespiti kaydedildi.']);
    }

    public function note(ServiceTextRequest $request, ServiceRecord $record, ServiceRecordService $service): RedirectResponse
    {
        $service->addNote($record, $request->string('text')->toString(), $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => 'Not eklendi.']);
    }

    /**
     * Kabulde seçilebilen cihaz: müşterisiyle; açık servisi varsa numarası
     * (yeniden kabulde uyarılır).
     *
     * @return array<string, mixed>
     */
    private function equipmentOption(Equipment $equipment, bool $exact): array
    {
        return [
            'id' => $equipment->id,
            'label' => $equipment->label(),
            'serial_no' => $equipment->serial_no,
            'category_id' => $equipment->equipment_category_id,
            'exact' => $exact,
            'customer' => $equipment->customer === null ? null : $this->customerOption($equipment->customer),
        ];
    }

    /**
     * @return array{id: string, name: string, type: string, phone: ?string, email: ?string}
     */
    private function customerOption(Account $customer): array
    {
        return [
            'id' => $customer->id,
            'name' => (string) ($customer->title ?? $customer->member?->name),
            'type' => $customer->type->value,
            'phone' => PhoneNumber::format($customer->member?->phone),
            'email' => $customer->member?->email,
        ];
    }

    private function causer(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
