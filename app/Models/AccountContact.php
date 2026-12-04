<?php

declare(strict_types=1);

namespace App\Models;

use App\Concerns\BelongsToAccount;
use App\Concerns\NormalizesPhoneNumbers;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Kurumsal müşterinin yetkili kişisi (ad soyad, görev, e-posta, telefon). Bir firmada
 * birden çok olabilir; müşteri kartından eklenir.
 *
 * @property string $id
 * @property string $account_id
 * @property string $name
 * @property string|null $position
 * @property string|null $email
 * @property string|null $phone
 * @property int $sort_order
 */
#[Fillable([
    'name',
    'position',
    'email',
    'phone',
    'sort_order',
])]
class AccountContact extends Model
{
    use BelongsToAccount, HasUuids, NormalizesPhoneNumbers;

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    protected function phoneAttributes(): array
    {
        return ['phone'];
    }
}
