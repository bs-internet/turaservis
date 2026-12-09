<?php

declare(strict_types=1);

use App\Models\InstalledModule;
use App\Models\Setting;
use App\Models\User;
use App\Services\System\UpdateService;
use App\Support\Install\DatabaseErrorMessage;
use App\Support\Install\EnvironmentFile;
use App\Support\Install\InstallKey;
use App\Support\Install\InstallState;
use App\Support\Install\Requirements;
use App\Support\Modules\ModuleState;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();

    $dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'turaservis-install-'.uniqid();
    mkdir($dir);
    $this->envPath = $dir.DIRECTORY_SEPARATOR.'.env';
    file_put_contents($this->envPath, "APP_NAME=Laravel\nAPP_ENV=local\nAPP_DEBUG=true\nDB_HOST=127.0.0.1\n");

    $this->app->instance(EnvironmentFile::class, new EnvironmentFile($this->envPath));

    $this->keyPath = $dir.DIRECTORY_SEPARATOR.'kurulum-anahtari.txt';
    $this->app->instance(InstallKey::class, new InstallKey($this->keyPath));
});

afterEach(function () {
    @unlink($this->keyPath);
    @unlink($this->envPath);
    @rmdir(dirname($this->envPath));
});

/** Sistemi "kurulmamış" yapar (testler varsayılan olarak kurulu çalışır). */
function notInstalled(): void
{
    config(['turaservis.installed' => false]);
    app()->instance(InstallState::class, new InstallState(app(EnvironmentFile::class)));
}

/**
 * .env'deki bağlantı henüz çalışmıyor (yeni kurulum). Test veritabanı MySQL olduğundan
 * sihirbaz onu "hazır" sayardı; yalnız sihirbazın denediği ayarlar bozulur, açık test
 * bağlantısı etkilenmez.
 */
function noDatabaseYet(): void
{
    config(['database.connections.mysql.port' => 1]);
}

test('every page leads to the installer until the system is installed', function () {
    notInstalled();
    noDatabaseYet();

    $this->get('/panel')->assertRedirect('/kurulum');
    $this->get('/login')->assertRedirect('/kurulum');

    $this->get('/kurulum')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('install/index')
            ->has('requirements')
            ->has('passes')
            ->where('unlocked', false)
            ->where('key_ready', true)
            ->where('database_ready', false)
            ->has('database.host'));

    // İlk açılışta sunucuda kurulum anahtarı oluşur.
    expect(file_get_contents($this->keyPath))->toMatch('/^[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}\s*$/');
});

test('the database and install steps stay locked until the install key is entered', function () {
    notInstalled();

    $this->post('/kurulum/veritabani', ['host' => '127.0.0.1', 'port' => 3306, 'database' => 'x', 'username' => 'x'])
        ->assertRedirect(route('install.show'))
        ->assertSessionHasErrors(['key' => 'Önce kurulum anahtarını girin.']);

    $this->post('/kurulum', [])
        ->assertRedirect(route('install.show'))
        ->assertSessionHasErrors('key');

    expect(file_get_contents($this->envPath))->not->toContain('DB_DATABASE=x');
});

test('a wrong install key is rejected and the right one unlocks the wizard', function () {
    notInstalled();
    app(InstallKey::class)->ensure();
    $key = trim((string) file_get_contents($this->keyPath));

    $this->from('/kurulum')->post('/kurulum/anahtar', ['key' => 'YANL-ISAN-AHTR'])
        ->assertRedirect('/kurulum')
        ->assertSessionHasErrors('key')
        ->assertSessionMissing('install.unlocked');

    // Küçük harf ve boşlukla girilse de kabul edilir.
    $this->post('/kurulum/anahtar', ['key' => '  '.strtolower($key).' '])
        ->assertRedirect(route('install.show'))
        ->assertSessionHas('install.unlocked', true);
});

test('the installer is closed once the system is installed', function () {
    $this->get('/kurulum')->assertNotFound();
    $this->post('/kurulum', [])->assertNotFound();
});

test('a database that cannot be reached is reported', function () {
    notInstalled();

    $this->withSession(['install.unlocked' => true])
        ->from('/kurulum')
        ->post('/kurulum/veritabani', [
            'host' => '127.0.0.1',
            'port' => 1,
            'database' => 'yok',
            'username' => 'yok',
            'password' => 'yok',
        ])
        ->assertRedirect('/kurulum')
        ->assertSessionHasErrors(['database' => 'Veritabanı sunucusuna ulaşılamadı. Sunucu adresini ve portu kontrol edin; MySQL / MariaDB çalışıyor olmalı.']);

    expect(file_get_contents($this->envPath))->not->toContain('DB_DATABASE=yok');
});

