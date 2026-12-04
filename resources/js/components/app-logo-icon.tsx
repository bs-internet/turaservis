import type { SVGAttributes } from 'react';

/**
 * Tura Servis'in "T" işareti (logodaki harften). Renk `fill-current` ile
 * dışarıdan verilir; işletmenin yüklediği logo/favicon `useBranding()`'den gelir.
 */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 40 42" xmlns="http://www.w3.org/2000/svg">
            <path d="M0 0H40V9H25V42H15V9H0Z" />
        </svg>
    );
}
