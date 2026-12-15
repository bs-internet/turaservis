<?php

declare(strict_types=1);

namespace App\Support\Search;

use App\Models\Account;
use App\Models\Equipment;
use App\Models\ServiceRecord;
use App\Support\Phone\PhoneNumber;
use App\Support\Registry\ExtensionRegistry;
use App\Support\Registry\SearchRegistry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Çekirdeğin genel arama kaynakları: servis kayıtları, müşteriler, cihazlar.
 * Modüller kendi kaynaklarını aynı kancada ekler (SearchRegistry).
 */
final class CoreSearchSources
{
    public function __invoke(SearchRegistry $search): void
    {
        $search->add('service', 'Servis kayıtları', 'panel.service.show', $this->services(...), icon: 'wrench', order: 10);
        $search->add('customers', 'Müşteriler', 'panel.members.show', $this->customers(...), icon: 'users', order: 20);
        $search->add('equipment', 'Cihazlar', 'panel.equipment.show', $this->equipment(...), icon: 'monitorSmartphone', order: 30);
    }

    /**
     * Modül kapsamı (ör. Ekip) aramada da geçerli.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    private function scoped(string $target, Builder $query): Builder
    {
        return app(ExtensionRegistry::class)->applyScope($target, $query, request());
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function services(string $term, int $limit): array
    {
        return $this->scoped('service', ServiceRecord::query())
            ->with(['status', 'cargoDelivery:id,service_record_id', 'customer.member', 'equipment.brand:id,name', 'equipment.category:id,name'])
            ->search($term)
            ->latest('received_at')
            ->limit($limit)
            ->get()
            ->map(fn (ServiceRecord $record): array => [
                'title' => $record->number.' · '.($record->customer?->title ?? $record->customer?->member?->name ?? ''),
                'subtitle' => collect([$record->equipment?->label(), $record->equipment?->serial_no])->filter()->join(' · '),
                'badge' => $record->statusLabel(),
                'url' => route('panel.service.show', $record),
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function customers(string $term, int $limit): array
    {
        return $this->scoped('customer', Account::query())
            ->with('member')
            ->whereHas('member')
            ->search($term)
            ->orderBy('title')
            ->limit($limit)
            ->get()
            ->map(fn (Account $account): array => [
                'title' => $account->title ?? $account->member?->name ?? '',
                'subtitle' => collect([PhoneNumber::format($account->member?->phone), $account->member?->email])->filter()->join(' · '),
                'url' => route('panel.members.show', $account->member),
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function equipment(string $term, int $limit): array
    {
        return $this->scoped('equipment', Equipment::query())
            ->with(['brand:id,name', 'category:id,name', 'customer'])
            ->search($term)
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn (Equipment $equipment): array => [
                'title' => $equipment->label(),
                'subtitle' => collect([$equipment->serial_no, $equipment->customer?->title])->filter()->join(' · '),
                'url' => route('panel.equipment.show', $equipment),
            ])
            ->all();
    }
}