test('database errors are shown as plain Turkish messages', function (string $raw, string $expected) {
    expect(DatabaseErrorMessage::for(new PDOException($raw), 'bayi'))->toBe($expected);
})->with([
    'wrong password' => [
        "SQLSTATE[HY000] [1045] Access denied for user 'root'@'localhost' (using password: NO)",
        'Kullanıcı adı ya da şifre hatalı. Veritabanı kullanıcısının adını ve şifresini kontrol edin.',
    ],
    'missing database' => [
        "SQLSTATE[HY000] [1049] Unknown database 'bayi'",
        '"bayi" adında bir veritabanı bulunamadı. Önce boş bir veritabanı oluşturun ya da adını kontrol edin.',
    ],
    'server down' => [
        'SQLSTATE[HY000] [2002] No connection could be made because the target machine actively refused it',
        'Veritabanı sunucusuna ulaşılamadı. Sunucu adresini ve portu kontrol edin; MySQL / MariaDB çalışıyor olmalı.',
    ],
    'tables already there' => [
        "SQLSTATE[42S01]: Base table or view already exists: 1050 Table 'addresses' already exists (Connection: mysql, SQL: create table `addresses` (...))",
        'Veritabanı boş değil: içinde başka tablolar var. Boş bir veritabanı seçin ya da içindeki tabloları silip yeniden deneyin.',
    ],
    'unknown error keeps a short detail without SQL' => [
        'SQLSTATE[HY000]: General error: 9999 Something odd (Connection: mysql, SQL: select 1)',
        'Veritabanı işlemi başarısız oldu. Bilgileri kontrol edip yeniden deneyin. (Ayrıntı: SQLSTATE[HY000]: General error: 9999 Something odd)',
    ],
]);

test('non-database installer errors pass through unchanged', function () {
    expect(DatabaseErrorMessage::for(new RuntimeException('Kurulum zaten sürüyor; lütfen bekleyin.')))
        ->toBe('Kurulum zaten sürüyor; lütfen bekleyin.');
});

test('the installer loads core data, creates the admin and locks itself', function () {
    notInstalled();
    $this->mock(Requirements::class, fn ($mock) => $mock->shouldReceive('passes')->andReturn(true));
    app(InstallKey::class)->ensure();

    // Veritabanı adımı tamamlanmış (oturum bayrağı); kurulum test veritabanına yapılır.
    $this->withSession(['install.unlocked' => true, 'install.database' => true])->post('/kurulum', [
        'app_name' => 'Örnek Teknik Servis',
        'admin_name' => 'Ayşe Yılmaz',
        'admin_email' => 'ayse@ornek.com',
        'admin_password' => 'Guclu-Sifre-2026',
        'admin_password_confirmation' => 'Guclu-Sifre-2026',
        'sample_data' => '0',
    ])
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('install/done')
            ->where('admin_email', 'ayse@ornek.com'));

    $admin = User::query()->where('email', 'ayse@ornek.com')->firstOrFail();
    $env = (string) file_get_contents($this->envPath);

    expect($admin->hasRole('Sahip'))->toBeTrue()
        ->and($admin->email_verified_at)->not->toBeNull()
        ->and(Setting::query()->where('key', 'app_name')->value('value'))->toBe('Örnek Teknik Servis')
        ->and(app(InstallState::class)->installed())->toBeTrue()
        ->and($env)->toContain('TURASERVIS_INSTALLED=true')
        ->and($env)->toContain('APP_NAME="Örnek Teknik Servis"')
        ->and($env)->toContain('APP_ENV=production')
        ->and($env)->toContain('APP_DEBUG=false')
        ->and($env)->toContain('LOG_LEVEL=warning')
        // Kurulum bitince anahtar dosyası silinir.
        ->and(file_exists($this->keyPath))->toBeFalse();
});

test('modules shipped in the package are set up during installation', function () {
    notInstalled();
    $this->mock(Requirements::class, fn ($mock) => $mock->shouldReceive('passes')->andReturn(true));
    // Pakette gelen iki eklenti; demo-addon demo'ya ihtiyaç duyar (önce demo kurulmalı).
    $statePath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'turaservis-install-modules-'.uniqid().'.json';
    $this->app->instance(ModuleState::class, new ModuleState($statePath));
    config(['turaservis.module_discovery_paths' => [base_path('tests/Fixtures/Modules/*/module.json')]]);

    expect(app(UpdateService::class)->pendingModules())->toBe(['demo', 'demo-addon']);

    // Projede kurulu gerçek eklentiler (vendor) tablo oluşturulurken kayıt edilmiş olabilir; yalnız pakettekiler eklenmeli.
    $before = InstalledModule::query()->pluck('key')->all();

    $this->withSession(['install.unlocked' => true, 'install.database' => true])->post('/kurulum', [
        'app_name' => 'Örnek Teknik Servis',
        'admin_name' => 'Ayşe Yılmaz',
        'admin_email' => 'ayse@ornek.com',
        'admin_password' => 'Guclu-Sifre-2026',
        'admin_password_confirmation' => 'Guclu-Sifre-2026',
        'sample_data' => '0',
    ])->assertOk();

    expect(InstalledModule::query()->whereNotIn('key', $before)->pluck('key')->sort()->values()->all())->toBe(['demo', 'demo-addon'])
        ->and(app(UpdateService::class)->pending())->toBeFalse();

    @unlink($statePath);
});

