<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Http\Controllers\App\Service\ServicesController;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\ServiceRecord;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Üye başlangıcı: devam eden servisler ve kısa sayılar.
     */
    public function index(Request $request): Response
    {
        /** @var Account|null $account */
        $account = $request->user()?->account;

        $open = $account === null ? collect() : $account->serviceRecords()
            ->with(['status', 'cargoDelivery:id,service_record_id', 'equipment.brand:id,name', 'equipment.category:id,name'])
            ->open()
            ->latest('received_at')
            ->get();

        return Inertia::render('app/dashboard', [
            'openServices' => $open->map(fn (ServiceRecord $record): array => ServicesController::listItem($record))->values(),
            'counts' => [
                'services' => $account?->serviceRecords()->count() ?? 0,
                'equipment' => $account?->equipment()->count() ?? 0,
            ],
        ]);
    }
}
