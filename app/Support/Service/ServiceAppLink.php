<?php

declare(strict_types=1);

namespace App\Support\Service;

use App\Models\ServiceRecord;
use App\Models\User;

/**
 * Müşteriye verilecek servis bağlantısı: üyeliği açık olana üye alanındaki
 * kayıt sayfası (oturumla), olmayana imzalı takip bağlantısı.
 */
final class ServiceAppLink
{
    public static function url(ServiceRecord $record, ?User $member): string
    {
        return $member !== null && $member->hasAppAccess()
            ? route('app.services.show', $record)
            : ServiceTrackingLink::url($record);
    }
}
