<?php

declare(strict_types=1);

namespace App\Support\CustomFields;

use App\Models\CustomField;
use App\Models\CustomFieldValue;
use App\Models\EquipmentCategory;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;

/**
 * Özel alanların tek okuma / yazma yeri (çekirdek ve modüller).
 *
 * Form: `formFields()` ön yüze tanımları verir (kategoriye göre ön yüzde
 * süzülür), `rules()` / `attributes()` isteği doğrular, `save()` değerleri
 * yazar ve neyin değiştiğini döner. Görüntü: `display()` (detay, fiş).
 *
 * Alan, kategorisizse her kayıtta; kategoriliyse o kategorinin ve alt
 * kategorilerinin cihazlarında (servis kaydında cihazın kategorisi) çıkar.
 */
final class CustomFields
{
    public const INPUT = 'custom_fields';

    /**
     * Kayda uyan kullanımdaki alanlar.
     *
     * @return Collection<int, CustomField>
     */
    public static function definitions(string $entity, ?string $categoryId): Collection
    {
        $lineage = self::lineage($categoryId);

        return CustomField::query()
            ->active()
            ->where('entity', $entity)
            ->where(fn ($query) => $query
                ->whereNull('equipment_category_id')
                ->when($lineage !== [], fn ($query) => $query->orWhereIn('equipment_category_id', $lineage)))
            ->ordered()
            ->orderBy('label')
            ->get();
    }

