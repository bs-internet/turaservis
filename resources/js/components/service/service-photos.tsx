import { router } from '@inertiajs/react';
import { ImageOff, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { ConfirmDelete } from '@/components/confirm-delete';
import { Section } from '@/components/panel/page';
import { PhotoButtons } from '@/components/service/photo-picker';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { formatDateTime } from '@/lib/format';
import { destroy, store } from '@/routes/panel/service/photos';

export type ServicePhoto = {
    id: string;
    /** Süreli imzalı bağlantı (bir saat). */
    url: string | null;
    name: string | null;
    size: number | null;
    created_at: string | null;
};

/**
 * Servis kaydının fotoğrafları: telefonda kamera açılır, birden çok fotoğraf
 * seçilebilir. Fotoğraflar özel diskte durur; bağlantılar süreli imzalıdır.
 */
export function ServicePhotos({
    recordId,
    photos,
    limit,
}: {
    recordId: string;
    photos: ServicePhoto[];
    limit: number;
}) {
    const [uploading, setUploading] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const full = photos.length >= limit;

    const upload = (files: File[]) => {
        if (files.length === 0) {
            return;
        }

        setError(null);
        router.post(
            store(recordId).url,
            { photos: files },
            {
                forceFormData: true,
                preserveScroll: true,
                onStart: () => setUploading(true),
                onFinish: () => setUploading(false),
                onError: (errors) =>
                    setError(Object.values(errors)[0] ?? 'Yüklenemedi.'),
            },
        );
    };

    return (
        <Section
            title={`Fotoğraflar${photos.length > 0 ? ` (${photos.length})` : ''}`}
            actions={
                <div className="flex items-center gap-2">
                    {uploading && <Spinner />}
                    <PhotoButtons
                        disabled={uploading || full}
                        onPick={upload}
                    />
                </div>
            }
        >
            {error && <p className="mb-3 text-sm text-destructive">{error}</p>}

            {photos.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    Kayıtta cihazın durumunu, onarımda arızayı belgelemek için
                    fotoğraf ekleyin.
                </p>
            ) : (
                <ul className="grid grid-cols-3 gap-3 sm:grid-cols-4">
                    {photos.map((photo) => (
                        <li
                            key={photo.id}
                            className="group relative aspect-square overflow-hidden rounded-lg border bg-muted"
                        >
                            {photo.url ? (
                                <a
                                    href={photo.url}
                                    target="_blank"
                                    rel="noopener"
                                    title={
                                        photo.created_at
                                            ? formatDateTime(photo.created_at)
                                            : undefined
                                    }
                                >
                                    <img
                                        src={photo.url}
                                        alt={photo.name ?? 'Servis fotoğrafı'}
                                        loading="lazy"
                                        className="size-full object-cover"
                                    />
                                </a>
                            ) : (
                                <div className="flex size-full items-center justify-center text-muted-foreground">
                                    <ImageOff className="size-5" />
                                </div>
                            )}
                            <div className="absolute top-1 right-1 opacity-100 sm:opacity-0 sm:group-hover:opacity-100">
                                <ConfirmDelete
                                    action={destroy({
                                        record: recordId,
                                        photo: photo.id,
                                    })}
                                    title="Fotoğraf silinsin mi?"
                                    description="Fotoğraf kalıcı olarak silinir."
                                    preserveScroll
                                >
                                    <Button
                                        variant="secondary"
                                        size="icon"
                                        className="size-7"
                                        aria-label="Fotoğrafı sil"
                                    >
                                        <Trash2 />
                                    </Button>
                                </ConfirmDelete>
                            </div>
                        </li>
                    ))}
                </ul>
            )}

            {full && (
                <p className="mt-3 text-xs text-muted-foreground">
                    En çok {limit} fotoğraf eklenebilir.
                </p>
            )}
        </Section>
    );
}
