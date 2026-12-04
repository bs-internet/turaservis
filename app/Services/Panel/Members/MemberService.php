<?php

declare(strict_types=1);

namespace App\Services\Panel\Members;

use App\Enums\CustomerType;
use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Events\Panel\Members\MemberAccessGrantedEvent;
use App\Events\Panel\Members\MemberAccessRevokedEvent;
use App\Events\Panel\Members\MemberCreatedEvent;
use App\Events\Panel\Members\MemberEmailChangeConfirmedEvent;
use App\Events\Panel\Members\MemberEmailChangeRequestedEvent;
use App\Events\Panel\Members\MemberEmailVerifiedEvent;
use App\Events\Panel\Members\MemberStatusUpdatedEvent;
use App\Events\Panel\Members\MemberUpdatedEvent;
use App\Events\Panel\Members\MemberWelcomeAcceptedEvent;
use App\Exceptions\ServiceGuardException;
use App\Models\Account;
use App\Models\AccountContact;
use App\Models\Activity;
use App\Models\User;
use App\Services\Account\AccountProvisioner;
use App\Support\Activity\AttributeChanges;
use App\Support\CustomFields\CustomFieldRegistry;
use App\Support\CustomFields\CustomFields;
use App\Support\Phone\PhoneNumber;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Yadahan\AuthenticationLog\AuthenticationLog;

class MemberService
{
    public function __construct(
        private readonly AccountProvisioner $accounts,
    ) {}

    /**
     * Müşteri listesi. Arama ad, e-posta, telefon, ünvan ve vergi numarasında;
     * `access` süzgeci üyeliği açık / kapalı müşterileri ayırır.
     *
     * @param  array{q?: string, type?: string, access?: string}  $filters
     */
    public function paginate(array $filters, ?Closure $extend = null): LengthAwarePaginator
    {
        $search = trim($filters['q'] ?? '');
        $escaped = '%'.addcslashes($search, '%_\\').'%';
        $digits = PhoneNumber::searchDigits($search);
        $type = CustomerType::tryFrom((string) ($filters['type'] ?? ''));

        return User::query()
            ->where('user_type', UserType::Member->value)
            ->with(['account.address.city:id,name', 'account.address.district:id,name'])
            // Modül daraltmaları ve filtreleri müşteriye (Account) uygulanır.
            ->when($extend !== null, fn ($query) => $query->whereHas('account', fn ($account) => $extend($account)))
            ->when($search !== '', function ($query) use ($escaped, $digits) {
                $query->where(function ($q) use ($escaped, $digits) {
                    $q->where('name', 'like', $escaped)
                        ->orWhere('email', 'like', $escaped)
                        ->orWhereHas('account', fn ($a) => $a->where('title', 'like', $escaped)->orWhere('legal_name', 'like', $escaped)->orWhere('tax_number', 'like', $escaped))
                        // Kurumsal müşteri, yetkilisinin adı, e-postası ya da telefonuyla da bulunur.
                        ->orWhereHas('account.contacts', function ($c) use ($escaped, $digits) {
                            $c->where(function ($w) use ($escaped, $digits) {
                                $w->where('name', 'like', $escaped)->orWhere('email', 'like', $escaped);

                                if ($digits !== null) {
                                    $w->orWhere('phone', 'like', "%{$digits}%");
                                }
                            });
                        });

                    if ($digits !== null) {
                        $q->orWhere('phone', 'like', "%{$digits}%");
                    }
                });
            })
            ->when($type, fn ($query, CustomerType $type) => $query->whereHas('account', fn ($a) => $a->where('type', $type->value)))
            ->when(($filters['access'] ?? '') === 'yes', fn ($query) => $query->whereNotNull('app_access_at'))
            ->when(($filters['access'] ?? '') === 'no', fn ($query) => $query->whereNull('app_access_at'))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();
    }

    /**
     * Liste sekmelerinin sayıları (aramadan bağımsız; modül daraltması uygulanır).
     *
     * @return array{all: int, individual: int, corporate: int, member: int}
     */
    public function tabCounts(?Closure $extend = null): array
    {
        $base = fn () => User::query()
            ->where('user_type', UserType::Member->value)
            ->when($extend !== null, fn ($query) => $query->whereHas('account', fn ($account) => $extend($account)));

        return [
            'all' => $base()->count(),
            'individual' => $base()->whereHas('account', fn ($a) => $a->where('type', CustomerType::Individual->value))->count(),
            'corporate' => $base()->whereHas('account', fn ($a) => $a->where('type', CustomerType::Corporate->value))->count(),
            'member' => $base()->whereNotNull('app_access_at')->count(),
        ];
    }

    /**
     * @return EloquentCollection<int, Activity>
     */
    public function activities(User $user): EloquentCollection
    {
        return Activity::query()
            ->with('causer')
            ->where(function ($query) use ($user) {
                $query->where('causer_id', $user->getKey())
                    ->orWhere(function ($inner) use ($user) {
                        $inner->where('subject_type', User::class)
                            ->where('subject_id', $user->getKey());
                    })
                    ->orWhere('properties->user_id', $user->getKey());
            })
            ->latest()
            ->limit(20)
            ->get();
    }

