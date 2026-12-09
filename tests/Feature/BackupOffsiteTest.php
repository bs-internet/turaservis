<?php

declare(strict_types=1);

use App\Services\System\BackupService;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->relative = 'storage/'.BackupService::DIRECTORY.'/test-offsite.sql';
    @mkdir(dirname(base_path($this->relative)), 0750, true);
    file_put_contents(base_path($this->relative), 'CREATE TABLE x (id int);');
});

afterEach(function () {
    @unlink(base_path($this->relative));
});

test('without a backup disk nothing leaves the server', function () {
    config(['turaservis.backup.disk' => null]);

    expect(app(BackupService::class)->offsite($this->relative))->toBeNull();
});

test('the backup is copied to the configured disk as an encrypted zip', function () {
    Storage::fake('yedek');
    config(['turaservis.backup.disk' => 'yedek', 'turaservis.backup.password' => 'gizli-parola']);

    expect(app(BackupService::class)->offsite($this->relative))->toBe('yedek:turaservis-backups/test-offsite.zip');

    Storage::disk('yedek')->assertExists('turaservis-backups/test-offsite.zip');
    // Geçici zip yerelde kalmaz; SQL yedeği yerinde durur.
    expect(is_file(base_path('storage/'.BackupService::DIRECTORY.'/test-offsite.zip')))->toBeFalse()
        ->and(is_file(base_path($this->relative)))->toBeTrue();
})->skip(fn () => ! class_exists(ZipArchive::class), 'zip eklentisi yok');

test('without a password the sql file itself is copied', function () {
    Storage::fake('yedek');
    config(['turaservis.backup.disk' => 'yedek', 'turaservis.backup.password' => null]);

    expect(app(BackupService::class)->offsite($this->relative))->toBe('yedek:turaservis-backups/test-offsite.sql');
    expect(Storage::disk('yedek')->get('turaservis-backups/test-offsite.sql'))->toBe('CREATE TABLE x (id int);');
});