test('the admin password must be strong even though the installer runs in local mode', function (string $password) {
    notInstalled();

    $this->withSession(['install.unlocked' => true, 'install.database' => true])->post('/kurulum', [
        'app_name' => 'Örnek Teknik Servis',
        'admin_name' => 'Ayşe Yılmaz',
        'admin_email' => 'ayse@ornek.com',
        'admin_password' => $password,
        'admin_password_confirmation' => $password,
        'sample_data' => '0',
    ])->assertSessionHasErrors('admin_password');
})->with(['password', 'kisaSifre1!', 'uzunsifre-2026', 'UzunSifreSembolsuz2026']);

test('the installer does not start before the database step', function () {
    notInstalled();
    noDatabaseYet();
    $this->mock(Requirements::class, fn ($mock) => $mock->shouldReceive('passes')->andReturn(true));

    $this->withSession(['install.unlocked' => true])->post('/kurulum', [
        'app_name' => 'Örnek Teknik Servis',
        'admin_name' => 'Ayşe Yılmaz',
        'admin_email' => 'ayse@ornek.com',
        'admin_password' => 'Guclu-Sifre-2026',
        'admin_password_confirmation' => 'Guclu-Sifre-2026',
        'sample_data' => '0',
    ])->assertRedirect(route('install.show'));

    expect(User::query()->where('email', 'ayse@ornek.com')->exists())->toBeFalse();
});

test('a database with users but no super admin (half-finished install) does not count as installed', function () {
    config(['turaservis.installed' => null]);
    User::query()->each(fn (User $user) => $user->syncRoles([]));

    expect((new InstallState(app(EnvironmentFile::class)))->installed())->toBeFalse();
});

test('installer input is validated', function () {
    notInstalled();

    $this->withSession(['install.unlocked' => true])
        ->post('/kurulum', ['admin_email' => 'gecersiz', 'admin_password' => 'kisa'])
        ->assertSessionHasErrors(['app_name', 'admin_name', 'admin_email', 'admin_password', 'sample_data']);
});

test('the environment file keeps other lines and quotes values when needed', function () {
    $env = new EnvironmentFile($this->envPath);

    $env->set(['APP_NAME' => 'Tura Servis', 'DB_HOST' => 'db.local', 'DB_PASSWORD' => 'p@ss$word"x', 'NEW_KEY' => true]);

    expect(file_get_contents($this->envPath))->toBe(implode("\n", [
        'APP_NAME="Tura Servis"',
        'APP_ENV=local',
        'APP_DEBUG=true',
        'DB_HOST=db.local',
        'DB_PASSWORD="p@ss\$word\"x"',
        'NEW_KEY=true',
    ])."\n");
});

test('the environment file opens commented example lines in place instead of appending', function () {
    file_put_contents($this->envPath, "DB_CONNECTION=mysql\n# DB_HOST=127.0.0.1\n#DB_DATABASE=laravel\n\nSESSION_DRIVER=database\n");

    (new EnvironmentFile($this->envPath))->set(['DB_HOST' => 'localhost', 'DB_DATABASE' => 'turaservis']);

    expect(file_get_contents($this->envPath))->toBe("DB_CONNECTION=mysql\nDB_HOST=localhost\nDB_DATABASE=turaservis\n\nSESSION_DRIVER=database\n");
});

test('an existing system without the install flag counts as installed and gets the flag', function () {
    config(['turaservis.installed' => null]);
    $state = new InstallState(app(EnvironmentFile::class));

    expect($state->installed())->toBeTrue()
        ->and(file_get_contents($this->envPath))->toContain('TURASERVIS_INSTALLED=true');
});

/**
 * Bayrak yokken veritabanına ulaşılamıyor: varsayılan bağlantı kapalı bir porta
 * yönlenir (açık test bağlantısı etkilenmez), ortam verilen değere alınır.
 */
function installStateWithoutDatabase(string $environment): bool
{
    $previousConnection = config('database.default');

    config([
        'turaservis.installed' => null,
        'database.connections.unreachable' => [...config('database.connections.mysql'), 'url' => null, 'unix_socket' => '', 'host' => '127.0.0.1', 'port' => 1, 'database' => 'turaservis_yok'],
        'database.default' => 'unreachable',
    ]);
    $previous = app()->environment();
    app()->instance('env', $environment);

    try {
        return (new InstallState(app(EnvironmentFile::class)))->installed();
    } finally {
        app()->instance('env', $previous);
        config(['database.default' => $previousConnection]);
    }
}

test('a database outage does not reopen the installer on a live system without the flag', function () {
    expect(installStateWithoutDatabase('production'))->toBeTrue()
        // Bayrak tahminle yazılmaz: veritabanı dönünce Sahip / Super Admin denetimi yeniden yapılır.
        ->and(file_get_contents($this->envPath))->not->toContain('TURASERVIS_INSTALLED');
});

test('an unreachable database before going live still means a fresh install', function () {
    expect(installStateWithoutDatabase('local'))->toBeFalse();
});

test('the setup command does nothing on an installed system', function () {
    $this->artisan('turaservis:setup')->expectsOutputToContain('Sistem zaten kurulu.')->assertSuccessful();
});