    /**
     * @return EloquentCollection<int, AuthenticationLog>
     */
    public function authentications(User $user): EloquentCollection
    {
        return $user->authentications()
            ->limit(20)
            ->get();
    }

    /**
     * Müşteri kaydı: member kullanıcı + hesap (cari kart) + adres.
     *
     * Üyelik (üye alanına giriş) varsayılan olarak **kapalıdır**; `app_access`
     * işaretliyse kayıtla birlikte açılır ve davet e-postası gider.
     *
     * @param  array<string, mixed>  $data  SaveMemberRequest::validated()
     */
    public function create(array $data, User $causer): User
    {
        return DB::transaction(function () use ($data, $causer): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                // Bilinmeyen parola: üyelik açılınca müşteri davetle kendi parolasını belirler.
                'password' => Hash::make(Str::random(64)),
                'status' => UserStatus::Active,
                'user_type' => UserType::Member,
                'locale' => $causer->locale ?? config('app.locale'),
                'timezone' => $causer->timezone ?? config('app.timezone'),
            ]);

            $account = $this->accounts->ensureForUser($user);
            $this->fillCard($account, $data);
            CustomFields::save(CustomFieldRegistry::CUSTOMER, $account->id, $data['custom_fields'] ?? null, null);

            MemberCreatedEvent::dispatch($user, $causer, false, $data);

            if ((bool) ($data['app_access'] ?? false)) {
                $this->grantAccess($user, $causer);
            }

