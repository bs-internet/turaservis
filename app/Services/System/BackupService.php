<?php

declare(strict_types=1);

namespace App\Services\System;

use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Throwable;
use ZipArchive;

/**
 * Veritabanı yedeği: mysqldump ile `storage/app/private/backups/` altına SQL
 * dosyası. Günlük yedeği zamanlayıcıdaki `turaservis:backup`, güncelleme öncesi
 * yedeği `turaservis:update` (UpdateService) alır. Klasör web'den erişilemez
 * (private disk; dosya adresi verilmez). `turaservis.backup.disk` tanımlıysa
 * günlük yedeğin şifreli kopyası o diske de gönderilir ({@see self::offsite()}).
 */
final class BackupService
{
    public const DIRECTORY = 'app/private/backups';

    /**
     * Yedek alır; yolunu (proje köküne göre) döndürür. Araç yoksa ya da
     * başarısızsa null.
     */
    public function database(): ?string
    {
        /** @var array{host?: string, port?: int|string, database?: string, username?: string, password?: string} $db */
        $db = config('database.connections.'.config('database.default'), []);

        if (config('database.default') !== 'mysql' && config('database.default') !== 'mariadb') {
            return null;
        }

        $dir = storage_path(self::DIRECTORY);
        $relative = 'storage/'.self::DIRECTORY.'/'.now()->format('Y-m-d-His').'.sql';
        $path = $dir.DIRECTORY_SEPARATOR.basename($relative);

        try {
            if (! is_dir($dir)) {
                mkdir($dir, 0750, true);
            }

            $result = Process::timeout(600)
                ->env(['MYSQL_PWD' => (string) ($db['password'] ?? '')])
                ->run([
                    'mysqldump',
                    '--single-transaction',
                    '--skip-lock-tables',
                    '--host='.($db['host'] ?? '127.0.0.1'),
                    '--port='.($db['port'] ?? '3306'),
                    '--user='.($db['username'] ?? 'root'),
                    '--result-file='.$path,
                    (string) ($db['database'] ?? ''),
                ]);
        } catch (Throwable) {
            return null;
        }

        if (! $result->successful() || ! is_file($path) || filesize($path) === 0) {
            @unlink($path);

            return null;
        }

        return $relative;
    }

    /**
     * Yedeği (tam yol) AES-256 şifreli zip'e koyar (e-posta eki için); zip'in tam yolunu
     * döndürür. Zip eklentisi yoksa ya da yazılamazsa null. Çağıran siler.
     */
    public function archive(string $source, string $password): ?string
    {
        if (! class_exists(ZipArchive::class) || ! is_file($source)) {
            return null;
        }

        $target = preg_replace('/\.sql$/', '', $source).'.zip';
        $zip = new ZipArchive;

        if ($zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return null;
        }

        $name = basename($source);
        $ok = $zip->setPassword($password)
            && $zip->addFile($source, $name)
            && $zip->setEncryptionName($name, ZipArchive::EM_AES_256);

        if (! $zip->close() || ! $ok) {
            @unlink($target);

            return null;
        }

        return $target;
    }

    /**
     * Yedeğin (proje köküne göre yol) bir kopyasını sunucu dışı diske gönderir:
     * parola tanımlıysa AES-256 şifreli zip, değilse SQL dosyası. Uzak yolu
     * döndürür; disk tanımlı değilse ya da gönderilemezse null.
     */
    public function offsite(string $relative): ?string
    {
        $disk = config('turaservis.backup.disk');

        if (! is_string($disk) || $disk === '') {
            return null;
        }

        $source = base_path($relative);
        $password = (string) config('turaservis.backup.password', '');
        $file = $password !== '' ? $this->archive($source, $password) : $source;

        if ($file === null) {
            return null;
        }

        try {
            $stream = fopen($file, 'rb');
            $remote = 'turaservis-backups/'.basename($file);
            $ok = $stream !== false && Storage::disk($disk)->writeStream($remote, $stream);

            if (is_resource($stream)) {
                fclose($stream);
            }
        } catch (Throwable) {
            $ok = false;
        } finally {
            if ($file !== $source) {
                @unlink($file);
            }
        }

        return $ok ? $disk.':'.$remote : null;
    }

    /**
     * En yeni `$keep` yedek kalır, eskiler silinir. Silinen dosya sayısını döndürür.
     */
    public function prune(int $keep): int
    {
        $files = glob(storage_path(self::DIRECTORY).DIRECTORY_SEPARATOR.'*.sql') ?: [];

        // Dosya adı tarih-saattir (Y-m-d-His): ada göre sıralama tarihe göre sıralamadır.
        rsort($files);

        $deleted = 0;

        foreach (array_slice($files, max(1, $keep)) as $file) {
            if (@unlink($file)) {
                $deleted++;
            }
        }

        return $deleted;
    }
}
