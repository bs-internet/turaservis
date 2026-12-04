<?php

declare(strict_types=1);

use App\Events\System\DatabaseBackedUpEvent;
use App\Http\Middleware\ThrottleAccountSecurity;
use App\Listeners\System\SendDatabaseBackupMail;
use App\Mail\Auth\EmailChangedMail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\Auth\EmailChangedNotification;
use App\Notifications\System\DatabaseBackupNotification;
use App\Rules\PublicUrlRule;
use App\Services\Support\ImageOptimizer;
use App\Services\System\BackupService;
use App\Support\Permissions\OwnerRole;
use App\Support\Security\PublicUrl;
use App\Support\Security\TrustedProxies;
use App\Support\System\BackupMail;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Bayi Yazılımı çekirdeğinden alınan sıkılaştırmalar: Super Admin görevinin
 * korunması, hesap güvenliği hız sınırı, e-posta değişikliği uyarısı, dış adres
 * (SSRF) denetimi, Cloudflare vekilleri, yedeğin e-postayla gönderimi ve
 * fotoğraf küçültme.
 */

beforeEach(function () {
    $this->withoutVite();
});

// --- Super Admin görevi ------------------------------------------------------

test('the super admin role is not reachable from the panel', function () {
    $admin = User::factory()->admin()->create();
    $role = Role::query()->where('name', 'Super Admin')->firstOrFail();

    $this->actingAs($admin)->get(route('panel.settings.roles.show', $role))->assertNotFound();

    // Önceki sayfa bilinmediğinde düz 404 (bilindiğinde FriendlyErrors geri döndürüp uyarır).
    $this->flushSession();
    $this->actingAs($admin)->patch(route('panel.settings.roles.update', $role), ['name' => 'X', 'permissions' => []])->assertNotFound();
    $this->flushSession();
    $this->actingAs($admin)->delete(route('panel.settings.roles.destroy', $role))->assertNotFound();

    expect(Role::query()->where('name', 'Super Admin')->exists())->toBeTrue();
});

test('no role can be created or renamed as super admin', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('panel.settings.roles.store'), ['name' => ' super admin ', 'permissions' => []])
        ->assertSessionHasErrors('name');

    $role = Role::query()->create(['name' => 'Teknisyen', 'guard_name' => 'web']);

    $this->actingAs($admin)
        ->patch(route('panel.settings.roles.update', $role), ['name' => 'Super Admin', 'permissions' => []])
        ->assertSessionHasErrors('name');

    expect($role->fresh()->name)->toBe('Teknisyen')
        ->and(Role::query()->where('name', 'Super Admin')->count())->toBe(1);
});

test('system roles keep their names', function () {
    $admin = User::factory()->admin()->create();
    $role = Role::query()->where('name', 'Admin')->firstOrFail();

    $this->actingAs($admin)
        ->patch(route('panel.settings.roles.update', $role), ['name' => 'Yönetici', 'permissions' => []])
        ->assertSessionHasErrors('name');

    expect($role->fresh()->name)->toBe('Admin');
});

// --- Hesap güvenliği hız sınırı -------------------------------------------------

test('password confirmation attempts are rate limited per user', function () {
    $user = User::factory()->admin()->create();

    foreach (range(1, ThrottleAccountSecurity::MAX_ATTEMPTS) as $attempt) {
        $this->actingAs($user)->post(route('password.confirm.store'), ['password' => 'yanlis'])->assertStatus(302);
    }

    $this->actingAs($user)->post(route('password.confirm.store'), ['password' => 'password'])->assertStatus(429);
});

// --- E-posta değişikliği uyarısı ------------------------------------------------

