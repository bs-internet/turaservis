<?php

declare(strict_types=1);

namespace App\Support\Service;

use App\Models\ServiceRecord;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\URL;

/**
 * Müşterinin servis takip bağlantısı: imzalı, salt okunur. Servis açıkken
 * süresizdir; teslim ya da iptalden {@see self::DAYS_AFTER_CLOSE} gün sonra geçersiz olur.
 *
 * Bağlantı taşıyıcı yetkidir: elinde olan herkes kaydı görür. Bu yüzden takip
 * sayfası fişin söylediğinden fazlasını söylemez (iç notlar, tahsilat
 * ayrıntısı, personel adı yok).
 */
final class ServiceTrackingLink
{
    /** Kapanıştan (teslim / iptal) sonra bağlantının geçerli kaldığı gün sayısı. */
    public const DAYS_AFTER_CLOSE = 30;

    public static function expired(ServiceRecord $record): bool
    {
        $closedAt = $record->delivered_at ?? $record->cancelled_at;

        return $closedAt !== null && $closedAt->addDays(self::DAYS_AFTER_CLOSE)->isPast();
    }

    public static function url(ServiceRecord $record): string
    {
        return URL::signedRoute('tracking.show', ['record' => $record->id]);
    }

    /** Bağlantının QR kodu (satır içi SVG). */
    public static function qrSvg(ServiceRecord $record, int $size = 132): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($size, 1), new SvgImageBackEnd));

        // XML başlığı satır içi kullanımda gereksiz.
        return trim((string) preg_replace('/^<\?xml[^>]*\?>/', '', $writer->writeString(self::url($record))));
    }
}
