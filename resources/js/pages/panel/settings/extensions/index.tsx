import { Deferred, Head, router } from '@inertiajs/react';
import {
    Blocks,
    CircleCheck,
    ExternalLink,
    Power,
    TriangleAlert,
    X,
} from 'lucide-react';
import { useState } from 'react';

import { Page, Section } from '@/components/panel/page';
import {
    AlertDialog,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { Switch } from '@/components/ui/switch';
import { formatDate } from '@/lib/format';
import { index, update } from '@/routes/panel/settings/extensions';
import type { CatalogModule, InstalledModule } from '@/types';

type Props = {
    modules: InstalledModule[];
    /** Ertelenmiş prop: sayfa açıldıktan sonra uzaktan çekilir. */
    catalog?: CatalogModule[];
};

function ModuleRow({
    module,
    onRequestDisable,
}: {
    module: InstalledModule;
    onRequestDisable: (module: InstalledModule) => void;
}) {
    const [processing, setProcessing] = useState(false);

    const enable = () => {
        setProcessing(true);
        router.patch(
            update(module.key).url,
            { enabled: true },
            { preserveScroll: true, onFinish: () => setProcessing(false) },
        );
    };

    return (
        <li className="flex items-start gap-4 px-4 py-4 md:px-5">
            <div className="flex size-10 shrink-0 items-center justify-center rounded-lg border bg-muted/40">
                <Blocks className="size-5 text-muted-foreground" />
            </div>

            <div className="min-w-0 flex-1">
                <div className="flex flex-wrap items-center gap-2">
                    <h2 className="text-sm font-medium">{module.name}</h2>
                    <Badge variant="outline" className="tabular-nums">
                        v{module.version}
                    </Badge>
                    {!module.enabled && (
                        <Badge variant="secondary">Kapalı</Badge>
                    )}
                    {module.setup === 'pending' && (
                        <Badge
                            variant="outline"
                            className="border-amber-500/50 text-amber-700 dark:text-amber-400"
                        >
                            <TriangleAlert />
                            Kurulum tamamlanmadı
                        </Badge>
                    )}
                    {module.setup === 'update' && (
                        <Badge
                            variant="outline"
                            className="border-amber-500/50 text-amber-700 dark:text-amber-400"
                        >
                            <TriangleAlert />
                            Güncelleme tamamlanmadı
                        </Badge>
                    )}
                </div>

                {module.description && (
                    <p className="mt-1 text-sm text-muted-foreground">
                        {module.description}
                    </p>
                )}

                {module.setup !== 'done' && (
                    <p className="mt-2 text-xs text-amber-700 dark:text-amber-400">
                        Eklentinin kurulum adımı (veritabanı tabloları,
                        yetkiler) çalıştırılmamış. Sunucuda şu komutu
                        çalıştırın:{' '}
                        <code>php artisan turaservis:install {module.key}</code>
                    </p>
                )}

                <div className="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
                    {module.installed_at && (
                        <span>Kuruldu: {formatDate(module.installed_at)}</span>
                    )}
                    {module.author && <span>Geliştiren: {module.author}</span>}
                    {module.requires.length > 0 && (
                        <span>
                            Gerekli eklentiler: {module.requires.join(', ')}
                        </span>
                    )}
                    {module.required_by.length > 0 && (
                        <span>
                            Kullanan eklentiler: {module.required_by.join(', ')}
                        </span>
                    )}
                </div>
            </div>

            <Switch
                checked={module.enabled}
                disabled={processing}
                aria-label={`${module.name} eklentisini aç / kapat`}
                onCheckedChange={(checked) =>
                    checked ? enable() : onRequestDisable(module)
                }
            />
        </li>
    );
}

function Catalog({ catalog }: { catalog: CatalogModule[] }) {
    if (catalog.length === 0) {
        return null;
    }

    return (
        <Section
            title="Tüm eklentiler"
            description="Kurabileceğiniz eklentiler; kurulu olanlar işaretli."
        >
            <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {catalog.map((item) => (
                    <li
                        key={item.key}
                        className="flex flex-col gap-3 rounded-lg border p-4"
                    >
                        <div className="flex items-center gap-2">
                            <Blocks className="size-4 text-muted-foreground" />
                            <h3 className="text-sm font-medium">{item.name}</h3>
                            {item.installed && (
                                <Badge className="ml-auto">
                                    <CircleCheck />
                                    Kurulu
                                </Badge>
                            )}
                        </div>
                        {item.description && (
                            <p className="flex-1 text-sm text-muted-foreground">
                                {item.description}
                            </p>
                        )}
                        {item.url && (
                            <Button
                                asChild
                                variant="outline"
                                size="sm"
                                className="self-start"
                            >
                                <a
                                    href={item.url}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    <ExternalLink />
                                    İncele
                                </a>
                            </Button>
                        )}
                    </li>
                ))}
            </ul>
        </Section>
    );
}

export default function Modules({ modules, catalog }: Props) {
    const [disabling, setDisabling] = useState<InstalledModule | null>(null);
    const [processing, setProcessing] = useState(false);

    const confirmDisable = () => {
        if (!disabling) {
            return;
        }

        setProcessing(true);
        router.patch(
            update(disabling.key).url,
            { enabled: false },
            {
                preserveScroll: true,
                onFinish: () => {
                    setProcessing(false);
                    setDisabling(null);
                },
            },
        );
    };

    return (
        <>
            <Head title="Eklentiler" />

            <Page
                inset
                title="Eklentiler"
                description="Kurulu eklentileri açıp kapatın. Kapatılan eklentinin menüsü, sayfaları ve özellikleri devre dışı kalır; verileri silinmez."
                className="max-w-5xl"
            >
                <Section title="Kurulu eklentiler" flush>
                    {modules.length > 0 ? (
                        <ul className="divide-y">
                            {modules.map((module) => (
                                <ModuleRow
                                    key={module.key}
                                    module={module}
                                    onRequestDisable={setDisabling}
                                />
                            ))}
                        </ul>
                    ) : (
                        <p className="px-4 py-6 text-center text-sm text-muted-foreground md:px-5">
                            Kurulu eklenti yok; çekirdek özelliklerle çalışıyor.
                        </p>
                    )}
                </Section>

                <Deferred
                    data="catalog"
                    fallback={
                        <p className="flex items-center gap-2 text-sm text-muted-foreground">
                            <Spinner />
                            Eklenti listesi yükleniyor…
                        </p>
                    }
                >
                    <Catalog catalog={catalog ?? []} />
                </Deferred>
            </Page>

            <AlertDialog
                open={disabling !== null}
                onOpenChange={(open) =>
                    !open && !processing && setDisabling(null)
                }
            >
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>
                            {disabling?.name} eklentisi kapatılsın mı?
                        </AlertDialogTitle>
                        <AlertDialogDescription>
                            Eklentinin menüsü, sayfaları ve özellikleri devre
                            dışı kalır. Verileri silinmez; yeniden açtığınızda
                            kaldığı yerden devam eder.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel disabled={processing}>
                            <X />
                            Vazgeç
                        </AlertDialogCancel>
                        <Button
                            variant="destructive"
                            disabled={processing}
                            onClick={confirmDisable}
                        >
                            {processing ? <Spinner /> : <Power />}
                            Kapat
                        </Button>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </>
    );
}

Modules.layout = {
    breadcrumbs: [{ title: 'Eklentiler', href: index() }],
};
