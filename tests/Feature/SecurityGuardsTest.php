<?php

declare(strict_types=1);

use App\Enums\UserType;
use App\Exceptions\ServiceGuardException;
use App\Models\Role;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Services\Panel\Service\ServiceRecordService;
use App\Support\Permissions\OwnerRole;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Yayın öncesi denetimin (before-sunrise) bulguları için korumalar:
 * şifre sıfırlama hız sınırı ve hesap tespiti (kullanıcı hiyerarşisi: Ekip),
 * servis geçişlerinin güncel kayıt üzerinde denetlenmesi ve kullanıcıya
 * çıplak hata sayfası gösterilmemesi.
 */

beforeEach(function () {
    Notification::fake();
});

function staffWith(array $permissions): User
{
    OwnerRole::sync();
    $role = Role::query()->create(['name' => 'Personel', 'guard_name' => 'web']);
    $role->syncPermissions($permissions);

    return User::factory()->state(['user_type' => UserType::Admin])->withRole('Personel')->create();
}

// --- Şifre sıfırlama -----------------------------------------------------

test('a reset link request answers the same whether or not the email is registered', function () {
    $user = User::factory()->create();

    $known = $this->from(route('password.request'))->post(route('password.email'), ['email' => $user->email]);
    $unknown = $this->from(route('password.request'))->post(route('password.email'), ['email' => 'kimse@ornek.com']);

    $known->assertSessionHasNoErrors()->assertSessionHas('status', __('passwords.sent'));
    $unknown->assertSessionHasNoErrors()->assertSessionHas('status', __('passwords.sent'));
});

test('reset link requests are rate limited with a readable message', function () {
    foreach (range(1, 3) as $attempt) {
        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'kimse@ornek.com'])
            ->assertSessionHasNoErrors();
    }

    $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => 'kimse@ornek.com'])
        ->assertRedirect(route('password.request'))
        ->assertSessionHasErrors('email');
});

test('setting a new password is rate limited per ip', function () {
    RateLimiter::clear('password-update|127.0.0.1');

    foreach (range(1, 3) as $attempt) {
        $this->from('/reset-password/x')->post(route('password.update'), ['token' => 'x', 'email' => 'kimse@ornek.com', 'password' => 'a', 'password_confirmation' => 'a']);
    }

    $this->from('/reset-password/x')
        ->post(route('password.update'), ['token' => 'x', 'email' => 'kimse@ornek.com', 'password' => 'a', 'password_confirmation' => 'a'])
        ->assertRedirect('/reset-password/x')
        ->assertSessionHasErrors(['email' => __('Çok fazla deneme yapıldı. Lütfen :seconds saniye sonra tekrar deneyin.', ['seconds' => RateLimiter::availableIn('password-update|127.0.0.1')])]);
});

// --- Servis geçişleri ------------------------------------------------------

test('a stale record cannot be delivered after it was cancelled elsewhere', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('panel.service.store'), [
        'customer' => ['type' => 'individual', 'name' => 'Deneme Kişi', 'phone' => '0533 000 11 22', 'email' => ''],
        'equipment' => ['equipment_category_id' => '', 'equipment_brand_id' => '', 'model' => 'X1', 'serial_no' => ''],
        'complaint' => 'Çalışmıyor',
    ])->assertSessionHasNoErrors();

    // İki personel aynı kaydı açmış: biri iptal eder, diğerinin elindeki kopya eski.
    $stale = ServiceRecord::query()->sole();
    app(ServiceRecordService::class)->cancel(ServiceRecord::query()->sole(), 'Müşteri vazgeçti', $admin);

    expect(fn () => app(ServiceRecordService::class)->deliver($stale, ['recipient_name' => 'Deneme Kişi'], $admin))
        ->toThrow(ServiceGuardException::class);

    $record = ServiceRecord::query()->with('status')->sole();

    expect($record->status->code)->toBe('cancelled')
        ->and($record->delivered_at)->toBeNull();
});

// --- Anlaşılır hata yanıtları ---------------------------------------------

test('a forbidden action returns to the previous page with a readable warning', function () {
    $staff = staffWith([]);

    $this->actingAs($staff)
        ->from(route('panel.dashboard'))
        ->get(route('panel.members.index'))
        ->assertRedirect(route('panel.dashboard'))
        ->assertSessionHas('toast', ['type' => 'warning', 'message' => 'Bu işlem için yetkiniz yok. Gerekiyorsa işletme sahibinden yetki isteyin.']);
});

test('a missing record opened directly shows an information page instead of a bare error', function () {
    $admin = User::factory()->admin()->create();

    $this->withoutVite()
        ->actingAs($admin)
        ->get(route('panel.service.show', '00000000-0000-0000-0000-000000000000'))
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('error')
            ->where('title', 'Sayfa bulunamadı')
            ->where('home.url', route('panel.dashboard')));
});

test('an expired or tampered tracking link explains itself', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->post(route('panel.service.store'), [
        'customer' => ['type' => 'individual', 'name' => 'Deneme Kişi', 'phone' => '0533 000 11 22', 'email' => ''],
        'equipment' => ['equipment_category_id' => '', 'equipment_brand_id' => '', 'model' => 'X1', 'serial_no' => ''],
        'complaint' => 'Çalışmıyor',
    ])->assertSessionHasNoErrors();
    auth()->logout();

    $this->withoutVite()
        ->get(route('tracking.show', ServiceRecord::query()->sole()).'?signature=bozuk')
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page
            ->component('error')
            ->where('title', 'Bağlantı geçersiz'));
});

test('an unexpected server error returns with a readable message when debug is off', function () {
    config(['app.debug' => false]);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('panel.service.store'), [
        'customer' => ['type' => 'individual', 'name' => 'Deneme Kişi', 'phone' => '0533 000 11 22', 'email' => ''],
        'equipment' => ['equipment_category_id' => '', 'equipment_brand_id' => '', 'model' => 'X1', 'serial_no' => ''],
        'complaint' => 'Çalışmıyor',
    ])->assertSessionHasNoErrors();
    $record = ServiceRecord::query()->sole();

    $this->mock(ServiceRecordService::class, fn ($mock) => $mock->shouldReceive('addNote')->andThrow(new RuntimeException('boom')));

    $this->actingAs($admin)
        ->from(route('panel.service.show', $record))
        ->post(route('panel.service.notes.store', $record), ['text' => 'Deneme'])
        ->assertRedirect(route('panel.service.show', $record))
        ->assertSessionHas('toast', ['type' => 'error', 'message' => 'Beklenmeyen bir sorun oluştu ve kaydedildi. Lütfen biraz sonra tekrar deneyin.']);
});

test('json clients still get plain status codes', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->getJson(route('panel.service.show', '00000000-0000-0000-0000-000000000000'))
        ->assertNotFound()
        ->assertJsonMissingPath('component');
});
