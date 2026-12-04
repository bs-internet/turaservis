<?php

declare(strict_types=1);

namespace App\Mcp;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;

/**
 * MCP aracının bir girdisi (JSON şeması). Yol parametreleri (`{record}` vb.)
 * rotadan otomatik eklenir; burada sorgu / gövde alanları tanımlanır.
 */
final class ToolParam
{
    /**
     * @param  list<string>|null  $enum
     */
    private function __construct(
        public readonly string $type,
        public readonly string $description,
        public readonly bool $required = false,
        public readonly ?array $enum = null,
        public readonly ?string $items = null,
    ) {}

    /**
     * @param  list<string>|null  $enum
     */
    public static function string(string $description, bool $required = false, ?array $enum = null): self
    {
        return new self('string', $description, $required, $enum);
    }

    public static function integer(string $description, bool $required = false): self
    {
        return new self('integer', $description, $required);
    }

    public static function number(string $description, bool $required = false): self
    {
        return new self('number', $description, $required);
    }

    public static function boolean(string $description, bool $required = false): self
    {
        return new self('boolean', $description, $required);
    }

    /** Dizi; `items`: string | object. */
    public static function array(string $description, bool $required = false, string $items = 'string'): self
    {
        return new self('array', $description, $required, null, $items);
    }

    public static function object(string $description, bool $required = false): self
    {
        return new self('object', $description, $required);
    }

    public function toSchema(JsonSchema $schema): Type
    {
        $type = match ($this->type) {
            'integer' => $schema->integer(),
            'number' => $schema->number(),
            'boolean' => $schema->boolean(),
            'array' => $schema->array()->items($this->items === 'object' ? $schema->object() : $schema->string()),
            'object' => $schema->object(),
            default => $schema->string(),
        };

        $type->description($this->description);

        if ($this->enum !== null) {
            $type->enum($this->enum);
        }

        return $this->required ? $type->required() : $type;
    }
}
