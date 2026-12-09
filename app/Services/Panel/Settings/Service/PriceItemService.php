<?php

declare(strict_types=1);

namespace App\Services\Panel\Settings\Service;

use App\Events\Panel\Settings\Service\PriceItemCreatedEvent;
use App\Events\Panel\Settings\Service\PriceItemDeletedEvent;
use App\Events\Panel\Settings\Service\PriceItemUpdatedEvent;
use App\Models\PriceItem;
use App\Models\User;
use App\Support\Activity\AttributeChanges;
use App\Support\Money;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Fiyat listesi (Servis Tanımları → Fiyat Listesi). Kalem değerleri servis
 * kalemine kopyalanır: fiyat değişse ya da kalem silinse de geçmiş servis
 * kalemleri değişmez.
 */
class PriceItemService
{
    /**
     * @param  array{q?: string, type?: string, status?: string}  $filters
     * @return LengthAwarePaginator<int, PriceItem>
     */
    public function paginate(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        $term = trim($filters['q'] ?? '');

        return PriceItem::query()
            ->when($term !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', '%'.$term.'%')
                ->orWhere('code', 'like', '%'.$term.'%')))
            ->when(($filters['type'] ?? '') !== '', fn ($query) => $query->where('type', $filters['type']))
            ->when(($filters['status'] ?? '') !== '', fn ($query) => $query->where('status', $filters['status']))
            ->ordered()
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $causer): PriceItem
    {
        return DB::transaction(function () use ($data, $causer): PriceItem {
            $item = PriceItem::query()->create($this->attributes($data));
            PriceItemCreatedEvent::dispatch($item, $causer);

            return $item;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(PriceItem $item, array $data, User $causer): void
    {
        DB::transaction(function () use ($item, $data, $causer): void {
            $item->fill($this->attributes($data));

            if (! $item->isDirty()) {
                return;
            }

            $changes = AttributeChanges::pending($item);

            if (isset($changes['unit_price'])) {
                $changes['unit_price'] = [
                    'from' => Money::format((int) $item->getOriginal('unit_price')),
                    'to' => Money::format((int) $item->unit_price),
                ];
            }

            $item->save();
            PriceItemUpdatedEvent::dispatch($item, $causer, $changes);
        });
    }

    public function delete(PriceItem $item, User $causer): void
    {
        DB::transaction(function () use ($item, $causer): void {
            $item->delete();
            PriceItemDeletedEvent::dispatch($item, $causer);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        if (array_key_exists('unit_price', $data)) {
            $data['unit_price'] = Money::toMinor($data['unit_price']);
        }

        if (array_key_exists('sort_order', $data)) {
            $data['sort_order'] = (int) $data['sort_order'];
        }

        return $data;
    }
}
