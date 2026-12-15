<?php

declare(strict_types=1);

namespace App\Http\Controllers\App\Equipment;

use App\Http\Controllers\App\Service\ServicesController;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Equipment;
use App\Models\ServiceRecord;
use App\Support\CustomFields\CustomFieldRegistry;
use App\Support\CustomFields\CustomFields;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Üye alanı → Cihazlarım: hesabın cihazları ve her birinin servis geçmişi.
 */
class EquipmentController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var Account $account */
        $account = $request->user()?->account ?? abort(404);

        $equipment = $account->equipment()
            ->with([
                'brand:id,name',
                'category:id,name',
                // Cihaz el değiştirmiş olabilir: önceki sahibin kayıtları gösterilmez.
                'serviceRecords' => fn ($query) => $query->where('account_id', $account->id)->with(['status', 'cargoDelivery:id,service_record_id'])->latest('received_at'),
            ])
            ->latest()
            ->get()
            ->map(fn (Equipment $item): array => [
                'id' => $item->id,
                'label' => $item->label(),
                'serial_no' => $item->serial_no,
                'services' => $item->serviceRecords
                    ->map(fn (ServiceRecord $record): array => [
                        'id' => $record->id,
                        'number' => $record->number,
                        'status' => ['name' => $record->statusLabel(), 'color' => $record->status?->color],
                        'received_at' => $record->received_at?->toIso8601String(),
                    ])
                    ->values(),
            ]);

        return Inertia::render('app/equipment/index', [
            'equipment' => $equipment,
        ]);
    }

    /** Cihaz detayı: kartı ve bütün servis geçmişi. */
    public function show(Request $request, Equipment $equipment): Response
    {
        /** @var Account $account */
        $account = $request->user()?->account ?? abort(404);

        abort_unless($equipment->account_id === $account->id, 404);

        $equipment->load(['brand:id,name', 'category.parent:id,name']);

        return Inertia::render('app/equipment/show', [
            'equipment' => [
                'id' => $equipment->id,
                'label' => $equipment->label(),
                'category' => $equipment->category?->fullName(),
                'brand' => $equipment->brand?->name,
                'model' => $equipment->model,
                'serial_no' => $equipment->serial_no,
                'created_at' => $equipment->created_at?->toIso8601String(),
            ],
            'customFields' => CustomFields::display(CustomFieldRegistry::EQUIPMENT, $equipment->id, customerOnly: true),
            // Cihaz el değiştirmiş olabilir: önceki sahibin kayıtları gösterilmez.
            'services' => $equipment->serviceRecords()
                ->where('account_id', $account->id)
                ->with(['status', 'cargoDelivery:id,service_record_id', 'equipment.brand:id,name', 'equipment.category:id,name'])
                ->latest('received_at')
                ->get()
                ->map(fn (ServiceRecord $record): array => ServicesController::listItem($record))
                ->values(),
        ]);
    }
}
