<?php

declare(strict_types=1);

namespace App\Support\Service;

use App\Models\ServiceRecord;
use App\Models\Setting;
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

        $member = $record->customer()->with('member')->first()?->member;

        if ($member === null || $member->trashed()) {
            return;
        }

        $member->notify(new ServiceCustomerNotification($record, $kind));
    }
}
