<?php

declare(strict_types=1);

namespace App\Support\Integrations;

use Closure;
use InvalidArgumentException;

/**
 * Bir modülün "ben buyum" beyanı: ad, grup, istediği ayarlar ve isteğe bağlı
 * bağlantı sınaması.
 *
 * `test` verilirse ekranda "Bağlantıyı sına" düğmesi çıkar; closure kayıtlı
 * ayarları alır, sorun yoksa null, varsa kullanıcıya gösterilecek iletiyi döndürür.
 */
final readonly class IntegrationDescriptor
{
    /**
     * @param  list<IntegrationField>  $fields
     * @param  (Closure(array<string, mixed>): ?string)|null  $test
     */
    public function __construct(
        public string $key,
        public string $name,
        public string $category,
        public array $fields = [],
        public ?string $description = null,
        public ?string $website = null,
        public string $source = 'core',
        public ?Closure $test = null,
    ) {
        if (preg_match('/^[a-z0-9][a-z0-9_-]{0,63}$/', $key) !== 1) {
            throw new InvalidArgumentException("Entegrasyon anahtarı geçersiz: [{$key}].");
        }

        $keys = [];

        foreach ($fields as $field) {
            if (! $field instanceof IntegrationField) {
                throw new InvalidArgumentException("[{$key}] alanları ".IntegrationField::class.' olmalı.');
            }

            if (in_array($field->key, $keys, true)) {
                throw new InvalidArgumentException("[{$key}] entegrasyonunda [{$field->key}] alanı iki kez tanımlı.");
            }

            $keys[] = $field->key;
        }
    }

    public function field(string $key): ?IntegrationField
    {
        foreach ($this->fields as $field) {
            if ($field->key === $key) {
                return $field;
            }
        }

        return null;
    }

    /**
     * Zorunlu alanların hepsi dolu mu (açmanın önkoşulu).
     *
     * @param  array<string, mixed>  $config
     */
    public function isConfigured(array $config): bool
    {
        foreach ($this->fields as $field) {
            if ($field->required && $field->type !== IntegrationFieldType::Toggle && trim((string) ($config[$field->key] ?? '')) === '') {
                return false;
            }
        }

        return true;
    }
}
