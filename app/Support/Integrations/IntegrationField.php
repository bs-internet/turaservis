<?php

declare(strict_types=1);

namespace App\Support\Integrations;

use App\Rules\PublicUrlRule;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Entegrasyonun istediği tek ayar: kullanıcı adı, API anahtarı, ortam …
 */
final readonly class IntegrationField
{
    /**
     * @param  array<string, string>  $options  `select` için değer → etiket
     */
    public function __construct(
        public string $key,
        public string $label,
        public IntegrationFieldType $type = IntegrationFieldType::Text,
        public bool $required = false,
        public ?string $help = null,
        public array $options = [],
        public string|bool|null $default = null,
    ) {
        if (preg_match('/^[a-z][a-z0-9_]{0,63}$/', $key) !== 1) {
            throw new InvalidArgumentException("Entegrasyon alan anahtarı geçersiz: [{$key}].");
        }

        if ($type === IntegrationFieldType::Select && $options === []) {
            throw new InvalidArgumentException("[{$key}] seçim alanının seçenekleri yok.");
        }
    }

    public function isSecret(): bool
    {
        return $this->type === IntegrationFieldType::Secret;
    }

    /**
     * Kayıtlı değeri olan zorunlu gizli alan boş geçilebilir (değişmez).
     *
     * @return list<mixed>
     */
    public function rules(bool $hasStoredValue): array
    {
        $presence = $this->required && ! ($this->isSecret() && $hasStoredValue) ? 'required' : 'nullable';

        return match ($this->type) {
            IntegrationFieldType::Text => [$presence, 'string', 'max:255'],
            IntegrationFieldType::Secret => [$presence, 'string', 'max:2000'],
            IntegrationFieldType::Url => [$presence, 'string', 'max:500', 'url:http,https', new PublicUrlRule],
            IntegrationFieldType::Select => [$presence, 'string', Rule::in(array_keys($this->options))],
            IntegrationFieldType::Toggle => ['nullable', 'boolean'],
        };
    }

    /**
     * @return array{key: string, label: string, type: string, required: bool, help: ?string, options: list<array{value: string, label: string}>, default: string|bool|null}
     */
    public function toArray(): array
    {
        $options = [];

        foreach ($this->options as $value => $label) {
            $options[] = ['value' => (string) $value, 'label' => $label];
        }

        return [
            'key' => $this->key,
            'label' => $this->label,
            'type' => $this->type->value,
            'required' => $this->required,
            'help' => $this->help,
            'options' => $options,
            'default' => $this->default,
        ];
    }
}
