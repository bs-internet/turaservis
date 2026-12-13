<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Service;

use App\Enums\ServiceStatusCode;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Panel\Service\ChangeServiceStatusRequest;
use App\Http\Requests\Panel\Service\DeliverServiceRequest;
use App\Http\Requests\Panel\Service\DiagnoseServiceRequest;
use App\Http\Requests\Panel\Service\IntakeServiceRecordRequest;
use App\Http\Requests\Panel\Service\ServiceTextRequest;
use App\Http\Requests\Panel\Service\UpdateServiceIntakeRequest;
use App\Http\Resources\Panel\Service\ServiceRecordResource;
use App\Http\Resources\Panel\Tools\Activity\ActivityResource;
use App\Models\Account;
use App\Models\Activity;
use App\Models\Equipment;
use App\Models\FaultDefinition;
use App\Models\ServiceRecord;
use App\Models\ServiceStatus;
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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Throwable;

/**
 * Servis kayıtları: liste, kabul, detay, durum akışı, teslim, iptal, not ve
 * arıza tespiti. Panelin ServiceRecordsController'ıyla aynı servisleri ve
 * doğrulamayı kullanır.
 */
class ServiceRecordsController extends ApiController
{
    public function __construct(
        private readonly ServiceRecordPage $page,
        private readonly ServicePhotoService $photos,
        private readonly ServiceTransitions $transitions,
        private readonly ServiceChargeService $charges,
    ) {}

    /**
     * Liste. `status`: active (varsayılan, kapanmamış hepsi) | all | durum kodu; `q`: arama.
     * `meta.statuses`: durum sekmeleri ve kayıt sayıları.
     */
    public function index(Request $request, ServiceRecordService $service, ServiceStatusRegistry $registry, ExtensionRegistry $extensions): JsonResponse
    {
        $registry->sync();

        $filters = [
            'q' => $request->string('q')->toString(),
            'status' => $request->string('status')->toString() ?: 'active',
        ];

        $counts = $extensions->applyList('service', ServiceRecord::query(), $request)
            ->selectRaw('service_status_id, count(*) as aggregate')
            ->groupBy('service_status_id')
            ->pluck('aggregate', 'service_status_id');

        $records = $service->paginate($filters, fn ($query) => $extensions->applyList('service', $query, $request));

        return $this->paginated($records, ServiceRecordResource::class, $request, [
            'filters' => $filters,
            'open_count' => $extensions->applyList('service', ServiceRecord::query(), $request)->open()->count(),
            'statuses' => ServiceStatus::query()->ordered()->get()
                ->map(fn (ServiceStatus $status): array => [
                    'code' => $status->code,
                    'name' => $status->name,
                    'color' => $status->color,
                    'count' => (int) ($counts[$status->id] ?? 0),
                ])->values()->all(),
            'extensions' => $extensions->rowsFor('service', $records->items(), $request->user()),
        ]);
    }

    /**
     * Kabul formunun seçenekleri. `serial`: seri noyla cihaz arar; `customer_q`: müşteri arar.
     */
    public function options(Request $request, ServiceStatusRegistry $registry): JsonResponse
    {
        $registry->sync();

        $serial = Equipment::normalizeSerial($request->string('serial')->toString());
        $term = trim($request->string('customer_q')->toString());

        return $this->data([
            'equipment_results' => $serial === null ? [] : Equipment::query()
                ->with(['brand:id,name', 'category:id,name', 'customer.member'])
                ->where('serial_no', 'like', '%'.addcslashes($serial, '%_\\').'%')
                ->orderByRaw('serial_no = ? desc', [$serial])
                ->orderBy('serial_no')
                ->limit(10)
                ->get()
                ->map(fn (Equipment $equipment): array => [
                    ...$this->equipmentOption($equipment),
                    'exact' => $equipment->serial_no === $serial,
                    'open_record' => $equipment->serviceRecords()->open()->first(['id', 'number'])?->only(['id', 'number']),
                ])
                ->all(),
            'customer_results' => $term === '' ? [] : Account::query()
                ->with('member')
                ->search($term)
                ->orderBy('title')
                ->limit(10)
                ->get()
                ->map(fn (Account $customer): array => $this->customerOption($customer))
                ->all(),
            'customer_types' => FormOptions::customerTypes(),
            // Kargoyla gelen cihazda seçilen firmalar (arrival_carrier_id).
            'carriers' => Cargo::options(),
            'categories' => FormOptions::categories(),
            'brands' => FormOptions::brands(),
            'accessories' => Accessories::suggestions(),
            'faults' => Faults::options(),
            'damages' => Faults::options(FaultDefinition::DAMAGE),
            'custom_fields' => [
                'service' => CustomFields::formFields(CustomFieldRegistry::SERVICE),
                'equipment' => CustomFields::formFields(CustomFieldRegistry::EQUIPMENT),
                'customer' => CustomFields::formFields(CustomFieldRegistry::CUSTOMER),
            ],
            'payment_methods' => FormOptions::paymentMethods(),
            'item_types' => FormOptions::itemTypes(),
            'tax_rates' => FormOptions::taxRates(),
            'price_items' => PriceList::options(),
            // Modüllerin kabul alanlarına verisi (`service.intake.values`), anahtar = modül.
            'extensions' => (object) hooks()->apply('service.intake.values', [], $request->user()),
        ]);
    }

