<?php

declare(strict_types=1);

namespace App\Support\System;

use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Günlük yedeğin e-postayla gönderimi: adresler ve zip şifresi Genel Ayarlar ›
 * Yedekleme'den (ayarlar tablosu), boşsa .env (TURASERVIS_BACKUP_MAIL_TO /
 * TURASERVIS_BACKUP_MAIL_PASSWORD). Şifre ayarlar tablosunda şifreli saklanır
 * ve hiçbir ekrana gelmez; yalnız tanımlı olup olmadığı gösterilir.
 */
final class BackupMail
{
    public const TO_KEY = 'backup_mail_to';

    public const PASSWORD_KEY = 'backup_mail_password';

    private const GROUP = 'general';

    /**
     * Yedeğin gideceği adresler: ayar, boşsa TURASERVIS_BACKUP_MAIL_TO.
     *
     * @return list<string>
     */
    public static function addresses(): array
    {
        $value = trim((string) Setting::get(self::TO_KEY)) ?: (string) config('turaservis.backup.mail_to', '');

        return self::split($value);
    }

    /** Zip şifresi: ayar, boşsa TURASERVIS_BACKUP_MAIL_PASSWORD. */
    public static function password(): string
    {
        return self::storedPassword() ?: (string) config('turaservis.backup.mail_password', '');
    }

    /** Adres ve şifre tanımlı: yedek e-postayla gidiyor. */
    public static function active(): bool
    {
        return self::addresses() !== [] && self::password() !== '';
    }

    public static function storedAddresses(): string
    {
        return (string) Setting::get(self::TO_KEY);
    }

    public static function hasStoredPassword(): bool
    {
        return self::storedPassword() !== '';
    }

    /**
     * Adresleri kaydeder; şifre boşsa kayıtlı şifre korunur.
     */
    public static function save(string $addresses, ?string $password): void
    {
        Setting::query()->updateOrCreate(
            ['key' => self::TO_KEY],
            ['value' => implode(', ', self::split($addresses)), 'group' => self::GROUP],
        );

        if ($password !== null && $password !== '') {
            Setting::query()->updateOrCreate(
                ['key' => self::PASSWORD_KEY],
                ['value' => Crypt::encryptString($password), 'group' => self::GROUP],
            );
        }
    }

    /**
     * @return list<string>
     */
    public static function split(string $value): array
    {
        return array_values(array_filter(array_map(trim(...), explode(',', $value)), fn (string $item): bool => $item !== ''));
    }

    private static function storedPassword(): string
    {
        $value = (string) Setting::get(self::PASSWORD_KEY);

        if ($value === '') {
            return '';
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            // APP_KEY değişmiş: kayıtlı şifre okunamaz, yeniden girilmeli.
            return '';
        }
    }
}
