import { router } from '@inertiajs/react';
import { ArrowRight, ScanBarcode } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useCan, useIsSuperAdmin } from '@/hooks/use-permissions';
import { create } from '@/routes/panel/service';

/**
 * Servis kaydını başlatan seri no kutusu (spotlight). Barkod okuyucu seri
 * noyu yazıp Enter gönderince kabul ekranı bu seri noyla açılır: tam eşleşen
 * cihaz seçilir, eşleşme yoksa yeni cihaz formu açılır, cihaz serviste ise
 * açık kaydı bildirilir. Seri nosu olmayan cihaz için "Seri no olmadan devam
 * et" kabul ekranını boş açar.
 *
 * Üst çubuk, Servisler ve müşteri kartı aynı kutuyu kullanır; müşteri
 * kartından açılınca müşteri (`customer`, hesap kimliği) seçili gelir.
 */
export function ScanIntakeDialog({
    open,
    onOpenChange,
    customer,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** Müşteri kartından: kabulde seçili gelecek müşteri (hesap kimliği). */
    customer?: { id: string; name: string } | null;
}) {
    const [serial, setSerial] = useState('');

    const changeOpen = (next: boolean) => {
        onOpenChange(next);

        if (!next) {
            setSerial('');
        }
    };

    const start = (value: string) => {
        changeOpen(false);
        router.visit(
            create({
                query: {
                    serial: value || undefined,
                    customer: customer?.id,
                },
            }).url,
        );
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const value = serial.trim();

        if (value !== '') {
            start(value);
        }
    };

    return (
        <Dialog open={open} onOpenChange={changeOpen}>
            <DialogContent
                className="top-[15%] translate-y-0 overflow-hidden p-0 sm:max-w-xl"
                showCloseButton={false}
            >
                <DialogHeader className="sr-only">
                    <DialogTitle>Seri no ile servis kaydı</DialogTitle>
                    <DialogDescription>
                        Cihazın seri numarasını okutun ya da yazın.
                    </DialogDescription>
                </DialogHeader>
                <form onSubmit={submit}>
                    <div className="flex h-12 items-center gap-2 border-b px-3">
                        <ScanBarcode className="size-4 shrink-0 text-muted-foreground" />
                        <input
                            autoFocus
                            value={serial}
                            onChange={(event) => setSerial(event.target.value)}
                            placeholder="Seri numarasını okutun ya da yazın…"
                            aria-label="Seri numarası"
                            autoComplete="off"
                            spellCheck={false}
                            className="h-full flex-1 bg-transparent font-mono text-sm uppercase outline-none placeholder:font-sans placeholder:text-muted-foreground placeholder:normal-case"
                        />
                        <Button
                            type="submit"
                            size="sm"
                            disabled={serial.trim() === ''}
                        >
                            <ArrowRight />
                            Kayıt aç
                        </Button>
                    </div>
                    <div className="flex flex-col gap-3 px-4 py-4 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
                        <p>
                            {customer
                                ? `${customer.name} için kayıt açılır. Cihaz kayıtlıysa seçilir; değilse yeni cihaz formu açılır.`
                                : 'Cihaz kayıtlıysa müşterisiyle birlikte seçilir; değilse yeni cihaz formu açılır.'}
                        </p>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            className="shrink-0"
                            onClick={() => start('')}
                        >
                            Seri no olmadan devam et
                        </Button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    );
}

/** Üst çubuktaki "Kayıt aç" düğmesi. */
export function ScanIntake() {
    const canCreate = useCan('panel.service.create');
    const superAdmin = useIsSuperAdmin();
    const [open, setOpen] = useState(false);

    if (!canCreate && !superAdmin) {
        return null;
    }

    return (
        <>
            <Tooltip>
                <TooltipTrigger asChild>
                    {/* Telefonda yalnız ikon; geniş ekranda ikon + yazı. */}
                    <Button
                        variant="outline"
                        onClick={() => setOpen(true)}
                        className="size-10 p-0 sm:h-9 sm:w-auto sm:px-3"
                    >
                        <ScanBarcode />
                        <span className="sr-only sm:not-sr-only">Kayıt aç</span>
                    </Button>
                </TooltipTrigger>
                <TooltipContent>Seri no okut, kayıt aç</TooltipContent>
            </Tooltip>

            <ScanIntakeDialog open={open} onOpenChange={setOpen} />
        </>
    );
}
