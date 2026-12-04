<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Ürünün kendi kimliği (işletmenin markasından bağımsız): sürüm. Panel
 * altbilgisinde gösterilir; modüllerin `requires.turaservis` kısıtı da bu
 * sürüme göredir. Sürüm yükseltilirken burası güncellenir.
 */
final class Turaservis
{
    public const VERSION = '1.0.0';
}
