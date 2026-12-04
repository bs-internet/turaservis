<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Rules\PhoneNumberRule;
use App\Support\Phone\PhoneNumber;
use InvalidArgumentException;

/**
 * Telefon kolonlarını yazılırken E.164'e çevirir.
 *
 * Kural modelde durur, formda değil: servis, seeder, fabrika ve modül aynı
 * kapıdan geçer. Numara olmayan değer **yazılmaz**, istisna fırlatır — istek
 * yolları bunu doğrulamayla ({@see PhoneNumberRule}) önceden yakalar;
 * buraya ulaşan geçersiz değer bir kod hatasıdır ve sessizce saklanmamalıdır.
 *
 * Model hangi kolonların telefon olduğunu `phoneAttributes()` ile bildirir.
 */
trait NormalizesPhoneNumbers
{
    /**
     * @return list<string>
     */
    abstract protected function phoneAttributes(): array;

    public function setAttribute($key, $value)
    {
        if (in_array($key, $this->phoneAttributes(), true)) {
            $value = self::normalizePhoneValue($key, $value);
        }

        return parent::setAttribute($key, $value);
    }

    private static function normalizePhoneValue(string $key, mixed $value): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        return PhoneNumber::normalize((string) $value)
            ?? throw new InvalidArgumentException("[{$key}] geçerli bir telefon numarası değil.");
    }
}
