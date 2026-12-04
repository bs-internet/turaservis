import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, TriangleAlert } from 'lucide-react';

import { PoweredBy } from '@/components/powered-by';
import { Button } from '@/components/ui/button';

type Props = {
    title: string;
    message: string;
    home: { url: string; label: string };
    business: { name: string; logo: string };
};

/**
 * Dönülecek sayfa olmadığında gösterilen sade bilgi sayfası (bkz.
 * App\Support\System\FriendlyErrors). Hata kodu değil, ne olduğu ve
 * nereye dönüleceği yazar. Paylaşılan prop'lara dayanmaz: rota bulunamadığında
 * ara katmanlar çalışmamış olabilir.
 */
export default function ErrorPage({ title, message, home, business }: Props) {
    return (
        <>
            <Head title={title} />

            <div className="flex min-h-svh flex-col items-center justify-center bg-muted/40 px-4 py-10">
                <div className="flex w-full max-w-md flex-col items-center gap-6 text-center">
                    <img
                        src={business.logo}
                        alt={business.name}
                        className="max-h-10 max-w-48 object-contain"
                    />

                    <div className="flex w-full flex-col items-center gap-4 rounded-xl border bg-background p-8 shadow-xs">
                        <span className="flex size-12 items-center justify-center rounded-full bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-400">
                            <TriangleAlert className="size-6" />
                        </span>
                        <div className="flex flex-col gap-2">
                            <h1 className="text-lg font-semibold">{title}</h1>
                            <p className="text-sm text-muted-foreground">
                                {message}
                            </p>
                        </div>
                        <Button asChild>
                            <Link href={home.url}>
                                <ArrowLeft />
                                {home.label}
                            </Link>
                        </Button>
                    </div>

                    <PoweredBy className="text-center" />
                </div>
            </div>
        </>
    );
}
