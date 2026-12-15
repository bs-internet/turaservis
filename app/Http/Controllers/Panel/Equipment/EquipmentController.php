<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel\Equipment;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Equipment\SaveEquipmentRequest;
use App\Http\Resources\PaginatedResource;
use App\Http\Resources\Panel\Equipment\EquipmentResource;
use App\Http\Resources\Panel\Service\ServiceRecordResource;
use App\Models\Account;
use App\Models\Equipment;
use App\Models\User;
use App\Services\Panel\Equipment\EquipmentService;
use App\Support\CustomFields\CustomFieldRegistry;
use App\Support\CustomFields\CustomFields;
use App\Support\Options\FormOptions;
use App\Support\Registry\ExtensionRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EquipmentController extends Controller
{
    public function index(Request $request, EquipmentService $service, ExtensionRegistry $extensions): Response
    {
        $filters = [
            'q' => $request->string('q')->toString(),
            'category' => $request->string('category')->toString(),
            'brand' => $request->string('brand')->toString(),
        ];

        $equipment = $service->paginate($filters, fn ($query) => $extensions->applyList('equipment', $query, $request));
        $rowExtensions = $extensions->rowsFor('equipment', $equipment->items(), $request->user());

        return Inertia::render('panel/equipment/index', [
            'equipment' => PaginatedResource::make($equipment, EquipmentResource::class, $request),
            'filters' => $filters,
            'extensions' => $extensions->listMeta('equipment', $request),
            'rowExtensions' => $rowExtensions,
            'categories' => FormOptions::categories(),
            'brands' => FormOptions::brands(),
        ]);
    }

    /**
     * Cihaz her zaman bir müşteriye eklenir: müşteri kartından gelinir.
     */
    public function create(Request $request): Response|RedirectResponse
    {
        $customer = Account::query()->with('member:id,account_id,name')->find($request->string('customer')->toString());

        if ($customer === null) {
            return to_route('panel.members.index')
                ->with('toast', ['type' => 'info', 'message' => 'Cihazı eklemek istediğiniz müşteriyi seçin.']);
        }

        return Inertia::render('panel/equipment/form', [
            // Modül alanlarının başlangıç değerleri (equipment.form.values).
            'formExtensions' => (object) hooks()->apply('equipment.form.values', [], null),
            'customFields' => CustomFields::formFields(CustomFieldRegistry::EQUIPMENT),
            'customFieldValues' => (object) [],
            'equipment' => null,
            'customer' => $this->customerRef($customer),
            'categories' => FormOptions::categories(),
            'brands' => FormOptions::brands(),
        ]);
    }

    public function store(SaveEquipmentRequest $request, EquipmentService $service): RedirectResponse
    {
        /** @var User $causer */
        $causer = $request->user();

        $equipment = $service->create($request->validated(), $causer);

        return to_route('panel.equipment.show', $equipment)
            ->with('toast', ['type' => 'success', 'message' => 'Cihaz kaydedildi.']);
    }

    public function show(Request $request, Equipment $equipment, ExtensionRegistry $extensions): Response
    {
        $equipment->load(['customer.member:id,account_id,name', 'category.parent:id,name', 'brand:id,name'])->loadCount('serviceRecords');

        return Inertia::render('panel/equipment/show', [
            'equipment' => EquipmentResource::make($equipment),
            'customFields' => CustomFields::display(CustomFieldRegistry::EQUIPMENT, $equipment->id),
            'serviceRecords' => ServiceRecordResource::collection(
                $equipment->serviceRecords()->with(['status', 'cargoDelivery:id,service_record_id'])->latest('received_at')->get(),
            ),
            // Modüllerin cihaz kartı bölümlerine verdiği veri.
            'extensions' => $extensions->detailFor('equipment', $equipment, $request),
        ]);
    }

    public function edit(Equipment $equipment): Response
    {
        $equipment->load('customer.member:id,account_id,name')->loadCount('serviceRecords');

        return Inertia::render('panel/equipment/form', [
            'formExtensions' => (object) hooks()->apply('equipment.form.values', [], $equipment),
            'customFields' => CustomFields::formFields(CustomFieldRegistry::EQUIPMENT),
            'customFieldValues' => (object) CustomFields::values(CustomFieldRegistry::EQUIPMENT, $equipment->id),
            'equipment' => EquipmentResource::make($equipment),
            'customer' => $this->customerRef($equipment->customer),
            'categories' => FormOptions::categories($equipment->equipment_category_id),
            'brands' => FormOptions::brands($equipment->equipment_brand_id),
        ]);
    }

    public function update(SaveEquipmentRequest $request, Equipment $equipment, EquipmentService $service): RedirectResponse
    {
        /** @var User $causer */
        $causer = $request->user();

        $service->update($equipment, $request->validated(), $causer);

        return to_route('panel.equipment.show', $equipment)
            ->with('toast', ['type' => 'success', 'message' => 'Cihaz güncellendi.']);
    }

    public function destroy(Request $request, Equipment $equipment, EquipmentService $service): RedirectResponse
    {
        /** @var User $causer */
        $causer = $request->user();
        $memberId = $equipment->customer?->member?->id;

        $service->delete($equipment, $causer);

        return ($memberId === null ? to_route('panel.equipment.index') : to_route('panel.members.show', $memberId))
            ->with('toast', ['type' => 'success', 'message' => 'Cihaz silindi.']);
    }

    /**
     * @return array{id: string, name: string, member_id: ?string}
     */
    private function customerRef(Account $customer): array
    {
        return [
            'id' => $customer->id,
            'name' => (string) ($customer->title ?? $customer->member?->name),
            'member_id' => $customer->member?->id,
        ];
    }
}
