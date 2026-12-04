/**
 * Servis tutarları sunucudan **kuruş** (tam sayı) gelir. Ekranda TL olarak
 * biçimlenir; formlara ondalık metin olarak ("1250,50") yazılır.
 */

const currency = new Intl.NumberFormat('tr-TR', {
    style: 'currency',
    currency: 'TRY',
    minimumFractionDigits: 2,
});

export function formatMinor(minor: number | null | undefined): string {
    if (minor === null || minor === undefined) {
        return '-';
    }

    return currency.format(minor / 100);
}

/** Kuruşu forma yazılacak metne çevirir: 125050 → "1250,50". */
export function minorToInput(minor: number): string {
    return (minor / 100).toFixed(2).replace('.', ',');
}

/** Formdaki metni yaklaşık kuruşa çevirir (yalnız ön izleme; asıl hesap sunucuda). */
export function inputToMinor(value: string): number {
    const normalized = value.includes(',')
        ? value.replace(/\./g, '').replace(',', '.')
        : value;
    const amount = Number(normalized.replace(/\s|₺/g, ''));

    return Number.isFinite(amount) ? Math.round(amount * 100) : 0;
}
