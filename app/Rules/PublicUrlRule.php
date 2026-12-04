<?php

declare(strict_types=1);

namespace App\Rules;

use App\Support\Security\PublicUrl;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Sunucunun istek atacağı adres herkese açık bir sunucuya gitmeli (SSRF:
 * 127.0.0.1, 10.x, 192.168.x, 169.254.169.254 bulut meta verisi vb. reddedilir).
 * Biçim denetimi ayrıca `url:http,https` ile yapılır. Denetim kapalıysa
 * ({@see PublicUrl::enforced()}) geçer.
 */
final class PublicUrlRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '' || ! is_string($value) || ! PublicUrl::enforced()) {
            return;
        }

        if (! PublicUrl::isPublic($value)) {
            $fail(__(':attribute herkese açık bir sunucuya gitmeli (adres çözülemedi ya da iç ağı gösteriyor).'));
        }
    }
}
