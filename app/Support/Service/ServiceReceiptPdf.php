<?php

declare(strict_types=1);

namespace App\Support\Service;

use App\Models\ServiceRecord;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

/**
 * Kabul / teslim fişinin PDF'i (e-posta eki). Yazdırılan fişle aynı içerik;
 * PDF motoru flex/grid bilmediği için ayrı, tablo düzenli bir görünüm.
 */
final class ServiceReceiptPdf
{
    public static function output(ServiceRecord $record, string $type): string
    {
        $doc = ServiceDocument::make($record, $type);

        return Pdf::loadView('receipts.pdf', [
            'doc' => $doc,
            'qr' => 'data:image/svg+xml;base64,'.base64_encode(ServiceTrackingLink::qrSvg($record)),
            'trackingCode' => $record->tracking_code,
            'logo' => self::localLogo($doc['business']['logo']),
        ])->setPaper('a5')->setOption('isFontSubsettingEnabled', true)->output();
    }

    public static function filename(ServiceRecord $record, string $type): string
    {
        return Str::slug($record->number).'-'.($type === ServiceDocument::DELIVERY ? 'teslim-fisi' : 'kayit-fisi').'.pdf';
    }

    /**
     * Logo PDF'e dosyadan gömülür (PDF motoru uzak adres çekmez). Uygulamanın
     * kendi adresindeki görsel public/ ya da storage/ altındaki yerel yola
     * çevrilir; bulunamazsa logo basılmaz.
     */
    private static function localLogo(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return null;
        }

        $path = ltrim((string) parse_url($url, PHP_URL_PATH), '/');

        if (str_contains($path, '..')) {
            return null;
        }
        $candidates = [public_path($path)];

        if (str_starts_with($path, 'storage/')) {
            $candidates[] = storage_path('app/public/'.substr($path, strlen('storage/')));
        }

        foreach ($candidates as $file) {
            if (is_file($file)) {
                $mime = mime_content_type($file) ?: 'image/png';

                return 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($file));
            }
        }

        return null;
    }
}
