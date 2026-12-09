import { Camera, X } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';

/** Uzun kenar sınırı ve JPEG kalitesi: telefon fotoğrafı ~300 KB'a iner. */
const MAX_SIDE = 1600;
const QUALITY = 0.82;

/**
 * Fotoğrafı tarayıcıda küçültüp JPEG'e çevirir (yükleme sınırına takılmaz,
 * HEIC de JPEG olur). Çözülemeyen dosya olduğu gibi gönderilir; sunucu
 * uygun değilse anlamlı hata verir.
 */
async function compress(file: File): Promise<File> {
    try {
        const bitmap = await createImageBitmap(file);
        const scale = Math.min(
            1,
            MAX_SIDE / Math.max(bitmap.width, bitmap.height),
        );
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);
        canvas
            .getContext('2d')
            ?.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        bitmap.close();

        const blob = await new Promise<Blob | null>((resolve) =>
            canvas.toBlob(resolve, 'image/jpeg', QUALITY),
        );

        if (!blob) {
            return file;
        }

        const name = file.name.replace(/\.[^.]+$/, '') || 'fotograf';

        return new File([blob], `${name}.jpg`, { type: 'image/jpeg' });
    } catch {
        return file;
    }
}

/**
 * "Fotoğraf çek": telefonda doğrudan arka kamerayı açar; her basışta bir
 * fotoğraf çekilir. (Masaüstünde kamera yoksa tarayıcı dosya seçtirir.)
 */
export function PhotoButtons({
    onPick,
    disabled,
    size = 'sm',
}: {
    onPick: (files: File[]) => void;
    disabled?: boolean;
    size?: 'sm' | 'default';
}) {
    const camera = useRef<HTMLInputElement>(null);
    const [preparing, setPreparing] = useState(false);

    const pick = async (input: HTMLInputElement) => {
        const files = Array.from(input.files ?? []);
        input.value = '';

        if (files.length === 0) {
            return;
        }

        setPreparing(true);
        onPick(await Promise.all(files.map(compress)));
        setPreparing(false);
    };

    return (
        <>
            <input
                ref={camera}
                type="file"
                accept="image/*"
                capture="environment"
                className="hidden"
                onChange={(event) => void pick(event.target)}
            />
            <Button
                type="button"
                variant="outline"
                size={size}
                disabled={disabled || preparing}
                onClick={() => camera.current?.click()}
            >
                {preparing ? <Spinner /> : <Camera />}
                Fotoğraf çek
            </Button>
        </>
    );
}

/** Henüz yüklenmemiş fotoğraflar: önizleme ve çıkarma (servis kabul formu). */
export function PhotoPicker({
    files,
    onChange,
    max,
    error,
}: {
    files: File[];
    onChange: (files: File[]) => void;
    max: number;
    error?: string;
}) {
    const previews = useMemo(
        () => files.map((file) => URL.createObjectURL(file)),
        [files],
    );

    useEffect(
        () => () => previews.forEach((url) => URL.revokeObjectURL(url)),
        [previews],
    );

    return (
        <div className="flex flex-col gap-3">
            <PhotoButtons
                disabled={files.length >= max}
                onPick={(picked) =>
                    onChange([...files, ...picked].slice(0, max))
                }
            />
            {files.length > 0 && (
                <ul className="grid grid-cols-4 gap-2 sm:grid-cols-6">
                    {files.map((file, index) => (
                        <li
                            key={`${file.name}-${index}`}
                            className="relative aspect-square overflow-hidden rounded-lg border bg-muted"
                        >
                            <img
                                src={previews[index]}
                                alt={file.name}
                                className="size-full object-cover"
                            />
                            <Button
                                type="button"
                                variant="secondary"
                                size="icon"
                                className="absolute top-1 right-1 size-6"
                                aria-label="Fotoğrafı çıkar"
                                onClick={() =>
                                    onChange(
                                        files.filter((_, i) => i !== index),
                                    )
                                }
                            >
                                <X />
                            </Button>
                        </li>
                    ))}
                </ul>
            )}
            {error && <p className="text-sm text-destructive">{error}</p>}
            {files.length >= max && (
                <p className="text-xs text-muted-foreground">
                    Kayıtta en çok {max} fotoğraf eklenebilir; fazlasını kayıt
                    detayından ekleyin.
                </p>
            )}
        </div>
    );
}
