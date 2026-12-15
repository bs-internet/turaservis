<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Equipment;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Panel\Equipment\SaveEquipmentRequest;
use App\Http\Resources\Panel\Equipment\EquipmentResource;
use App\Http\Resources\Panel\Service\ServiceRecordResource;
use App\Models\Equipment;
use App\Services\Panel\Equipment\EquipmentService;
use App\Support\CustomFields\CustomFieldRegistry;
use App\Support\CustomFields\CustomFields;
use App\Support\Options\FormOptions;
use App\Support\Registry\ExtensionRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Cihazlar. Cihaz her zaman bir müşteriye (`account_id`, müşteri kartı) bağlıdır;
 * sahibi yalnız servis kabulündeki devirle değişir.
 */
class EquipmentController extends ApiController
{
    /** Liste. Süzgeçler: `q`, `category` (kategori id), `brand` (marka id). */
    public function index(Request $request, EquipmentService $service, ExtensionRegistry $extensions): JsonResponse
    {
        $filters = [
            'q' => $request->string('q')->toString(),
            'category' => $request->string('category')->toString(),
            'brand' => $request->string('brand')->toString(),
        ];

        $equipment = $service->paginate($filters, fn ($query) => $extensions->applyList('equipment', $query, $request));

        return $this->paginated($equipment, EquipmentResource::class, $request, [
            'filters' => $filters,
            'extensions' => $extensions->rowsFor('equipment', $equipment->items(), $request->user()),
        ]);
    }

    /** Cihaz formunun seçenekleri. */
    public function options(): JsonResponse
    {
        return $this->data([
            'categories' => FormOptions::categories(),
            'brands' => FormOptions::brands(),
            'custom_fields' => CustomFields::formFields(CustomFieldRegistry::EQUIPMENT),
            'extensions' => (object) hooks()->apply('equipment.form.values', [], null),
        ]);
    }

    public function store(SaveEquipmentRequest $request, EquipmentService $service): JsonResponse
    {
        $equipment = $service->create($request->validated(), $this->causer($request));

        return $this->done('Cihaz kaydedildi.', $this->detail($equipment, $request), 201);
    }

    public function show(Request $request, Equipment $equipment): JsonResponse
    {
        return $this->data($this->detail($equipment, $request));
    }

    public function update(SaveEquipmentRequest $request, Equipment $equipment, EquipmentService $service): JsonResponse
    {
        $service->update($equipment, $request->validated(), $this->causer($request));

        return $this->done('Cihaz güncellendi.', $this->detail($equipment->refresh(), $request));
    }

    public function destroy(Request $request, Equipment $equipment, EquipmentService $service): JsonResponse
    {
        $service->delete($equipment, $this->causer($request));

        return $this->done('Cihaz silindi.');
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(Equipment $equipment, Request $request): array
    {
        $equipment->load(['customer.member:id,account_id,name', 'category.parent:id,name', 'brand:id,name'])->loadCount('serviceRecords');

        return [
            ...EquipmentResource::make($equipment)->resolve($request),
            'custom_fields' => (object) CustomFields::values(CustomFieldRegistry::EQUIPMENT, $equipment->id),
            'custom_fields_display' => CustomFields::display(CustomFieldRegistry::EQUIPMENT, $equipment->id),
            'service_records' => $this->collection(ServiceRecordResource::class, $equipment->serviceRecords()->with(['status', 'cargoDelivery:id,service_record_id'])->latest('received_at')->get(), $request),
            'extensions' => app(ExtensionRegistry::class)->detailFor('equipment', $equipment, $request),
        ];
    }
}