    /**
     * Ön yüzün formda çizdiği tanımlar: kullanımdaki bütün alanlar, kategori
     * kapsamıyla (`category_ids` null = her kayıt).
     *
     * @return list<array{id: string, label: string, type: string, options: list<string>, required: bool, category_ids: list<string>|null}>
     */
    public static function formFields(string $entity): array
    {
        $fields = CustomField::query()->active()->where('entity', $entity)->ordered()->orderBy('label')->get();

        if ($fields->isEmpty()) {
            return [];
        }

        $children = EquipmentCategory::query()
            ->whereNotNull('parent_id')
            ->get(['id', 'parent_id'])
            ->groupBy('parent_id')
            ->map(fn ($rows) => $rows->pluck('id')->all());

        return $fields->map(fn (CustomField $field): array => [
            'id' => $field->id,
            'label' => $field->label,
            'type' => $field->type,
            'options' => $field->options ?? [],
            'required' => $field->required,
            'category_ids' => $field->equipment_category_id === null
                ? null
                : [$field->equipment_category_id, ...($children[$field->equipment_category_id] ?? [])],
        ])->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(string $entity, ?string $categoryId, string $prefix = self::INPUT): array
    {
        $rules = [$prefix => ['nullable', 'array']];

        foreach (self::definitions($entity, $categoryId) as $field) {
            $rules["{$prefix}.{$field->id}"] = [
                $field->required ? 'required' : 'nullable',
                ...match ($field->type) {
                    'textarea' => ['string', 'max:2000'],
                    'number' => ['numeric', 'max:999999999999'],
                    'date' => ['date_format:Y-m-d'],
                    'select' => ['string', Rule::in($field->options ?? [])],
                    'boolean' => [Rule::in(['0', '1'])],
                    default => ['string', 'max:255'],
                },
            ];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(string $entity, ?string $categoryId, string $prefix = self::INPUT): array
    {
        return self::definitions($entity, $categoryId)
            ->mapWithKeys(fn (CustomField $field): array => ["{$prefix}.{$field->id}" => mb_strtolower($field->label, 'UTF-8')])
            ->all();
    }

    /**
     * Gelen değerleri yazar. `$values` null ise (form alanı göndermediyse)
     * dokunulmaz. Boş değer silinir. Dönüş: değişen alanlar
     * (`custom:{etiket}` => from / to), etkinlik kaydı için.
     *
     * @param  array<string, mixed>|null  $values
     * @return array<string, array{from: ?string, to: ?string}>
     */
    public static function save(string $entity, string $subjectId, ?array $values, ?string $categoryId): array
    {
        if ($values === null) {
            return [];
        }

        $existing = CustomFieldValue::query()
            ->where('entity', $entity)
            ->where('subject_id', $subjectId)
            ->pluck('value', 'custom_field_id');

        $changes = [];

        foreach (self::definitions($entity, $categoryId) as $field) {
            if (! array_key_exists($field->id, $values)) {
                continue;
            }

            $new = self::normalize($field, $values[$field->id]);
            $old = $existing[$field->id] ?? null;

            if ($new === $old) {
                continue;
            }

            if ($new === null) {
                CustomFieldValue::query()->where('custom_field_id', $field->id)->where('subject_id', $subjectId)->delete();
            } else {
                CustomFieldValue::query()->updateOrCreate(
                    ['custom_field_id' => $field->id, 'subject_id' => $subjectId],
                    ['entity' => $entity, 'value' => $new],
                );
            }

            $changes["custom:{$field->label}"] = ['from' => $old, 'to' => $new];
        }

        return $changes;
    }

    /**
     * Formun başlangıç değerleri: alan kimliği => değer.
     *
     * @return array<string, string>
     */
    public static function values(string $entity, string $subjectId): array
    {
        return CustomFieldValue::query()
            ->where('entity', $entity)
            ->where('subject_id', $subjectId)
            ->pluck('value', 'custom_field_id')
            ->map(fn (mixed $value): string => (string) $value)
            ->all();
    }

    /**
     * Görüntülenecek dolu alanlar, tanım sırasıyla ve biçimlenmiş.
     *
     * @return list<array{label: string, value: string}>
     */
    public static function display(string $entity, string $subjectId, bool $customerOnly = false): array
    {
        return CustomFieldValue::query()
            ->where('entity', $entity)
            ->where('subject_id', $subjectId)
            ->whereNotNull('value')
            ->whereHas('field', fn ($query) => $query->when($customerOnly, fn ($query) => $query->where('show_to_customer', true)))
            ->with('field')
            ->get()
            ->sortBy(fn (CustomFieldValue $value): string => str_pad((string) $value->field->sort_order, 6, '0', STR_PAD_LEFT).mb_strtolower($value->field->label, 'UTF-8'))
            ->map(fn (CustomFieldValue $value): array => [
                'label' => $value->field->label,
                'value' => self::format($value->field, (string) $value->value),
            ])
            ->values()
            ->all();
    }

    /** Kaydın bütün değerlerini siler (KVKK silme, kaydın kalıcı silinmesi). */
    public static function forget(string $entity, string $subjectId): void
    {
        CustomFieldValue::query()->where('entity', $entity)->where('subject_id', $subjectId)->delete();
    }

    public static function format(CustomField $field, string $value): string
    {
        return match ($field->type) {
            'boolean' => $value === '1' ? 'Evet' : 'Hayır',
            'date' => CarbonImmutable::createFromFormat('Y-m-d', $value)?->format('d.m.Y') ?? $value,
            default => $value,
        };
    }

    private static function normalize(CustomField $field, mixed $value): ?string
    {
        if (is_bool($value)) {
            $value = $value ? '1' : '0';
        }

        $value = is_scalar($value) ? trim((string) $value) : '';

        if ($value === '') {
            return null;
        }

        // "Hayır" bir cevaptır ama zorunlu olmayan evet/hayır alanında boşla aynıdır.
        if ($field->type === 'boolean' && $value === '0' && ! $field->required) {
            return null;
        }

        return $value;
    }

    /**
     * Cihaz kategorisi ve üst kategorisi: üst kategoriye tanımlı alan alt
     * kategorinin cihazında da çıkar.
     *
     * @return list<string>
     */
    private static function lineage(?string $categoryId): array
    {
        if ($categoryId === null || $categoryId === '') {
            return [];
        }

        $parent = EquipmentCategory::query()->whereKey($categoryId)->value('parent_id');

        return array_values(array_filter([$categoryId, $parent]));
    }
}
