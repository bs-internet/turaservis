<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel\Service;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Service\RecordPaymentRequest;
use App\Http\Requests\Panel\Service\SaveServiceItemRequest;
use App\Models\Payment;
use App\Models\ServiceItem;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Services\Panel\Service\ServiceChargeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Servis kalemleri ve tahsilatlar. Rotalar `scopeBindings` ile kayda
 * bağlıdır: başka kaydın kalemi bu kayıt üzerinden değiştirilemez.
 */
class ServiceChargesController extends Controller
{
    public function storeItem(SaveServiceItemRequest $request, ServiceRecord $record, ServiceChargeService $service): RedirectResponse
    {
        /** @var array{type: string, description: string, quantity: string|float, unit_price: string, tax_rate: string|float} $data */
        $data = $request->validated();

        $service->addItem($record, $data, $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => 'Kalem eklendi.']);
    }

    public function updateItem(SaveServiceItemRequest $request, ServiceRecord $record, ServiceItem $item, ServiceChargeService $service): RedirectResponse
    {
        /** @var array{type: string, description: string, quantity: string|float, unit_price: string, tax_rate: string|float} $data */
        $data = $request->validated();

        $service->updateItem($record, $item, $data, $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => 'Kalem güncellendi.']);
    }

    public function destroyItem(Request $request, ServiceRecord $record, ServiceItem $item, ServiceChargeService $service): RedirectResponse
    {
        $service->removeItem($record, $item, $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => 'Kalem silindi.']);
    }

    public function storePayment(RecordPaymentRequest $request, ServiceRecord $record, ServiceChargeService $service): RedirectResponse
    {
        /** @var array{amount: string, method: string, note?: ?string} $data */
        $data = $request->validated();

        $service->recordPayment($record, $data, $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => 'Tahsilat kaydedildi.']);
    }

    public function destroyPayment(Request $request, ServiceRecord $record, Payment $payment, ServiceChargeService $service): RedirectResponse
    {
        $service->removePayment($record, $payment, $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => 'Tahsilat silindi.']);
    }

    private function causer(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
