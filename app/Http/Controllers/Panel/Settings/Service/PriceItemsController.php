<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel\Settings\Service;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Settings\Service\SavePriceItemRequest;
use App\Models\PriceItem;
use App\Models\User;
use App\Services\Panel\Settings\Service\PriceItemService;
use App\Support\Options\FormOptions;
use App\Support\Service\PriceList;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Servis Tanımları → Fiyat Listesi: parça ve işçilik fiyatları. Kalem
 * formunda seçilir; değerler kaleme kopyalanır.
 */
class PriceItemsController extends Controller
{
    public function index(Request $request, PriceItemService $service): Response
    {
        $filters = [
            'q' => $request->string('q')->toString(),
            'type' => $request->string('type')->toString(),
        ];

        $items = $service->paginate($filters);

        return Inertia::render('panel/settings/service/prices', [
            'items' => $items->through(fn (PriceItem $item): array => PriceList::toArray($item)),
            'filters' => $filters,
            'itemTypes' => FormOptions::itemTypes(),
            'taxRates' => FormOptions::taxRates(),
        ]);
    }

    public function store(SavePriceItemRequest $request, PriceItemService $service): RedirectResponse
    {
        $service->create($request->validated(), $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => 'Fiyat listesine eklendi.']);
    }

    public function update(SavePriceItemRequest $request, PriceItem $priceItem, PriceItemService $service): RedirectResponse
    {
        $service->update($priceItem, $request->validated(), $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => 'Fiyat güncellendi.']);
    }

    public function destroy(Request $request, PriceItem $priceItem, PriceItemService $service): RedirectResponse
    {
        $service->delete($priceItem, $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => 'Fiyat listesinden silindi.']);
    }

    private function causer(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
