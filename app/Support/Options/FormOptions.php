<?php

declare(strict_types=1);

namespace App\Support\Options;

use App\Enums\CustomerType;
use App\Enums\PaymentMethod;
use App\Enums\ServiceItemType;
use App\Models\City;
use App\Models\District;
use App\Models\EquipmentBrand;
use App\Models\EquipmentCategory;
use App\Models\Setting;
use App\Models\Tax;

/**
 * Formların seçim listeleri (`{value, label}`), tek yerden.
 */
final class FormOptions
{
    /**
     * @return list<array{value: string, label: string}>
     */
    public static function customerTypes(): array
    {
        return array_map(fn (CustomerType $type): array => ['value' => $type->value, 'label' => $type->label()], CustomerType::cases());
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function itemTypes(): array
    {
        return array_map(fn (ServiceItemType $type): array => ['value' => $type->value, 'label' => $type->label()], ServiceItemType::cases());
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function paymentMethods(): array
    {
        return array_map(fn (PaymentMethod $method): array => ['value' => $method->value, 'label' => $method->label()], PaymentMethod::cases());
    }

    /**
     * Aktif kategoriler, üst kategorinin altında: "Klima › Split klima".
     *
     * @return list<array{value: string, label: string}>
     */
    public static function categories(?string $include = null): array
    {
        return EquipmentCategory::query()
            ->with('parent:id,name')
            ->where(fn ($q) => $q->active()->when($include, fn ($q, string $id) => $q->orWhere('id', $id)))
            ->get()
            ->sortBy(fn (EquipmentCategory $category): string => mb_strtolower($category->fullName(), 'UTF-8'))
            ->map(fn (EquipmentCategory $category): array => ['value' => $category->id, 'label' => $category->fullName()])
            ->values()
            ->all();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function brands(?string $include = null): array
    {
        return EquipmentBrand::query()
            ->where(fn ($q) => $q->active()->when($include, fn ($q, string $id) => $q->orWhere('id', $id)))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (EquipmentBrand $brand): array => ['value' => $brand->id, 'label' => $brand->name])
            ->all();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function cities(): array
    {
        return City::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (City $city): array => ['value' => $city->id, 'label' => $city->name])
            ->all();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function districts(?string $cityId): array
    {
        if ($cityId === null || $cityId === '') {
            return [];
        }

        return District::query()
            ->active()
            ->where('city_id', $cityId)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (District $district): array => ['value' => $district->id, 'label' => $district->name])
            ->all();
    }

    /**
     * KDV oranları ve varsayılan oran (kalem formu).
     *
     * @return array{options: list<array{value: string, label: string}>, default: string}
     */
    public static function taxRates(): array
    {
        $taxes = Tax::query()->active()->orderByDesc('rate')->get(['id', 'name', 'rate']);
        $default = $taxes->firstWhere('id', Setting::get('default_tax_id')) ?? $taxes->first();

        $options = $taxes->map(fn (Tax $tax): array => [
            'value' => (string) (float) $tax->rate,
            'label' => $tax->name,
        ])->unique('value')->values()->all();

        if (! in_array('0', array_column($options, 'value'), true)) {
            $options[] = ['value' => '0', 'label' => 'KDV yok (%0)'];
        }

        return [
            'options' => $options,
            'default' => $default !== null ? (string) (float) $default->rate : '0',
        ];
    }
}
