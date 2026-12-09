<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Settings;

use App\Http\Controllers\Api\ApiController;
use App\Http\Controllers\Panel\Settings\Service\ServiceSettingsController;
use App\Http\Requests\Panel\Settings\Service\SaveCustomFieldRequest;
use App\Http\Requests\Panel\Settings\Service\SaveFaultDefinitionRequest;
use App\Http\Requests\Panel\Settings\Service\SavePriceItemRequest;
use App\Http\Requests\Panel\Settings\Service\UpdateServiceSettingsRequest;
use App\Http\Requests\Panel\Settings\Service\UpdateServiceStatusRequest;
use App\Models\CustomField;
use App\Models\FaultDefinition;
use App\Models\PriceItem;
use App\Models\ServiceStatus;
use App\Services\Panel\Settings\General\SettingsService;
use App\Services\Panel\Settings\Service\CustomFieldService;
use App\Services\Panel\Settings\Service\FaultDefinitionService;
use App\Services\Panel\Settings\Service\PriceItemService;
use App\Services\Panel\Settings\Service\ServiceStatusService;
use App\Support\CustomFields\CustomFieldRegistry;
use App\Support\Service\PriceList;
use App\Support\Service\ServiceStatusRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Servis Tanımları: servis ayarları (numara biçimi, tespit zorunluluğu),
 * özel alanlar, tanımlı arızalar / hasarlar, fiyat listesi ve servis durumları.
 */
class ServiceDefinitionsController extends ApiController
{
    public function settings(SettingsService $service): JsonResponse
    {
        return $this->data($this->settingValues($service));
    }

    public function updateSettings(UpdateServiceSettingsRequest $request, SettingsService $service): JsonResponse
    {
        $service->update($request->validated(), $this->causer($request));

        return $this->done(__('Servis ayarları güncellendi.'), $this->settingValues($service));
    }

