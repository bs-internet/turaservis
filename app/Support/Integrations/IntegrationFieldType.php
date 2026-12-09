<?php

declare(strict_types=1);

namespace App\Support\Integrations;

enum IntegrationFieldType: string
{
    case Text = 'text';

    /** Şifre, API anahtarı: ekrana geri gönderilmez, boş bırakmak "değiştirme" demektir. */
    case Secret = 'secret';

    case Url = 'url';

    case Select = 'select';

    case Toggle = 'toggle';
}
