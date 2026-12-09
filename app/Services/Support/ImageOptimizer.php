<?php

declare(strict_types=1);

namespace App\Services\Support;

use App\Services\Panel\Service\ServicePhotoService;
use GdImage;
use Illuminate\Http\UploadedFile;
use Throwable;

/**
 * Telefonla çekilen fotoğrafları küçültür: en uzun kenar {@see self::MAX_EDGE} px,
 * JPEG (kalite {@see self::QUALITY}), EXIF yönü uygulanmış. Yeniden kodlama EXIF'i
 * (konum dahil) siler. Sonuç asıldan büyük çıkarsa ya da görsel okunamazsa asıl
 * dosyaya dokunulmaz: küçültme hiçbir zaman yüklemeyi bozmaz.
 *
 * Servis fotoğrafları yüklenirken ({@see ServicePhotoService})
 * ve `turaservis:optimize-images` ile var olan fotoğraflarda kullanılır. GD yoksa
 * hiçbir şey yapmaz.
 */
class ImageOptimizer
{
    public const MAX_EDGE = 2000;

    public const QUALITY = 85;

    /** Bundan küçük ve kenarı sınırın altındaki dosyalar olduğu gibi kalır. */
    public const MIN_BYTES = 400 * 1024;

    /** Bundan büyük görseller (piksel) bellek için atlanır. */
    public const MAX_PIXELS = 50_000_000;

    /**
     * Yüklenen fotoğrafın küçültülmüş hali (geçici dosya); gerekmiyorsa ya da
     * küçültülemiyorsa aynı dosya.
     */
    public function shrinkUpload(UploadedFile $file): UploadedFile
    {
        $data = $this->shrink((string) $file->getRealPath());

        if ($data === null) {
            return $file;
        }

        $temp = tempnam(sys_get_temp_dir(), 'tsimg');

        if ($temp === false || file_put_contents($temp, $data) === false) {
            return $file;
        }

        $name = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) ?: 'foto';

        return new UploadedFile($temp, $name.'.jpg', 'image/jpeg', null, true);
    }

    /**
     * Dosyayı yerinde küçültür (yalnız .jpg / .jpeg: yol ve uzantı değişmez).
     * Yeni boyutu döndürür; dokunulmadıysa null.
     */
    public function shrinkInPlace(string $path): ?int
    {
        if (! in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['jpg', 'jpeg'], true)) {
            return null;
        }

        $data = $this->shrink($path);

        if ($data === null || file_put_contents($path, $data) === false) {
            return null;
        }

        return strlen($data);
    }

    /**
     * Küçültülmüş JPEG içeriği; gerekmiyorsa / olmuyorsa null.
     */
    public function shrink(string $source): ?string
    {
        if (! function_exists('imagecreatefromjpeg') || $source === '' || ! is_file($source)) {
            return null;
        }

        $info = @getimagesize($source);

        if ($info === false || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > self::MAX_PIXELS
            || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return null;
        }

        $bytes = (int) filesize($source);
        $orientation = $info[2] === IMAGETYPE_JPEG ? $this->orientation($source) : 1;

        // Küçük, düz duran ve sınırın altındaki fotoğrafa dokunulmaz.
        if (max($info[0], $info[1]) <= self::MAX_EDGE && $bytes < self::MIN_BYTES && $orientation === 1) {
            return null;
        }

        // Ham görüntü genişlik × yükseklik × 4 bayt; aynı anda en çok dört kopya (okunan,
        // düzleştirilen / döndürülen, küçültülen) ve kodlama için pay bırakılır.
        self::ensureMemory($info[0] * $info[1] * 4 * 5 + 32 * 1024 * 1024);

        $image = $this->load($source, $info[2]);

        if ($image === null) {
            return null;
        }

        $image = $this->orient($image, $orientation);
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, self::MAX_EDGE / max($width, $height));

        if ($scale < 1) {
            $scaled = imagescale($image, max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)), IMG_BICUBIC);
            $image = $scaled instanceof GdImage ? $scaled : $image;
        }

        $data = $this->encode($image);

        // Döndürülmesi gereken fotoğraf boyuttan bağımsız yazılır; diğerleri yalnız küçülürse.
        if ($data === null || ($orientation === 1 && strlen($data) >= $bytes)) {
            return null;
        }

        return $data;
    }

    private function load(string $source, int $type): ?GdImage
    {
        try {
            $image = match ($type) {
                IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
                IMAGETYPE_PNG => @imagecreatefrompng($source),
                IMAGETYPE_WEBP => @imagecreatefromwebp($source),
                default => false,
            };
        } catch (Throwable) {
            return null;
        }

        if (! $image instanceof GdImage) {
            return null;
        }

        if ($type === IMAGETYPE_JPEG) {
            return $image;
        }

        // JPEG'de saydamlık yok: saydam alanlar beyaz olur.
        $flat = imagecreatetruecolor(imagesx($image), imagesy($image));

        if (! $flat instanceof GdImage) {
            return null;
        }

        imagefill($flat, 0, 0, (int) imagecolorallocate($flat, 255, 255, 255));
        imagecopy($flat, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));

        return $flat;
    }

    private function orientation(string $source): int
    {
        return function_exists('exif_read_data') ? (int) (@exif_read_data($source)['Orientation'] ?? 1) : 1;
    }

    /** Telefon fotoğraflarındaki EXIF yönü (dik çekilmiş fotoğraf yan durmasın). */
    private function orient(GdImage $image, int $orientation): GdImage
    {
        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };

        return $rotated instanceof GdImage ? $rotated : $image;
    }

    private function encode(GdImage $image): ?string
    {
        imageinterlace($image, true);

        ob_start();
        $ok = imagejpeg($image, null, self::QUALITY);
        $data = (string) ob_get_clean();

        return $ok && $data !== '' ? $data : null;
    }

    private static function ensureMemory(int $bytes): void
    {
        $limit = ini_get('memory_limit');

        if ($limit === false || $limit === '-1') {
            return;
        }

        $current = self::bytes($limit);
        $needed = memory_get_usage() + $bytes;

        if ($needed > $current) {
            @ini_set('memory_limit', (string) min(max($needed, $current), 1024 * 1024 * 1024));
        }
    }

    private static function bytes(string $value): int
    {
        $value = trim($value);
        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
