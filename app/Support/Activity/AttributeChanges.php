<?php

declare(strict_types=1);

namespace App\Support\Activity;

use BackedEnum;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;
use ReflectionMethod;
use Stringable;
use UnitEnum;

/**
 * Güncelleme satırının "ne değişti" kısmı.
 *
 * Kayıt **kaydedilmeden önce** okunur (`getDirty()` + `getOriginal()`): kaydedildikten
 * sonra orijinal değer yeni değerle eşitlenir, `fresh()` / `refresh()` da izi siler.
 * Servis önce doldurur, sonra değişikliği alır, sonra kaydeder.
 *
 * İki biçim vardır; hangisinin kullanılacağı kaydın ne taşıdığına bağlıdır:
 *  - {@see pending()} — alan → `from` / `to`. Kişisel veri taşımayan kayıtlar için
 *    (tanımlar, katalog, cihaz, servis kaydı). Yabancı anahtar ilişkinin **adıyla**
 *    yazılır: bir kimlik numarası okuyana bir şey söylemez.
 *  - {@see fields()} — yalnız alan adları. Müşteri, yetkili, kullanıcı profili ve
 *    hesap için: log satırına kopyalanan ad ya da telefon anonimleştirmeyle
 *    silinemez (bkz. AGENTS.md, yer tutucu kuralı).
 */
final class AttributeChanges
{
    /**
     * Değişiklik olarak hiç yazılmayanlar: türev, teknik ya da sır.
     */
    private const array IGNORED = [
        'created_at',
        'updated_at',
        'deleted_at',
        'slug',
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'email_verified_at',
        'media_directory',
        'account_id',
        'customer_id',
        // Firma adı (arrival_carrier_name) ayrıca yazılır.
        'arrival_carrier_id',
    ];

    /**
     * @param  list<string>  $ignore
     * @return array<string, array{from: string|int|float|bool|null, to: string|int|float|bool|null}>
     */
    public static function pending(Model $model, array $ignore = []): array
    {
        $changes = [];

        foreach (self::dirtyKeys($model, $ignore) as $key) {
            $from = self::present($model, $key, $model->getOriginal($key));
            $to = self::present($model, $key, $model->getAttribute($key));

            if ($from !== $to) {
                $changes[$key] = ['from' => $from, 'to' => $to];
            }
        }

        return $changes;
    }

    /**
     * @param  list<string>  $ignore
     * @return list<string>
     */
    public static function fields(Model $model, array $ignore = []): array
    {
        return self::dirtyKeys($model, $ignore);
    }

    /**
     * Az önce kaydedilmiş modelin değişen alan adları. Yalnız kaydı başka bir
     * metodun yaptığı ve değişikliğin öncesinde okunamadığı yerde kullanılır;
     * değerleri vermez, çünkü orijinal değer kayıtla birlikte eşitlenmiştir.
     *
     * @param  list<string>  $ignore
     * @return list<string>
     */
    public static function savedFields(Model $model, array $ignore = []): array
    {
        return array_values(array_filter(
            array_keys($model->getChanges()),
            fn (string $key): bool => ! in_array($key, self::IGNORED, true) && ! in_array($key, $ignore, true),
        ));
    }

    /**
     * Çoktan çoğa ilişkinin şu anki kayıtlarının adları (sıralı).
     *
     * @return list<string>
     */
    public static function names(BelongsToMany $relation): array
    {
        $names = $relation->get()
            ->map(fn (Model $related): string => self::nameOf($related))
            ->all();

        sort($names);

        return $names;
    }

    /**
     * İki ad listesi arasındaki değişiklik; aynıysa null.
     *
     * @param  list<string>  $before
     * @param  list<string>  $after
     * @return array{from: string|null, to: string|null}|null
     */
    public static function list(array $before, array $after): ?array
    {
        sort($before);
        sort($after);

        if ($before === $after) {
            return null;
        }

        return [
            'from' => $before === [] ? null : implode(', ', $before),
            'to' => $after === [] ? null : implode(', ', $after),
        ];
    }

    /**
     * @param  list<string>  $ignore
     * @return list<string>
     */
    private static function dirtyKeys(Model $model, array $ignore): array
    {
        return array_values(array_filter(
            array_keys($model->getDirty()),
            fn (string $key): bool => ! in_array($key, self::IGNORED, true)
                && ! in_array($key, $ignore, true)
                // Yeni satırda boş bırakılan alan bir değişiklik değildir.
                && ($model->exists || $model->getAttribute($key) !== null),
        ));
    }

    private static function present(Model $model, string $key, mixed $value): string|int|float|bool|null
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (str_ends_with($key, '_id') && (is_string($value) || is_int($value))) {
            $name = self::relatedName($model, $key, $value);

            if ($name !== null) {
                return $name;
            }
        }

        return match (true) {
            $value instanceof BackedEnum => method_exists($value, 'label') ? (string) $value->label() : $value->value,
            $value instanceof UnitEnum => $value->name,
            $value instanceof DateTimeInterface => $value->format('H:i') === '00:00'
                ? $value->format('d.m.Y')
                : $value->format('d.m.Y H:i'),
            is_bool($value), is_int($value), is_float($value) => $value,
            is_string($value), $value instanceof Stringable => (string) $value,
            default => (string) json_encode($value, JSON_UNESCAPED_UNICODE),
        };
    }

    /**
     * `service_type_id` → `serviceType()` ilişkisinin kaydının adı. İlişki yoksa
     * ya da kayıt bulunamazsa null (çağıran ham değere düşer).
     */
    private static function relatedName(Model $model, string $key, string|int $id): ?string
    {
        $method = Str::camel(Str::beforeLast($key, '_id'));

        // `equipment_brand_id` → `brand()`: ilişki kısa adla tanımlanmış olabilir.
        if (! method_exists($model, $method)) {
            $method = Str::camel(Str::afterLast(Str::beforeLast($key, '_id'), '_'));
        }

        if (! method_exists($model, $method)) {
            return null;
        }

        $reflection = new ReflectionMethod($model, $method);

        if (! $reflection->isPublic() || $reflection->getNumberOfRequiredParameters() > 0) {
            return null;
        }

        $relation = $model->{$method}();

        if (! $relation instanceof BelongsTo || $relation->getForeignKeyName() !== $key) {
            return null;
        }

        $related = $relation->getRelated()->newQueryWithoutScopes()->find($id);

        return $related instanceof Model ? self::nameOf($related) : null;
    }

    private static function nameOf(Model $model): string
    {
        foreach (['name', 'label', 'title', 'code'] as $attribute) {
            $value = $model->getAttribute($attribute);

            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return (string) $model->getKey();
    }
}
