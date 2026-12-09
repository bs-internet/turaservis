<?php

declare(strict_types=1);

namespace App\Services\Panel\Members;

use App\Enums\CustomerType;
use App\Events\Panel\Members\MemberUpdatedEvent;
use App\Exceptions\ServiceGuardException;
use App\Models\Account;
use App\Models\AccountContact;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Kurumsal müşterinin yetkili kişileri: müşteri kartından tek tek eklenir,
 * düzenlenir, silinir. Her değişiklik müşteri kaydının güncellenmesi olarak
 * günlüğe düşer (MemberUpdatedEvent).
 */
class CustomerContactService
{
    public const LIMIT = 20;

    /**
     * @param  array{name: string, position?: string|null, email?: string|null, phone?: string|null}  $data
     */
    public function add(User $user, array $data, User $causer): AccountContact
    {
        $account = $this->corporateAccount($user);

        if ($account->contacts()->count() >= self::LIMIT) {
            throw new ServiceGuardException('Bir firmaya en çok '.self::LIMIT.' yetkili eklenebilir.');
        }

        return DB::transaction(function () use ($user, $account, $data, $causer): AccountContact {
            $contact = $account->contacts()->create([
                ...$this->fields($data),
                'sort_order' => (int) $account->contacts()->max('sort_order') + 1,
            ]);

            MemberUpdatedEvent::dispatch($user, $causer, ['contacts' => 'added'], ['contacts']);

            return $contact;
        });
    }

    /**
     * @param  array{name: string, position?: string|null, email?: string|null, phone?: string|null}  $data
     */
    public function update(User $user, AccountContact $contact, array $data, User $causer): AccountContact
    {
        $this->ensureOwned($this->corporateAccount($user), $contact);

        return DB::transaction(function () use ($user, $contact, $data, $causer): AccountContact {
            $contact->fill($this->fields($data));

            if ($contact->isDirty()) {
                $contact->save();
                MemberUpdatedEvent::dispatch($user, $causer, ['contacts' => 'updated'], ['contacts']);
            }

            return $contact;
        });
    }

    public function remove(User $user, AccountContact $contact, User $causer): void
    {
        $this->ensureOwned($this->corporateAccount($user), $contact);

        DB::transaction(function () use ($user, $contact, $causer): void {
            $contact->delete();

            MemberUpdatedEvent::dispatch($user, $causer, ['contacts' => 'removed'], ['contacts']);
        });
    }

    private function corporateAccount(User $user): Account
    {
        $account = $user->account ?? throw new ServiceGuardException('Müşteri kartı bulunamadı.');

        if ($account->isAnonymized()) {
            throw new ServiceGuardException('Bu müşterinin kişisel verileri silinmiş (KVKK); kart değiştirilemez.');
        }

        if ($account->type !== CustomerType::Corporate) {
            throw new ServiceGuardException('Yetkili kişi yalnız kurumsal müşteriye eklenir.');
        }

        return $account;
    }

    private function ensureOwned(Account $account, AccountContact $contact): void
    {
        abort_unless($contact->account_id === $account->id, 404);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{name: string, position: string|null, email: string|null, phone: string|null}
     */
    private function fields(array $data): array
    {
        return [
            'name' => trim((string) $data['name']),
            'position' => filled($data['position'] ?? null) ? trim((string) $data['position']) : null,
            'email' => filled($data['email'] ?? null) ? trim((string) $data['email']) : null,
            'phone' => filled($data['phone'] ?? null) ? (string) $data['phone'] : null,
        ];
    }
}
