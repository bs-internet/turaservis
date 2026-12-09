<?php

declare(strict_types=1);

namespace App\Support\Integrations;

use Illuminate\Container\Attributes\Singleton;
use InvalidArgumentException;

/**
 * Kurulu entegrasyonlar: **yalnız kod bildirir**. Genel Ayarlar →
 * Entegrasyonlar ekranı buradan okur; modül kurulduğu an kartı gelir,
 * kaldırıldığı an gider. Ayarlar `integrations` tablosunda şifreli durur.
 *
 *     hooks()->action('integrations.register', function (IntegrationRegistry $integrations): void {
 *         $integrations->add(new IntegrationDescriptor(
 *             key: 'parasut',
 *             name: 'Paraşüt',
 *             category: 'Muhasebe',
 *             description: 'Teslim edilen servislerin faturası aktarılır.',
 *             website: 'https://www.parasut.com',
 *             source: 'parasut',
 *             fields: [
 *                 new IntegrationField('company_id', 'Firma numarası', required: true),
 *                 new IntegrationField('client_secret', 'İstemci anahtarı', IntegrationFieldType::Secret, required: true),
 *             ],
 *             test: fn (array $config) => ParasutClient::make($config)->ping() ? null : 'Bağlantı kurulamadı.',
 *         ));
 *     });
 *
 *     // Modülün kendi kodunda:
 *     if (Integrations::active('parasut')) {
 *         $config = Integrations::config('parasut');
 *     }
 */
#[Singleton]
final class IntegrationRegistry
{
    public const HOOK = 'integrations.register';

    private bool $booted = false;

    /** @var array<string, IntegrationDescriptor> */
    private array $items = [];

    public function add(IntegrationDescriptor $descriptor): self
    {
        if (array_key_exists($descriptor->key, $this->items)) {
            throw new InvalidArgumentException("Entegrasyon zaten kayıtlı: [{$descriptor->key}] ({$this->items[$descriptor->key]->source}).");
        }

        $this->items[$descriptor->key] = $descriptor;

        return $this;
    }

    public function has(string $key): bool
    {
        $this->boot();

        return array_key_exists($key, $this->items);
    }

    public function get(string $key): ?IntegrationDescriptor
    {
        $this->boot();

        return $this->items[$key] ?? null;
    }

    /**
     * Grup, sonra ad sırasıyla.
     *
     * @return list<IntegrationDescriptor>
     */
    public function all(): array
    {
        $this->boot();

        $items = array_values($this->items);
        usort($items, fn (IntegrationDescriptor $a, IntegrationDescriptor $b): int => [$a->category, $a->name] <=> [$b->category, $b->name]);

        return $items;
    }

    private function boot(): void
    {
        if ($this->booted) {
            return;
        }

        $this->booted = true;
        hooks()->do(self::HOOK, $this);
    }
}
