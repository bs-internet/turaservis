<?php

declare(strict_types=1);

namespace App\Support\CustomFields;

use Illuminate\Container\Attributes\Singleton;

/**
 * Özel alan eklenebilen varlıklar. Çekirdek müşteri, cihaz ve servis
 * kaydını yazar; modüller `custom-fields.entities.register` kancasında kendi
 * varlığını ekler (ör. parça modülü):
 *
 *     hooks()->action('custom-fields.entities.register', function (CustomFieldRegistry $entities) {
 *         $entities->add('part', 'Parça', byCategory: false, source: 'depo');
 *     });
 *
 * Modül formunda `CustomFields::rules('part', …)` / `save()` / `formFields()`
 * çağırır, ön yüzde `CustomFieldInputs` bileşenini kullanır.
 */
#[Singleton]
final class CustomFieldRegistry
{
    public const CUSTOMER = 'customer';

    public const EQUIPMENT = 'equipment';

    public const SERVICE = 'service';

    private bool $registered = false;

    /** @var array<string, array{key: string, label: string, by_category: bool, customer_visible: bool, source: ?string}> */
    private array $entities = [];

    /**
     * @param  bool  $byCategory  alan cihaz kategorisine özel olabilir mi
     * @param  bool  $customerVisible  "müşteriye göster" (fiş, takip) seçeneği var mı
     */
    public function add(string $key, string $label, bool $byCategory = false, bool $customerVisible = false, ?string $source = null): self
    {
        $this->entities[$key] = [
            'key' => $key,
            'label' => $label,
            'by_category' => $byCategory,
            'customer_visible' => $customerVisible,
            'source' => $source,
        ];

        return $this;
    }

    /**
     * @return array<string, array{key: string, label: string, by_category: bool, customer_visible: bool, source: ?string}>
     */
    public function all(): array
    {
        $this->register();

        return $this->entities;
    }

    public function has(string $key): bool
    {
        return isset($this->all()[$key]);
    }

    /**
     * @return array{key: string, label: string, by_category: bool, customer_visible: bool, source: ?string}|null
     */
    public function get(string $key): ?array
    {
        return $this->all()[$key] ?? null;
    }

    private function register(): void
    {
        if ($this->registered) {
            return;
        }

        $this->registered = true;

        $this->add(self::CUSTOMER, 'Müşteri');
        $this->add(self::EQUIPMENT, 'Cihaz', byCategory: true, customerVisible: true);
        $this->add(self::SERVICE, 'Servis kaydı', byCategory: true, customerVisible: true);

        hooks()->do('custom-fields.entities.register', $this);
    }
}
