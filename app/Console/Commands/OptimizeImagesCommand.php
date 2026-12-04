<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Media;
use App\Services\Support\ImageOptimizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Var olan JPEG fotoğrafları yerinde küçültür (yeni yüklemeler zaten küçülerek
 * kaydedilir): en uzun kenar 2000 px, EXIF yönü uygulanır, konum bilgisi silinir.
 * Yol değişmez; medya kaydının boyutu güncellenir.
 */
final class OptimizeImagesCommand extends Command
{
    protected $signature = 'turaservis:optimize-images {--dry-run : Yalnız kaç dosyanın küçüleceğini say}';

    protected $description = 'Yüklenmiş JPEG fotoğrafları küçültür (2000 px, EXIF yönü, konum bilgisi silinir).';

    public function handle(ImageOptimizer $images): int
    {
        $count = 0;
        $saved = 0;

        Media::query()
            ->whereIn('mime_type', ['image/jpeg', 'image/jpg'])
            ->orderBy('id')
            ->chunkById(100, function ($items) use ($images, &$count, &$saved): void {
                foreach ($items as $media) {
                    /** @var Media $media */
                    $path = Storage::disk($media->disk)->path($media->path);

                    if (! is_file($path)) {
                        continue;
                    }

                    $before = (int) filesize($path);

                    if ($this->option('dry-run')) {
                        if ($images->shrink($path) !== null) {
                            $count++;
                        }

                        continue;
                    }

                    $size = $images->shrinkInPlace($path);

                    if ($size === null) {
                        continue;
                    }

                    $media->forceFill(['size' => $size])->save();
                    $count++;
                    $saved += max(0, $before - $size);
                }
            });

        if ($this->option('dry-run')) {
            $this->info(__(':count fotoğraf küçültülebilir.', ['count' => $count]));

            return self::SUCCESS;
        }

        $this->info(__(':count fotoğraf küçültüldü, :mb MB yer açıldı.', [
            'count' => $count,
            'mb' => number_format($saved / 1048576, 1, ',', '.'),
        ]));

        return self::SUCCESS;
    }
}
