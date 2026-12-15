<?php

declare(strict_types=1);

namespace App\Http\Controllers\App\Service;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\ServiceRecord;
use App\Support\Money;
use App\Support\Registry\ExtensionRegistry;
use App\Support\Service\ServiceDocument;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Üye alanı → Servislerim. Yalnız üyenin kendi hesabının kayıtları; içerik
 * fiş / takip sayfasıyla aynıdır (ServiceDocument).
 */
class ServicesController extends Controller
{
    public function index(Request $request): Response
    {
        $filter = $request->string('filter')->toString() === 'all' ? 'all' : 'open';

        $records = $this->account($request)->serviceRecords()
            ->with(['status', 'cargoDelivery:id,service_record_id', 'equipment.brand:id,name', 'equipment.category:id,name'])
            ->when($filter === 'open', fn ($query) => $query->open())
            ->latest('received_at')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('app/services/index', [
            'filter' => $filter,
            'records' => $records->through(fn (ServiceRecord $record): array => self::listItem($record)),
        ]);
    }

    public function show(Request $request, ServiceRecord $record, ExtensionRegistry $extensions): Response
    {
        abort_unless($record->account_id === $this->account($request)->id, 404);

        return Inertia::render('app/services/show', [
            'doc' => ServiceDocument::make($record, ServiceDocument::DELIVERY),
            'history' => ServiceDocument::history($record),
            // Modüllerin üye alanı servis detayına verdiği veri.
            'extensions' => $extensions->detailFor('app-service', $record, $request),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function listItem(ServiceRecord $record): array
    {
        return [
            'id' => $record->id,
            'number' => $record->number,
            'status' => [
                'name' => $record->statusLabel(),
                'color' => $record->status?->color,
            ],
            'equipment' => [
                'label' => $record->equipment?->label(),
                'serial_no' => $record->equipment?->serial_no,
            ],
            'received_at' => $record->received_at?->toIso8601String(),
            'delivered_at' => $record->delivered_at?->toIso8601String(),
            'balance' => $record->balance() > 0 ? Money::format($record->balance()) : null,
        ];
    }

    private function account(Request $request): Account
    {
        /** @var Account $account */
        $account = $request->user()?->account ?? abort(404);

        return $account;
    }
}