    /** Özel alanlar; `meta`: varlık türleri (customer / equipment / service + modüller) ve alan tipleri. */
    public function fields(CustomFieldRegistry $registry): JsonResponse
    {
        $entities = $registry->all();

        return response()->json([
            'data' => CustomField::query()
                ->with('category:id,name')
                ->withCount('values')
                ->whereIn('entity', array_keys($entities))
                ->ordered()
                ->orderBy('label')
                ->get()
                ->map(fn (CustomField $field): array => $this->field($field))
                ->values()
                ->all(),
            'meta' => [
                'entities' => array_values(array_map(fn (array $entity): array => [
                    'value' => $entity['key'],
                    'label' => $entity['label'],
                    'by_category' => $entity['by_category'],
                    'customer_visible' => $entity['customer_visible'],
                ], $entities)),
                'types' => collect(CustomField::TYPES)->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label])->values()->all(),
            ],
        ]);
    }

    public function storeField(SaveCustomFieldRequest $request, CustomFieldService $service): JsonResponse
    {
        $field = $service->create($request->validated(), $this->causer($request));

        return $this->done('Alan eklendi.', $this->field($field->load('category:id,name')->loadCount('values')), 201);
    }

    public function updateField(SaveCustomFieldRequest $request, CustomField $field, CustomFieldService $service): JsonResponse
    {
        $service->update($field, $request->validated(), $this->causer($request));

        return $this->done('Alan güncellendi.', $this->field($field->refresh()->load('category:id,name')->loadCount('values')));
    }

    public function destroyField(Request $request, CustomField $field, CustomFieldService $service): JsonResponse
    {
        $service->delete($field, $this->causer($request));

        return $this->done('Alan silindi.');
    }

    /** Tanımlı arızalar (`/faults`) ya da hasarlar (`/damages`); tür rotadan gelir. */
    public function faults(Request $request): JsonResponse
    {
        return $this->data(FaultDefinition::query()
            ->where('kind', $this->kind($request))
            ->with('category:id,name')
            ->ordered()
            ->orderBy('name')
            ->get()
            ->map(fn (FaultDefinition $fault): array => $this->fault($fault))
            ->values()
            ->all());
    }

    public function storeFault(SaveFaultDefinitionRequest $request, FaultDefinitionService $service): JsonResponse
    {
        $fault = $service->create([...$request->validated(), 'kind' => $this->kind($request)], $this->causer($request));

        return $this->done($this->noun($request).' eklendi.', $this->fault($fault->load('category:id,name')), 201);
    }

    public function updateFault(SaveFaultDefinitionRequest $request, FaultDefinition $definition, FaultDefinitionService $service): JsonResponse
    {
        abort_unless($definition->kind === $this->kind($request), 404);

        $service->update($definition, $request->validated(), $this->causer($request));

        return $this->done($this->noun($request).' güncellendi.', $this->fault($definition->refresh()->load('category:id,name')));
    }

    public function destroyFault(Request $request, FaultDefinition $definition, FaultDefinitionService $service): JsonResponse
    {
        abort_unless($definition->kind === $this->kind($request), 404);

        $service->delete($definition, $this->causer($request));

        return $this->done($this->noun($request).' silindi.');
    }

    /** Fiyat listesi (parça + işçilik); `q` (ad / kod), `type` (part | labor), `status` süzgeçleri. Fiyatlar kuruş, KDV hariç. */
    public function prices(Request $request, PriceItemService $service): JsonResponse
    {
        $paginator = $service->paginate([
            'q' => $request->string('q')->toString(),
            'type' => $request->string('type')->toString(),
            'status' => $request->string('status')->toString(),
        ], min(100, max(1, $request->integer('per_page', 25))));

        return $this->paginated($paginator->through(fn (PriceItem $item): array => PriceList::toArray($item)), null, $request);
    }

    public function storePrice(SavePriceItemRequest $request, PriceItemService $service): JsonResponse
    {
        $item = $service->create($request->validated(), $this->causer($request));

        return $this->done('Fiyat listesine eklendi.', PriceList::toArray($item->refresh()), 201);
    }

    public function updatePrice(SavePriceItemRequest $request, PriceItem $priceItem, PriceItemService $service): JsonResponse
    {
        $service->update($priceItem, $request->validated(), $this->causer($request));

        return $this->done('Fiyat güncellendi.', PriceList::toArray($priceItem->refresh()));
    }

    public function destroyPrice(Request $request, PriceItem $priceItem, PriceItemService $service): JsonResponse
    {
        $service->delete($priceItem, $this->causer($request));

        return $this->done('Fiyat listesinden silindi.');
    }

    /** Servis durumları (çekirdek + modül + ara durumlar); `meta.colors`: seçilebilecek renkler. */
    public function statuses(ServiceStatusRegistry $registry): JsonResponse
    {
        $registry->sync();

        return response()->json([
            'data' => ServiceStatus::query()->withCount('serviceRecords')->ordered()->get()
                ->map(fn (ServiceStatus $status): array => $this->status($status, $registry))
                ->values()
                ->all(),
            'meta' => ['colors' => UpdateServiceStatusRequest::COLORS],
        ]);
    }

    public function storeStatus(UpdateServiceStatusRequest $request, ServiceStatusService $service, ServiceStatusRegistry $registry): JsonResponse
    {
        /** @var array{name: string, color: string} $data */
        $data = $request->validated();

        $status = $service->createStatus($data, $this->causer($request));

        return $this->done('Durum eklendi.', $this->status($status->loadCount('serviceRecords'), $registry), 201);
    }

    public function updateStatus(UpdateServiceStatusRequest $request, ServiceStatus $status, ServiceStatusService $service, ServiceStatusRegistry $registry): JsonResponse
    {
        /** @var array{name: string, color: string} $data */
        $data = $request->validated();

        $service->updateStatus($status, $data, $this->causer($request));

        return $this->done('Durum güncellendi.', $this->status($status->refresh()->loadCount('serviceRecords'), $registry));
    }

    public function destroyStatus(Request $request, ServiceStatus $status, ServiceStatusService $service): JsonResponse
    {
        $service->deleteStatus($status, $this->causer($request));

        return $this->done('Durum silindi.');
    }

    /**
     * @return array<string, mixed>
     */
    private function settingValues(SettingsService $service): array
    {
        $settings = $service->all();

        return collect(ServiceSettingsController::KEYS)->mapWithKeys(fn (string $key): array => [$key => $settings[$key] ?? null])->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function field(CustomField $field): array
    {
        return [
            'id' => $field->id,
            'entity' => $field->entity,
            'label' => $field->label,
            'type' => $field->type,
            'type_label' => CustomField::TYPES[$field->type] ?? $field->type,
            'options' => $field->options ?? [],
            'required' => $field->required,
            'equipment_category_id' => $field->equipment_category_id,
            'category' => $field->category?->name,
            'show_to_customer' => $field->show_to_customer,
            'status' => $field->status->value,
            'sort_order' => $field->sort_order,
            'values_count' => (int) $field->values_count,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function fault(FaultDefinition $fault): array
    {
        return [
            'id' => $fault->id,
            'kind' => $fault->kind,
            'name' => $fault->name,
            'equipment_category_id' => $fault->equipment_category_id,
            'category' => $fault->category?->name,
            'status' => $fault->status->value,
            'sort_order' => $fault->sort_order,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function status(ServiceStatus $status, ServiceStatusRegistry $registry): array
    {
        return [
            'id' => $status->id,
            'code' => $status->code,
            'name' => $status->name,
            'color' => $status->color,
            'source' => $status->source,
            'available' => $registry->has($status->code),
            'deletable' => $status->source === ServiceStatusRegistry::CUSTOM && (int) $status->service_records_count === 0,
            'service_records_count' => (int) $status->service_records_count,
        ];
    }

    private function kind(Request $request): string
    {
        return FaultDefinition::kindFrom($request->route('kind'));
    }

    private function noun(Request $request): string
    {
        return match ($this->kind($request)) {
            FaultDefinition::DAMAGE => 'Hasar',
            FaultDefinition::CHECK => 'Kontrol maddesi',
            default => 'Arıza',
        };
    }
}
