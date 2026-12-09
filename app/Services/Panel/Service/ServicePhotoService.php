<?php

declare(strict_types=1);

namespace App\Services\Panel\Service;

use App\Events\Panel\Service\ServicePhotoRemovedEvent;
use App\Events\Panel\Service\ServicePhotosAddedEvent;
use App\Exceptions\ServiceGuardException;
use App\Models\Media;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Services\Support\ImageOptimizer;
use App\Services\Support\MediaService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Servis fotoğrafları: kabulde cihazın durumu, onarım sırasında arıza,
 * teslimde son hali. Dosyalar özel diskte, müşterinin klasöründe durur;
 * ekrana süreli imzalı bağlantıyla gelir.
 */
final class ServicePhotoService
{
    /** Bir kayıttaki en çok fotoğraf. */
    public const LIMIT = 30;

    public function __construct(
        private readonly MediaService $media,
        private readonly ImageOptimizer $images,
    ) {}

    /**
     * @param  list<UploadedFile>  $files
     */
    public function add(ServiceRecord $record, array $files, User $causer): int
    {
        $existing = $record->media()->where('collection', ServiceRecord::PHOTOS)->count();

        if ($existing + count($files) > self::LIMIT) {
            throw new ServiceGuardException('Bir servis kaydına en çok '.self::LIMIT." fotoğraf eklenebilir (şu an {$existing}).");
        }

        // Yarıda kalırsa yazılan dosyalar da silinir (DB geri alınır, disk alınmaz).
        $written = [];

        try {
            DB::transaction(function () use ($record, $files, &$written): void {
                foreach ($files as $file) {
                    // Telefon fotoğrafı 2000 px'e küçülür, yönü düzelir, konum bilgisi silinir.
                    $upload = $this->images->shrinkUpload($file);

                    try {
                        $written[] = $this->media->attach($record, $upload, ServiceRecord::PHOTOS, private: true);
                    } finally {
                        if ($upload !== $file) {
                            @unlink((string) $upload->getRealPath());
                        }
                    }
                }
            });
        } catch (Throwable $e) {
            foreach ($written as $media) {
                Storage::disk($media->disk)->delete($media->path);
            }

            throw $e;
        }

        ServicePhotosAddedEvent::dispatch($record, count($files), $causer);

        return count($files);
    }

    public function remove(ServiceRecord $record, Media $photo, User $causer): void
    {
        if ($photo->mediable_type !== $record->getMorphClass() || $photo->mediable_id !== $record->getKey() || $photo->collection !== ServiceRecord::PHOTOS) {
            throw new ServiceGuardException('Fotoğraf bu servis kaydına ait değil.');
        }

        $name = (string) $photo->original_name;
        $this->media->detach($photo);

        ServicePhotoRemovedEvent::dispatch($record, $name, $causer);
    }

    /**
     * Ekran için fotoğraf listesi (bağlantılar bir saat geçerli).
     *
     * @return list<array{id: string, url: ?string, name: ?string, size: ?int, created_at: ?string}>
     */
    public function list(ServiceRecord $record): array
    {
        return $record->media()
            ->where('collection', ServiceRecord::PHOTOS)
            ->get()
            ->map(fn (Media $media): array => [
                'id' => (string) $media->id,
                'url' => $media->temporaryUrl(now()->addHour()),
                'name' => $media->original_name,
                'size' => $media->size === null ? null : (int) $media->size,
                'created_at' => $media->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();
    }
}
