import type { Method } from '@inertiajs/core';
import { Save, Trash2, X } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';

import { ConfirmDelete } from '@/components/confirm-delete';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import {
    Sheet,
    SheetClose,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';

/**
 * Ekleme / düzenleme formu için sağdan açılan panel. Telefonda modal yerine
 * tam boy panel olarak açılır; gövde kayar, Vazgeç / Kaydet altta sabit durur.
 * Düzenlemede silme işlemi `danger` ile formun altına (tablo satırına değil)
 * konur.
 */
export function FormSheet({
    title,
    description,
    onSubmit,
    onClose,
    processing = false,
    submitLabel = 'Kaydet',
    submitIcon,
    destructive = false,
    danger,
    children,
}: {
    title: string;
    description?: ReactNode;
    /** Verilmezse panel yalnız bilgi gösterir (Kaydet yok, "Kapat"). */
    onSubmit?: (event: FormEvent) => void;
    onClose: () => void;
    processing?: boolean;
    submitLabel?: string;
    submitIcon?: ReactNode;
    destructive?: boolean;
    danger?: ReactNode;
    children: ReactNode;
}) {
    return (
        <Sheet open onOpenChange={(open) => !open && onClose()}>
            <SheetContent className="w-full sm:max-w-md">
                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        onSubmit?.(event);
                    }}
                    className="flex min-h-0 flex-1 flex-col"
                >
                    <SheetHeader>
                        <SheetTitle>{title}</SheetTitle>
                        {description && (
                            <SheetDescription>{description}</SheetDescription>
                        )}
                    </SheetHeader>

                    <div className="flex min-h-0 flex-1 flex-col gap-5 overflow-y-auto px-4 pb-4">
                        {children}

                        {danger && (
                            <>
                                <Separator />
                                {danger}
                            </>
                        )}
                    </div>

                    <SheetFooter className="flex-row justify-end border-t">
                        <SheetClose asChild>
                            <Button type="button" variant="outline">
                                <X />
                                {onSubmit ? 'Vazgeç' : 'Kapat'}
                            </Button>
                        </SheetClose>
                        {onSubmit && (
                            <Button
                                type="submit"
                                variant={
                                    destructive ? 'destructive' : 'default'
                                }
                                disabled={processing}
                            >
                                {processing ? (
                                    <Spinner />
                                ) : (
                                    (submitIcon ?? <Save />)
                                )}
                                {submitLabel}
                            </Button>
                        )}
                    </SheetFooter>
                </form>
            </SheetContent>
        </Sheet>
    );
}

/** Düzenleme panelinin altındaki silme bölümü (onaylı). */
export function DeleteSection({
    action,
    title,
    description,
    confirmTitle,
}: {
    action: { url: string; method: Method };
    title: string;
    description: string;
    confirmTitle: string;
}) {
    return (
        <div className="flex flex-col gap-3">
            <div className="flex flex-col gap-1">
                <div className="text-sm font-medium">{title}</div>
                <p className="text-sm text-muted-foreground">{description}</p>
            </div>
            <div className="flex justify-end">
                <ConfirmDelete
                    action={action}
                    title={confirmTitle}
                    description={description}
                >
                    <Button type="button" variant="destructive">
                        <Trash2 data-icon="inline-start" />
                        {title}
                    </Button>
                </ConfirmDelete>
            </div>
        </div>
    );
}
