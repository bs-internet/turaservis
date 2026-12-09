<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Çekirdeğin sistem durumları. Akış: Açık → İşlemde → Hazır → Teslim edildi;
 * İptal her açık aşamadan gidilebilen yan yoldur.
 *
 * Adlar ve renkler `service_statuses` tablosunda düzenlenebilir; kod
 * değişmez. Modüller kendi durumlarını `ServiceStatusRegistry` ile ekler,
 * o yüzden durum kodu her yerde düz string olarak taşınır ve bu enum yalnız
 * çekirdeğin bildiği kodları adlandırır.
 */
enum ServiceStatusCode: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Ready = 'ready';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Kabul edildi',
            self::InProgress => 'İşlemde',
            self::Ready => 'Hazır',
            self::Delivered => 'Teslim edildi',
            self::Cancelled => 'İptal',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Open => 'sky',
            self::InProgress => 'amber',
            self::Ready => 'emerald',
            self::Delivered => 'slate',
            self::Cancelled => 'rose',
        };
    }

    /** Kapanmış (artık işlem görmeyen) durum mu. */
    public static function isClosed(string $code): bool
    {
        return in_array($code, [self::Delivered->value, self::Cancelled->value], true);
    }
}