    /** Servis kabulü (yeni kayıt). Fotoğraflar `photos[]` ile multipart gönderilebilir. */
    public function store(IntakeServiceRecordRequest $request, ServiceRecordService $service): JsonResponse
    {
        $causer = $this->causer($request);
        $record = $service->intake(Arr::except($request->validated(), ['photos']), $causer);
        $message = "{$record->number} numaralı servis kaydı açıldı.";

        /** @var list<UploadedFile> $files */
        $files = $request->file('photos', []);
        if ($files !== []) {
            try {
                $this->photos->add($record, $files, $causer);
            } catch (Throwable $e) {
                report($e);

                $message = "{$record->number} açıldı ancak fotoğraflar kaydedilemedi.";
            }
        }

        return $this->done($message, $this->detail($record->refresh(), $request), 201);
    }

    public function show(Request $request, ServiceRecord $record): JsonResponse
    {
        return $this->data($this->detail($record, $request));
    }

    /** Kayda yazılan işlemler (kim, ne zaman, ne değişti); en yenisi önce, en çok 100. */
    public function history(Request $request, ServiceRecord $record): JsonResponse
    {
        return $this->data($this->collection(ActivityResource::class, Activity::query()
            ->whereMorphedTo('subject', $record)
            ->with('causer')
            ->latest()
            ->limit(100)
            ->get(), $request));
    }

    public function update(UpdateServiceIntakeRequest $request, ServiceRecord $record, ServiceRecordService $service): JsonResponse
    {
        /** @var array<string, mixed> $data */
        $data = $request->validated();

        $service->updateIntake($record, $data, $this->causer($request));

        return $this->done('Kayıt bilgileri güncellendi.', $this->detail($record->refresh(), $request));
    }

    public function status(ChangeServiceStatusRequest $request, ServiceRecord $record, ServiceRecordService $service): JsonResponse
    {
        $service->changeStatus($record, $request->string('status')->toString(), $request->input('note'), $this->causer($request), $request->validated());

        $record->refresh();

        return $this->done("Durum \"{$record->status->name}\" olarak değiştirildi.", $this->detail($record, $request));
    }

    /** Kabul edilmiş kaydı işleme alır (durum: İşlemde). */
    public function start(Request $request, ServiceRecord $record, ServiceRecordService $service): JsonResponse
    {
        $request->merge(['status' => ServiceStatusCode::InProgress->value]);

        /** @var ChangeServiceStatusRequest $validated */
        $validated = app(ChangeServiceStatusRequest::class);

        $service->changeStatus($record, ServiceStatusCode::InProgress->value, $validated->input('note'), $this->causer($request), $validated->validated());

        return $this->done("{$record->number} işleme alındı.", $this->detail($record->refresh(), $request));
    }

    public function deliver(DeliverServiceRequest $request, ServiceRecord $record): JsonResponse
    {
        /** @var array<string, mixed> $data */
        $data = $request->validated();

        $this->charges->deliver($record, $data, $this->causer($request));

        return $this->done('Cihaz teslim edildi.', $this->detail($record->refresh(), $request));
    }

    public function cancel(ServiceTextRequest $request, ServiceRecord $record, ServiceRecordService $service): JsonResponse
    {
        $service->cancel($record, $request->string('text')->toString(), $this->causer($request));

        return $this->done('Servis kaydı iptal edildi.', $this->detail($record->refresh(), $request));
    }

    public function diagnose(DiagnoseServiceRequest $request, ServiceRecord $record, ServiceRecordService $service): JsonResponse
    {
        /** @var array{finding: string, work?: ?string, internal_note?: ?string} $data */
        $data = $request->validated();

        $diagnosis = $service->diagnose($record, $data, $this->causer($request));

        return $this->done($diagnosis->revision > 1 ? 'Arıza tespiti güncellendi.' : 'Arıza tespiti kaydedildi.', $this->detail($record->refresh(), $request), 201);
    }

    public function note(ServiceTextRequest $request, ServiceRecord $record, ServiceRecordService $service): JsonResponse
    {
        $service->addNote($record, $request->string('text')->toString(), $this->causer($request));

        return $this->done('Not eklendi.', $this->detail($record->refresh(), $request), 201);
    }

    /**
     * Kaydın tam görünümü: kayıt, kalemler, ödemeler, notlar, tespitler, durum
     * geçmişi, geçilebilecek durumlar, engeller, fotoğraflar, özel alanlar ve
     * modüllerin eklediği veri.
     *
     * @return array<string, mixed>
     */
    private function detail(ServiceRecord $record, Request $request): array
    {
        $props = $this->page->props($record);
        $record->load('diagnoses.user:id,name');

        return [
            ...ServiceRecordResource::make($record)->resolve($request),
            'transitions' => $props['transitions'],
            'closing_blockers' => $props['closing'],
            'blockers' => [
                'diagnosis' => $this->transitions->diagnosisBlocker($record),
                'edit' => $this->transitions->editBlocker($record),
                'items' => $this->transitions->itemBlocker($record),
                'payments' => $this->charges->paymentBlocker($record),
            ],
            'tracking_url' => $props['trackingUrl'],
            // Son teslim öncesi kontrol ("Hazır"a geçerken işaretlenen maddeler).
            'delivery_check' => DeliveryChecks::latest($record),
            'photos' => $this->photos->list($record),
            'custom_fields' => (object) CustomFields::values(CustomFieldRegistry::SERVICE, $record->id),
            'custom_fields_display' => CustomFields::display(CustomFieldRegistry::SERVICE, $record->id),
            'extensions' => $props['extensions'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function equipmentOption(Equipment $equipment): array
    {
        return [
            'id' => $equipment->id,
            'label' => $equipment->label(),
            'serial_no' => $equipment->serial_no,
            'category_id' => $equipment->equipment_category_id,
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
}
