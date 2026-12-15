<?php

declare(strict_types=1);

namespace App\Http\Controllers\App\Payments;

use App\Http\Controllers\App\Service\ServicesController;
use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Payment;
use App\Models\ServiceRecord;
use App\Support\Money;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Üye alanı → Ödemelerim: hesabın servislerine yapılan ödemeler ve kalan
 * borcu olan servisler. Yalnız üyenin kendi hesabı; ödemeyi alan personelin
 * adı gösterilmez.
 */
class PaymentsController extends Controller
{
    public function index(Request $request): Response
    {
        /** @var Account $account */
        $account = $request->user()?->account ?? abort(404);

        $recordIds = $account->serviceRecords()->pluck('id');

        $payments = Payment::query()
            ->whereIn('service_record_id', $recordIds)
            ->with('serviceRecord:id,number')
            ->latest('paid_at')
            ->paginate(25)
            ->withQueryString();

        // Borcu olan servisler: iptal edilmemiş ve kalanı sıfırdan büyük.
        $owed = $account->serviceRecords()
            ->with(['status', 'cargoDelivery:id,service_record_id', 'equipment.brand:id,name', 'equipment.category:id,name'])
            ->whereNull('cancelled_at')
            ->whereRaw('coalesce(payable_amount, total) - paid_total > 0')
            ->latest('received_at')
            ->get();

        return Inertia::render('app/payments/index', [
            'summary' => [
                'paid' => Money::format((int) Payment::query()->whereIn('service_record_id', $recordIds)->sum('amount')),
                'balance' => Money::format((int) $owed->sum(fn (ServiceRecord $record): int => $record->balance())),
                'owed_count' => $owed->count(),
            ],
            'owed' => $owed->map(fn (ServiceRecord $record): array => ServicesController::listItem($record))->values(),
            'payments' => $payments->through(fn (Payment $payment): array => [
                'id' => $payment->id,
                'amount' => Money::format($payment->amount),
                'method' => $payment->method->label(),
                'paid_at' => $payment->paid_at?->toIso8601String(),
                'service' => $payment->serviceRecord === null ? null : [
                    'id' => $payment->serviceRecord->id,
                    'number' => $payment->serviceRecord->number,
                ],
            ]),
        ]);
    }
}
