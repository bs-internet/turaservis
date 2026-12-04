<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Oturum listelerinde istemciye ham oturum kimliği yerine gönderilen anahtar.
 * Ham kimlik (sessions.id) tarayıcıya hiç çıkmaz; kapatma isteği bu anahtarla
 * gelir ve kullanıcının kendi oturumları arasında eşlenir.
 */
final class SessionKey
{
    public static function for(string $sessionId): string
    {
        return hash_hmac('sha256', $sessionId, (string) config('app.key'));
    }

    public static function matches(string $sessionId, string $key): bool
    {
        return hash_equals(self::for($sessionId), $key);
    }
}
