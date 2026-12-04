<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Models\City;
use App\Models\Country;
use App\Models\District;
use App\Models\Language;
use App\Models\User;
use App\Services\Account\AccountProvisioner;
use App\Support\Permissions\OwnerRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Geliştirme hesapları (bilinen şifre) canlıya girmez; canlıda yönetici
        // kurulum sihirbazında (/kurulum) ya da `turaservis:setup` ile oluşturulur.
        if (app()->isProduction()) {
            throw new RuntimeException('DatabaseSeeder yalnız geliştirme içindir; canlıda kurulum sihirbazını kullanın.');
        }

        $this->call(CoreDataSeeder::class);

        $language = Language::query()->where('code', 'tr')->firstOrFail();
        $country = Country::query()->where('code', 'TR')->firstOrFail();

        $city = City::query()
            ->whereBelongsTo($country)
            ->where('code', '34')
            ->firstOrFail();

        $district = District::query()
            ->whereBelongsTo($city)
            ->where('name', 'Kadıköy')
            ->firstOrFail();

        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@admin.com'],
            [
                'name' => 'Admin User',
                'password' => Hash::make('password'),
                'status' => UserStatus::Active,
                'user_type' => UserType::Admin,
                'locale' => $language->code,
                'timezone' => 'Europe/Istanbul',
            ],
        );

        $secondAdmin = User::query()->updateOrCreate(
            ['email' => 'panel@admin.com'],
            [
                'name' => 'İşletme Sahibi',
                'password' => Hash::make('password'),
                'status' => UserStatus::Active,
                'user_type' => UserType::Admin,
                'locale' => $language->code,
                'timezone' => 'Europe/Istanbul',
            ],
        );

        $member = User::query()->updateOrCreate(
            ['email' => 'user@user.com'],
            [
                'name' => 'Member User',
                'password' => Hash::make('password'),
                'status' => UserStatus::Active,
                'user_type' => UserType::Member,
                'locale' => $language->code,
                'timezone' => 'Europe/Istanbul',
            ],
        );

        $admin->forceFill(['email_verified_at' => now()])->save();
        $secondAdmin->forceFill(['email_verified_at' => now()])->save();
        // Örnek müşterinin üyeliği açık: üye alanına (/app) girebilir.
        $member->forceFill(['email_verified_at' => now(), 'app_access_at' => now()])->save();

        // admin@admin.com → Super Admin (teknik/destek), panel@admin.com → Sahip
        // (işletme sahibi; bütün yetkiler gerçek izin satırı olarak).
        // Member kullanıcılarına görev atanmaz; panele erişimleri user_type middleware'i ile engellenir.
        $admin->syncRoles(['Super Admin']);
        $secondAdmin->syncRoles([OwnerRole::NAME]);

        // Account yalnızca member için oluşur (admin'ler ortak paneli kullanır, account_id null).
        $account = app(AccountProvisioner::class)->ensureForUser($member);
        $account->update(['title' => $member->name]);
        $account->address()->updateOrCreate([], [
            'address' => 'Örnek adres',
            'postal_code' => '34000',
            'country_id' => $country->id,
            'city_id' => $city->id,
            'district_id' => $district->id,
        ]);

        // Testler temel veriyle çalışır: yetki satırlarını ve örnek servis
        // kayıtlarını her test kendisi kurar.
        if (! app()->runningUnitTests()) {
            OwnerRole::sync();
            $this->call(SampleDataSeeder::class);
        }
    }
}