test('changing the email warns the previous address', function () {
    Notification::fake();
    $user = User::factory()->admin()->create(['email' => 'eski@ornek.com']);

    $this->actingAs($user)->put(route('panel.profile.email.update'), [
        'email' => 'yeni@ornek.com',
        'current_password' => 'password',
    ])->assertSessionHasNoErrors();

    Notification::assertSentOnDemand(EmailChangedNotification::class, function (EmailChangedNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool {
        return $notifiable->routeNotificationFor('mail') === 'eski@ornek.com'
            && $notification->newEmail === 'yeni@ornek.com';
    });
});

test('the warning masks the new address', function () {
    expect(EmailChangedMail::mask('yeni@ornek.com'))->toBe('y***@ornek.com');
});

// --- Dış adres (SSRF) -----------------------------------------------------------

test('private, loopback and metadata addresses are not public', function () {
    PublicUrl::fake([
        'ic.ornek.com' => '10.0.0.5',
        'karisik.ornek.com' => ['93.184.216.34', '127.0.0.1'],
        'dis.ornek.com' => '93.184.216.34',
    ]);

    expect(PublicUrl::isPublic('http://127.0.0.1/x'))->toBeFalse()
        ->and(PublicUrl::isPublic('http://169.254.169.254/latest/meta-data'))->toBeFalse()
        ->and(PublicUrl::isPublic('http://[::1]/'))->toBeFalse()
        ->and(PublicUrl::isPublic('https://ic.ornek.com/hook'))->toBeFalse()
        ->and(PublicUrl::isPublic('https://karisik.ornek.com/hook'))->toBeFalse()
        ->and(PublicUrl::isPublic('https://cozulmeyen.ornek.com/hook'))->toBeFalse()
        ->and(PublicUrl::isPublic('https://dis.ornek.com/hook'))->toBeTrue()
        ->and(PublicUrl::pinnedOptions('https://dis.ornek.com/hook'))->toBe(['curl' => [CURLOPT_RESOLVE => ['dis.ornek.com:443:93.184.216.34']]])
        ->and(PublicUrl::pinnedOptions('https://ic.ornek.com/hook'))->toBeNull();
});

test('the url rule rejects internal addresses only while the check is on', function () {
    PublicUrl::fake(['ic.ornek.com' => '192.168.1.10']);
    $validate = fn () => Validator::make(['url' => 'https://ic.ornek.com/api'], ['url' => [new PublicUrlRule]])->fails();

    config(['turaservis.security.public_urls' => true]);
    expect($validate())->toBeTrue();

    config(['turaservis.security.public_urls' => false]);
    expect($validate())->toBeFalse();
});

// --- Güvenilen vekiller ---------------------------------------------------------

test('trusted proxies understand the cloudflare keyword', function () {
    expect(TrustedProxies::resolve(null))->toBeNull()
        ->and(TrustedProxies::resolve(' '))->toBeNull()
        ->and(TrustedProxies::resolve('10.0.0.1, *'))->toBe('*')
        ->and(TrustedProxies::resolve('10.0.0.1,cloudflare'))->toBe(['10.0.0.1', ...TrustedProxies::CLOUDFLARE]);
});

// --- Yedeğin e-postayla gönderimi -----------------------------------------------

test('the backup settings page is shown and only the super admin saves it', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('panel.settings.general.backup.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('panel/settings/general/backup')
            ->where('active', false)
            ->where('canEdit', true));

    $this->actingAs($admin)->put(route('panel.settings.general.backup.update'), [
        'backup_mail_to' => 'yedek@ornek.com, ikinci@ornek.com',
        'backup_mail_password' => 'cok-gizli-sifre',
    ])->assertSessionHas('toast.type', 'success');

    expect(BackupMail::addresses())->toBe(['yedek@ornek.com', 'ikinci@ornek.com'])
        ->and(BackupMail::password())->toBe('cok-gizli-sifre')
        // Şifre tabloda açık durmaz.
        ->and(Setting::get(BackupMail::PASSWORD_KEY))->not->toBe('cok-gizli-sifre');

    // Boş şifre kayıtlı şifreyi korur.
    $this->actingAs($admin)->put(route('panel.settings.general.backup.update'), [
        'backup_mail_to' => 'yedek@ornek.com',
        'backup_mail_password' => '',
    ])->assertSessionHasNoErrors();

    expect(BackupMail::password())->toBe('cok-gizli-sifre');

    $this->actingAs($admin)->put(route('panel.settings.general.backup.update'), [
        'backup_mail_to' => 'adres-degil',
    ])->assertSessionHasErrors('backup_mail_to');

    $owner = User::factory()->admin()->create();
    $owner->syncRoles(['Admin']);
    Permission::findOrCreate('panel.settings.general.backup.update', 'web');
    $owner->roles()->first()->givePermissionTo('panel.settings.general.backup.update');

    $this->flushSession();
    $this->actingAs($owner)->put(route('panel.settings.general.backup.update'), [
        'backup_mail_to' => 'baska@ornek.com',
    ])->assertForbidden();
});