            return $user;
        });
    }

    /**
     * Müşteri kartını günceller. Üyeliği açık müşterinin e-postası buradan
     * değişmez (giriş adresidir; onaylı değişiklik akışı kullanılır).
     *
     * @param  array<string, mixed>  $data  SaveMemberRequest::validated()
     */
    public function update(User $user, array $data, User $causer): User
    {
        $this->ensureNotAnonymized($user);

        return DB::transaction(function () use ($user, $data, $causer): User {
            $user->fill([
                'name' => $data['name'],
                'phone' => $data['phone'] ?? null,
            ]);

            if (! $user->hasAppAccess()) {
                $user->email = $data['email'] ?? null;
            }

            // Kişisel veri: günlüğe değer değil, yalnız değişen alan adı yazılır.
            $fields = AttributeChanges::fields($user);
            $user->save();

            $account = $this->accounts->ensureForUser($user);
            $fields = array_values(array_unique([
                ...$fields,
                ...$this->fillCard($account, $data),
                // Özel alanlar da kişisel veri sayılır: yalnız etiket yazılır.
                ...array_keys(CustomFields::save(CustomFieldRegistry::CUSTOMER, $account->id, $data['custom_fields'] ?? null, null)),
            ]));

            // Kart değişmese de modül alanı geldiyse modüle haber verilir.
            if ($fields !== [] || ! empty($data['extensions'])) {
                MemberUpdatedEvent::dispatch($user, $causer, $data, $fields);
            }

            return $user;
        });
    }

    /**
     * Üyelik açar: müşteri üye alanına (/app) girebilir hâle gelir ve
     * parolasını belirlemesi için davet e-postası gider.
     */
    public function grantAccess(User $user, User $causer): void
    {
        $this->ensureNotAnonymized($user);

        if ($user->email === null || $user->email === '') {
            throw new ServiceGuardException('Üyelik açmak için önce müşterinin e-posta adresini girin.');
        }

        if ($user->hasAppAccess()) {
            return;
        }

        DB::transaction(function () use ($user, $causer): void {
            $user->forceFill(['app_access_at' => now()])->save();

            MemberAccessGrantedEvent::dispatch($user, $causer);
        });
    }

    /**
     * Üyeliği kapatır: açık oturumlar sonlanır, müşteri kaydı ve verisi kalır.
     */
    public function revokeAccess(User $user, User $causer): void
    {
        if (! $user->hasAppAccess()) {
            return;
        }

        DB::transaction(function () use ($user, $causer): void {
            $user->forceFill(['app_access_at' => null])->save();
            $this->logoutUserFromAllSessions($user);

            MemberAccessRevokedEvent::dispatch($user, $causer);
        });
    }

    /**
     * Hesap (tür, vergi, not), yetkililer ve adres alanlarını yazar; değişen
     * alanların adlarını döner (kullanıcının adıyla aynı olan unvan "name" sayılır).
     *
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private function fillCard(Account $account, array $data): array
    {
        $corporate = ($data['type'] ?? null) === CustomerType::Corporate->value;

        $account->fill([
            'title' => $data['name'],
            // Ticari unvan yalnız kurumsalda.
            'legal_name' => $corporate ? ($data['legal_name'] ?? null) : null,
            'type' => $data['type'] ?? CustomerType::Individual->value,
            'tax_number' => $data['tax_number'] ?? null,
            // Vergi dairesi yalnız kurumsalda anlamlıdır.
            'tax_office' => $corporate ? ($data['tax_office'] ?? null) : null,
            'notes' => $data['notes'] ?? null,
        ]);

        $fields = array_map(
            fn (string $field): string => $field === 'title' ? 'name' : $field,
            AttributeChanges::fields($account),
        );
        $account->save();

        // Yetkili kişiler yalnız kurumsalda; bireysele dönen kartta silinir.
        if ($this->syncContacts($account, $corporate ? ($data['contacts'] ?? []) : [])) {
            $fields[] = 'contacts';
        }

        $cityId = $data['city_id'] ?? null;

        $address = $account->address()->firstOrNew();
        $address->fill([
            'address' => $data['address'] ?? null,
            'postal_code' => $data['postal_code'] ?? null,
            'city_id' => $cityId,
            'district_id' => $cityId === null ? null : ($data['district_id'] ?? null),
        ]);

        if ($address->isDirty()) {
            $fields = [...$fields, ...AttributeChanges::fields($address)];
            $address->save();
        }

        return $fields;
    }

    /**
     * Yetkili kişileri formdaki sırayla yeniden yazar; liste değiştiyse true.
     *
     * @param  array<int, array<string, mixed>>  $contacts
     */
    private function syncContacts(Account $account, array $contacts): bool
    {
        $rows = [];

        foreach (array_values($contacts) as $index => $contact) {
            $rows[] = [
                'name' => trim((string) $contact['name']),
                'position' => filled($contact['position'] ?? null) ? trim((string) $contact['position']) : null,
                'email' => filled($contact['email'] ?? null) ? trim((string) $contact['email']) : null,
                'phone' => PhoneNumber::normalize(isset($contact['phone']) ? (string) $contact['phone'] : null),
                'sort_order' => $index,
            ];
        }

        $current = $account->contacts()->get()
            ->map(fn (AccountContact $contact): array => [
                'name' => $contact->name,
                'position' => $contact->position,
                'email' => $contact->email,
                'phone' => $contact->phone,
                'sort_order' => $contact->sort_order,
            ])
            ->all();

        if ($current === $rows) {
            return false;
        }

        $account->contacts()->delete();
        $account->contacts()->createMany($rows);
        $account->unsetRelation('contacts');

        return true;
    }

    public function verifyEmail(User $user, User $causer): User
    {
        $this->ensureNotAnonymized($user);

        return DB::transaction(function () use ($user, $causer): User {
            if ($user->email_verified_at !== null) {
                return $user;
            }

            $user->forceFill([
                'email_verified_at' => now(),
            ])->save();

            MemberEmailVerifiedEvent::dispatch($user, $causer);

            return $user;
        });
    }

    public function requestEmailChange(User $user, User $causer, string $email): void
    {
        $this->ensureNotAnonymized($user);

        DB::transaction(function () use ($user, $causer, $email): void {
            $this->logoutUserFromAllSessions($user);

            MemberEmailChangeRequestedEvent::dispatch($user, $causer, $email);
        });
    }

    public function confirmEmailChange(User $user, string $email): User
    {
        return DB::transaction(function () use ($user, $email): User {
            $oldEmail = (string) $user->email;

            $user->forceFill([
                'email' => $email,
                'email_verified_at' => now(),
            ])->save();

            $this->logoutUserFromAllSessions($user);

            MemberEmailChangeConfirmedEvent::dispatch($user, $oldEmail, $email);

            return $user;
        });
    }

    public function updateStatus(User $user, User $causer, UserStatus $status): User
    {
        return DB::transaction(function () use ($user, $causer, $status): User {
            $oldStatus = $user->status;

            if ($oldStatus === $status) {
                return $user;
            }

            $user->forceFill([
                'status' => $status,
            ])->save();

            MemberStatusUpdatedEvent::dispatch($user, $causer, $oldStatus, $status);

            return $user;
        });
    }

    public function acceptWelcome(User $user): User
    {
        return DB::transaction(function () use ($user): User {
            $emailVerified = false;

            if ($user->email_verified_at === null) {
                $user->forceFill([
                    'email_verified_at' => now(),
                ])->save();

                $emailVerified = true;
            }

            MemberWelcomeAcceptedEvent::dispatch($user, $emailVerified);

            return $user;
        });
    }

    /** Kişisel verileri silinmiş müşteri yeniden doldurulmaz, üyelik açılmaz. */
    private function ensureNotAnonymized(User $user): void
    {
        if ($user->account?->isAnonymized()) {
            throw new ServiceGuardException('Bu müşterinin kişisel verileri silinmiş (KVKK); kart değiştirilemez.');
        }
    }

    private function logoutUserFromAllSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->getKey())
                ->delete();
        }

        $user->authentications()
            ->whereNull('logout_at')
            ->update(['logout_at' => now()]);
    }
}
