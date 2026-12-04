<?php

declare(strict_types=1);

use App\Enums\UserStatus;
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
 * şifre sıfırlama hız sınırı ve hesap tespiti, kullanıcı hiyerarşisi,
 * servis geçişlerinin güncel kayıt üzerinde denetlenmesi ve kullanıcıya
 * çıplak hata sayfası gösterilmemesi.
 */

beforeEach(function () {
    Notification::fake();
});

function owner(): User
{
    return User::factory()->state(['user_type' => UserType::Admin])->withRole(OwnerRole::NAME)->create();
}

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

// --- Kullanıcı hiyerarşisi -------------------------------------------------

test('staff with the role permission cannot change the owner or a super admin', function () {
    $staff = staffWith(['panel.settings.users.role', 'panel.settings.users.status']);
    Role::query()->create(['name' => 'Teknisyen', 'guard_name' => 'web']);
    $owner = owner();
    $superAdmin = User::factory()->admin()->create();

    foreach ([$owner, $superAdmin] as $target) {
        $this->actingAs($staff)
            ->from(route('panel.settings.users.index'))
            ->patch(route('panel.settings.users.role', $target), ['role' => 'Teknisyen'])
            ->assertRedirect(route('panel.settings.users.index'))
            ->assertSessionHas('toast.type', 'warning');

        $this->actingAs($staff)
            ->from(route('panel.settings.users.index'))
            ->patch(route('panel.settings.users.status', $target), ['status' => UserStatus::Passive->value])
            ->assertSessionHas('toast.type', 'warning');
    }

    expect($owner->fresh()->hasRole(OwnerRole::NAME))->toBeTrue()
        ->and($owner->fresh()->status)->toBe(UserStatus::Active)
        ->and($superAdmin->fresh()->hasRole('Super Admin'))->toBeTrue()
        ->and($superAdmin->fresh()->status)->toBe(UserStatus::Active);
});

test('nobody can change their own role or status', function () {
    $owner = owner();
    OwnerRole::sync();

    $this->actingAs($owner)
        ->from(route('panel.settings.users.index'))
        ->patch(route('panel.settings.users.status', $owner), ['status' => UserStatus::Passive->value])
        ->assertSessionHas('toast', ['type' => 'warning', 'message' => 'Kendi görevinizi ya da durumunuzu değiştiremezsiniz.']);

    expect($owner->fresh()->status)->toBe(UserStatus::Active);
});

test('the owner can still manage regular staff', function () {
    $owner = owner();
    OwnerRole::sync();
    Role::query()->create(['name' => 'Teknisyen', 'guard_name' => 'web']);
    $staff = User::factory()->state(['user_type' => UserType::Admin])->withRole('Teknisyen')->create();

    $this->actingAs($owner)
        ->patch(route('panel.settings.users.status', $staff), ['status' => UserStatus::Passive->value])
        ->assertSessionHasNoErrors();

    expect($staff->fresh()->status)->toBe(UserStatus::Passive);
});

test('the owner role permissions and the own role permissions are locked', function () {
    $staff = staffWith(['panel.settings.roles.update', 'panel.settings.roles.show']);
    $ownerRole = Role::query()->where('name', OwnerRole::NAME)->firstOrFail();
    $staffRole = Role::query()->where('name', 'Personel')->firstOrFail();

    $this->actingAs($staff)
        ->from(route('panel.settings.roles.index'))
        ->patch(route('panel.settings.roles.update', $ownerRole), ['permissions' => []])
        ->assertSessionHas('toast.type', 'warning');

    $this->actingAs($staff)
        ->from(route('panel.settings.roles.index'))
        ->patch(route('panel.settings.roles.update', $staffRole), ['permissions' => ['panel.settings.roles.update', 'panel.settings.roles.show', 'panel.system.update']])
        ->assertSessionHas('toast', ['type' => 'warning', 'message' => 'Kendi görevinizin yetkilerini değiştiremezsiniz.']);

    expect($ownerRole->fresh()->permissions()->count())->toBeGreaterThan(0)
        ->and($staffRole->fresh()->hasPermissionTo('panel.system.update'))->toBeFalse();

    $this->actingAs($staff)
        ->get(route('panel.settings.roles.show', $ownerRole))
        ->assertInertia(fn (Assert $page) => $page->whereType('locked', 'string'));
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
        ->get(route('panel.settings.users.index'))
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
