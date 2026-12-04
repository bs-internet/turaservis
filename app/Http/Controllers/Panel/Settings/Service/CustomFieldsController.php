<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel\Settings\Service;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Settings\Service\SaveCustomFieldRequest;
use App\Models\CustomField;
use App\Models\User;
use App\Services\Panel\Settings\Service\CustomFieldService;
use App\Support\CustomFields\CustomFieldRegistry;
use App\Support\Options\FormOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Servis Tanımları → Özel Alanlar: müşteri, cihaz ve servis kaydına (ve
 * modüllerin varlıklarına) eklenen alanlar. Cihaz ve servis alanı kategoriye
 * özel olabilir.
 */
class CustomFieldsController extends Controller
{
    public function index(CustomFieldRegistry $registry): Response
    {
        $entities = $registry->all();

        return Inertia::render('panel/settings/service/fields', [
            'fields' => CustomField::query()
                ->with('category:id,name')
                ->withCount('values')
                ->whereIn('entity', array_keys($entities))
                ->ordered()
                ->orderBy('label')
                ->get()
                ->map(fn (CustomField $field): array => [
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
                    'values_count' => $field->values_count,
                ]),
            'entities' => array_values(array_map(fn (array $entity): array => [
                'value' => $entity['key'],
                'label' => $entity['label'],
                'by_category' => $entity['by_category'],
                'customer_visible' => $entity['customer_visible'],
            ], $entities)),
            'types' => collect(CustomField::TYPES)->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label])->values(),
            'categories' => FormOptions::categories(),
        ]);
    }

    public function store(SaveCustomFieldRequest $request, CustomFieldService $service): RedirectResponse
    {
        $service->create($request->validated(), $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => 'Alan eklendi.']);
    }

    public function update(SaveCustomFieldRequest $request, CustomField $field, CustomFieldService $service): RedirectResponse
    {
        $service->update($field, $request->validated(), $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => 'Alan güncellendi.']);
    }

    public function destroy(Request $request, CustomField $field, CustomFieldService $service): RedirectResponse
    {
        $service->delete($field, $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => 'Alan silindi.']);
    }

    private function causer(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