test('the daily backup is mailed as an encrypted zip and the temporary zip is removed', function () {
    Notification::fake();
    BackupMail::save('yedek@ornek.com', 'cok-gizli-sifre');

    $path = storage_path(BackupService::DIRECTORY.'/test-mail.sql');
    @mkdir(dirname($path), 0750, true);
    file_put_contents($path, 'CREATE TABLE x (id int);');

    try {
        app(SendDatabaseBackupMail::class)->handle(new DatabaseBackedUpEvent($path));

        Notification::assertSentOnDemand(DatabaseBackupNotification::class, fn (DatabaseBackupNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routeNotificationFor('mail') === ['yedek@ornek.com']
            && $notification->fileName === 'test-mail.sql');

        expect(is_file(storage_path(BackupService::DIRECTORY.'/test-mail.zip')))->toBeFalse();
    } finally {
        @unlink($path);
    }
})->skip(fn () => ! class_exists(ZipArchive::class), 'zip eklentisi yok');

test('without a password the backup is not mailed', function () {
    Notification::fake();
    BackupMail::save('yedek@ornek.com', null);
    config(['turaservis.backup.mail_password' => '']);

    app(SendDatabaseBackupMail::class)->handle(new DatabaseBackedUpEvent(storage_path('yok.sql')));

    Notification::assertNothingSent();
});

// --- Fotoğraf küçültme ----------------------------------------------------------

/** Fotoğrafa benzeyen (iyi sıkışmayan) görsel: gürültü büyütülür. */
function photoLike(string $name, int $width, int $height): UploadedFile
{
    $noise = imagecreatetruecolor(intdiv($width, 10), intdiv($height, 10));

    for ($x = 0; $x < imagesx($noise); $x++) {
        for ($y = 0; $y < imagesy($noise); $y++) {
            imagesetpixel($noise, $x, $y, random_int(0, 0xFFFFFF));
        }
    }

    $image = imagescale($noise, $width, $height, IMG_BICUBIC);
    $path = tempnam(sys_get_temp_dir(), 'tstest');
    imagepng($image, $path);

    return new UploadedFile($path, $name, 'image/png', null, true);
}

test('large photos are shrunk to the max edge as jpeg', function () {
    $file = photoLike('buyuk.png', 3000, 1500);

    $shrunk = app(ImageOptimizer::class)->shrinkUpload($file);

    try {
        [$width, $height, $type] = getimagesize((string) $shrunk->getRealPath());

        expect($shrunk)->not->toBe($file)
            ->and($shrunk->getClientOriginalName())->toBe('buyuk.jpg')
            ->and($width)->toBe(ImageOptimizer::MAX_EDGE)
            ->and($height)->toBe(1000)
            ->and($type)->toBe(IMAGETYPE_JPEG);
    } finally {
        @unlink((string) $shrunk->getRealPath());
    }
})->skip(fn () => ! function_exists('imagecreatefromjpeg'), 'GD yok');

test('small photos stay as they are', function () {
    $file = UploadedFile::fake()->image('kucuk.jpg', 800, 600);

    expect(app(ImageOptimizer::class)->shrinkUpload($file))->toBe($file);
})->skip(fn () => ! function_exists('imagecreatefromjpeg'), 'GD yok');

test('a role cannot carry an action without the screen it needs', function () {
    OwnerRole::sync();
    $admin = User::factory()->admin()->create();

    // Müşteriyi düzenlemek müşteri kartını, kart da listeyi ister.
    $this->actingAs($admin)
        ->post(route('panel.settings.roles.store'), ['name' => 'Eksik', 'permissions' => ['panel.members.edit']])
        ->assertSessionHasErrors('permissions');

    $this->actingAs($admin)
        ->post(route('panel.settings.roles.store'), [
            'name' => 'Tam',
            'permissions' => ['panel.members.index', 'panel.members.show', 'panel.members.edit'],
        ])
        ->assertSessionHasNoErrors();

    $this->get(route('panel.settings.roles.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('permissionGroups', fn ($groups) => collect($groups)->flatten(1)
                ->firstWhere('name', 'panel.members.edit')['requires'][0][0]['name'] === 'panel.members.show')
        );
});
