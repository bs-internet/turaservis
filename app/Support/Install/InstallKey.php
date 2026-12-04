<?php

declare(strict_types=1);

namespace App\Support\Install;

use Illuminate\Support\Str;
use Throwable;

/**
 * Kurulum anahtarı: dosyalar sunucuya yüklendikten sonra kurulumu, siteyi ilk
 * açan herhangi biri değil, sunucuya erişimi olan kişi yapabilsin diye.
 *
 * Sihirbaz ilk açıldığında `storage/app/private/kurulum-anahtari.txt` dosyasına
 * rastgele bir anahtar yazılır; kuran kişi dosyayı hosting panelinin dosya
 * yöneticisinden (ya da FTP / terminalden) açıp anahtarı sihirbaza girer.
 * Kurulum bitince dosya silinir. Terminalden kurulum (`turaservis:setup`)
 * anahtar istemez.
 */
final class InstallKey
{
    public const SESSION_KEY = 'install.unlocked';

    public function __construct(private readonly string $path) {}

    public function path(): string
    {
        return $this->path;
    }

    /**
     * Proje köküne göre yol (sihirbazda gösterilir).
     */
    public function relativePath(): string
    {
        return ltrim(Str::after(str_replace('\\', '/', $this->path), str_replace('\\', '/', base_path())), '/');
    }

    /**
     * Anahtar dosyası yoksa oluşturur. Yazılamıyorsa false (klasör izni).
     */
    public function ensure(): bool
    {
        if (is_file($this->path) && $this->read() !== '') {
            return true;
        }

        try {
            if (! is_dir(dirname($this->path))) {
                mkdir(dirname($this->path), 0750, true);
            }

            $key = implode('-', str_split(Str::upper(Str::random(12)), 4));

            return @file_put_contents($this->path, $key.PHP_EOL, LOCK_EX) !== false;
        } catch (Throwable) {
            return false;
        }
    }

    public function matches(string $input): bool
    {
        $key = $this->read();
        $input = Str::upper(trim($input));

        return $key !== '' && $input !== '' && hash_equals($key, $input);
    }

    public function forget(): void
    {
        if (is_file($this->path)) {
            @unlink($this->path);
        }
    }

    private function read(): string
    {
        return is_file($this->path) ? Str::upper(trim((string) file_get_contents($this->path))) : '';
    }
}
