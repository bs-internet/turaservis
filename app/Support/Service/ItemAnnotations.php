<?php

declare(strict_types=1);

namespace App\Support\Service;

use App\Models\ServiceRecord;

/**
 * Kalem notları: bir modül kaleme kısa bir not düşer ve kalemi müşteriye
 * ücretsiz sayabilir (ör. "Garanti kapsamında"). Filtre
 * `service.items.annotations` (`array $annotations, ServiceRecord $record`)
 * kalem kimliğine göre `['label' => string, 'free' => bool]` döndürür.
 *
 * Not panelde, fişte, takip sayfasında, üye alanında ve e-postada kalemin
 * altında görünür; ücretsiz kalemin tutarı müşteriye 0 yazılır. Tutarın
 * kendisini çekirdek değiştirmez: modül ödenecek tutarı
 * `service.totals.calculated` ile `payable_amount` alanına yazar.
 */
final class ItemAnnotations
{
    public const HOOK = 'service.items.annotations';

    /** Ücretsiz kalem varken düşülen tutarın satırı. */
    public const FREE_LABEL = 'Ücretsiz kalemler';

    /** Ödenecek tutar başka bir nedenle toplamdan azsa satırın adı. */
    public const DEDUCTED_LABEL = 'Düşülen';

    /**
     * @return array<string, array{label: string, free: bool}>
     */
    public static function for(ServiceRecord $record): array
    {
        $raw = hooks()->apply(self::HOOK, [], $record);

        if (! is_array($raw)) {
            return [];
        }

        $annotations = [];

        foreach ($raw as $itemId => $annotation) {
            if (! is_string($itemId) || ! is_array($annotation)) {
                continue;
            }

            $label = is_string($annotation['label'] ?? null) ? trim($annotation['label']) : '';

            if ($label === '') {
                continue;
            }

            $annotations[$itemId] = [
                'label' => mb_substr($label, 0, 60),
                'free' => ($annotation['free'] ?? false) === true,
            ];
        }

        return $annotations;
    }

    /**
     * Toplamdan düşülen satırın adı ve tutarı (kuruş); ödenecek tutar
     * toplama eşitse null.
     *
     * @param  array<string, array{label: string, free: bool}>  $annotations
     * @return array{label: string, amount: int}|null
     */
    public static function deduction(ServiceRecord $record, array $annotations): ?array
    {
        $amount = $record->total - $record->payable();

        if ($amount <= 0) {
            return null;
        }

        $free = array_filter($annotations, fn (array $annotation): bool => $annotation['free']) !== [];

        return ['label' => $free ? self::FREE_LABEL : self::DEDUCTED_LABEL, 'amount' => $amount];
    }
}
