<?php

declare(strict_types=1);

namespace App\Services\Panel\Members;

use App\Enums\UserStatus;
use App\Events\Panel\Members\MemberAnonymizedEvent;
use App\Exceptions\ServiceGuardException;
use App\Models\Account;
use App\Models\Delivery;
use App\Models\Media;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Services\Support\MediaService;
use App\Support\CustomFields\CustomFieldRegistry;
use App\Support\CustomFields\CustomFields;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * KVKK silme talebi: müşterinin kişisel verileri silinir, servis ve tahsilat
 * kayıtları (mali kayıt) "Anonim müşteri" adıyla kalır. Geri alınamaz.
 *
 * Silinenler: ad, e-posta, telefon, vergi no / dairesi, not, adres (il/ilçe
 * dahil), üyelik ve oturumlar, teslim alan kişinin adı ve telefonu, servis
 * fotoğrafları. Modüller kendi kişisel verilerini MemberAnonymizedEvent'i
 * dinleyerek siler.
 */
final class CustomerAnonymizer
{
    public const NAME = 'Anonim müşteri';

    public function __construct(private readonly MediaService $media) {}

    public function anonymize(User $user, User $causer): Account
    {
        $account = $user->account ?? throw new ServiceGuardException('Müşteri kartı bulunamadı.');

        if ($account->isAnonymized()) {
            throw new ServiceGuardException('Bu müşterinin kişisel verileri zaten silinmiş.');
        }

        if ($account->serviceRecords()->open()->exists()) {
            throw new ServiceGuardException('Açık servis kaydı olan müşterinin verileri silinemez; önce kaydı teslim edin ya da iptal edin.');
        }

        return DB::transaction(function () use ($user, $account, $causer): Account {
            $account->forceFill([
                'title' => self::NAME,
                'tax_number' => null,
                'legal_name' => null,
                'tax_office' => null,
                'notes' => null,
                'anonymized_at' => now(),
            ])->save();

            $account->address()->delete();
            $account->contacts()->delete();
            CustomFields::forget(CustomFieldRegistry::CUSTOMER, $account->id);

            foreach ($account->users()->get() as $member) {
                $member->forceFill([
                    'name' => self::NAME,
                    // E-posta tekil ve zorunlu olabilir: ulaşılamayan bir yer tutucu.
                    'email' => 'anonim-'.Str::uuid()->toString().'@anonim.invalid',
                    'phone' => null,
                    'email_verified_at' => null,
                    'app_access_at' => null,
                    'status' => UserStatus::Passive,
                    'password' => Hash::make(Str::random(64)),
                    'remember_token' => null,
                    'two_factor_secret' => null,
                    'two_factor_recovery_codes' => null,
                    'two_factor_confirmed_at' => null,
                ])->save();

                $this->logout($member);
            }

            $recordIds = ServiceRecord::query()->withTrashed()->where('account_id', $account->id)->pluck('id');

            // Cihazı getiren kişinin künyesi de kişisel veridir.
            ServiceRecord::query()->withTrashed()->whereKey($recordIds)->update([
                'dropoff_name' => null,
                'dropoff_phone' => null,
                'dropoff_relation' => null,
            ]);

            Delivery::query()->whereIn('service_record_id', $recordIds)->update([
                'recipient_name' => self::NAME,
                'recipient_phone' => null,
                'recipient_relation' => null,
            ]);

            Media::query()
                ->where('mediable_type', (new ServiceRecord)->getMorphClass())
                ->whereIn('mediable_id', $recordIds)
                ->get()
                ->each(fn (Media $photo) => $this->media->detach($photo));

            MemberAnonymizedEvent::dispatch($account, $user, $causer);

            return $account;
        });
    }

    private function logout(User $user): void
    {
        DB::table(config('session.table', 'sessions'))->where('user_id', $user->getKey())->delete();

        $user->authentications()->whereNull('logout_at')->update(['logout_at' => now()]);
    }
}
