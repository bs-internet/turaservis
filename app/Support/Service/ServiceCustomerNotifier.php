<?php

declare(strict_types=1);

namespace App\Support\Service;

use App\Models\ServiceRecord;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\Panel\Service\ServiceCustomerNotification;

/**
 * Müşteri bildirimlerinin ortak kapısı: Genel Ayarlar'daki açma/kapama
 * (`notify_service_{kind}`, boşsa açık) ve alıcı (müşterinin üye kaydı).
 */
final class ServiceCustomerNotifier
{
    public static function enabled(string $kind): bool
    {
        return (Setting::allCached()["notify_service_{$kind}"] ?? '1') !== '0';
    }

    public static function send(ServiceRecord $record, string $kind): void
    {
        if (! self::enabled($kind)) {
            return;
        }

        self::recipient($record)?->notify(new ServiceCustomerNotification($record, $kind));
    }

    /**
     * Müşteri bildiriminin alıcısı: müşterinin üye kaydı (silinmişse yok).
     * Modüller kendi müşteri bildirimlerini (ör. teklif) buna gönderir.
     */
    public static function recipient(ServiceRecord $record): ?User
    {
        $member = $record->customer()->with('member')->first()?->member;

        return $member === null || $member->trashed() ? null : $member;
    }
}
