import { Head, router } from '@inertiajs/react';
import { Eraser, X } from 'lucide-react';
import { useState } from 'react';
import { Page, Section } from '@/components/panel/page';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { cache } from '@/routes/panel/tools';
import { clear } from '@/routes/panel/tools/cache';

const cacheTypes = [
    {
        id: 'application',
        title: 'Uygulama önbelleği',
        description:
            'Uygulamanın sakladığı geçici veriler (ayarlar, menü vb.).',
    },
    {
        id: 'config',
        title: 'Yapılandırma',
        description: 'Yapılandırma dosyalarının derlenmiş hali.',
    },
    {
        id: 'route',
        title: 'Rotalar',
        description: 'Derlenmiş adres (rota) tanımları.',
    },
    {
        id: 'view',
        title: 'Görünümler',
        description: 'Derlenmiş e-posta / belge şablonları.',
    },
    {
        id: 'event',
        title: 'Olaylar',
        description: 'Olay ve dinleyici listesi.',
    },
    {
        id: 'compiled',
        title: 'Derlenmiş sınıflar',
        description: 'Derlenmiş sınıf dosyaları.',
    },
];

/** Sistem Araçları → Önbellek: önbellekleri tek tek ya da hepsini birden temizler. */
export default function Cache() {
    const [selected, setSelected] = useState<string | null>(null);

    const title =
        selected === 'all'
            ? 'Bütün önbellekler'
            : cacheTypes.find((type) => type.id === selected)?.title;

    const confirm = () => {
        if (selected) {
            router.post(clear({ type: selected }).url);
        }

        setSelected(null);
    };

    return (
        <>
            <Head title="Önbellek" />

            <Page
                inset
                title="Önbellek"
                description="Bir değişiklik ekrana yansımıyorsa ilgili önbelleği temizleyin. Veriler silinmez; önbellek ilk kullanımda yeniden oluşur."
                actions={
                    <Button
                        variant="outline"
                        onClick={() => setSelected('all')}
                    >
                        <Eraser />
                        Hepsini temizle
                    </Button>
                }
            >
                <Section title="Önbellekler" flush className="max-w-3xl">
                    <ul className="divide-y">
                        {cacheTypes.map((type) => (
                            <li
                                key={type.id}
                                className="flex items-center justify-between gap-4 px-4 py-3 md:px-5"
                            >
                                <div className="min-w-0">
                                    <div className="text-sm font-medium">
                                        {type.title}
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {type.description}
                                    </div>
                                </div>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() => setSelected(type.id)}
                                >
                                    <Eraser />
                                    Temizle
                                </Button>
                            </li>
                        ))}
                    </ul>
                </Section>
            </Page>

            <AlertDialog
                open={selected !== null}
                onOpenChange={(open) => !open && setSelected(null)}
            >
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>
                            Önbellek temizlensin mi?
                        </AlertDialogTitle>
                        <AlertDialogDescription>
                            <strong>{title}</strong> temizlenecek. Veriler
                            silinmez; ilk açılışta sayfalar bir kez yavaş
                            yüklenebilir.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>
                            <X />
                            Vazgeç
                        </AlertDialogCancel>
                        <AlertDialogAction onClick={confirm}>
                            <Eraser />
                            Temizle
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </>
    );
}

Cache.layout = {
    breadcrumbs: [{ title: 'Önbellek', href: cache() }],
};
