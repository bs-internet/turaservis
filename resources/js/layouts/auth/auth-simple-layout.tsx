import { Link } from '@inertiajs/react';
import { PoweredBy } from '@/components/powered-by';
import { useBranding } from '@/hooks/use-branding';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

/**
 * Giriş ekranları. Telefonda beyaz zeminde logo ve form; geniş ekranda solda
 * logo mavisi marka sütunu (beyaz logo ve kısa tanım), sağda form.
 */
export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const branding = useBranding();

    return (
        <div className="grid min-h-svh bg-background lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
            <aside className="hidden flex-col justify-between bg-sidebar p-12 text-white lg:flex">
                <Link href={home()} className="w-fit">
                    <img
                        src={branding.logo_dark}
                        alt={branding.name}
                        className="h-10 w-auto object-contain"
                    />
                </Link>

                <div className="max-w-md">
                    <p className="text-[2rem] leading-tight font-semibold tracking-tight">
                        Servis kaydından teslimata, servisin bütün işi tek
                        yerde.
                    </p>
                    {branding.slogan && (
                        <p className="mt-4 text-white/75">{branding.slogan}</p>
                    )}
                </div>

                <PoweredBy className="text-white/70 [&_a:hover]:text-white" />
            </aside>

            <main className="flex flex-col px-6 py-10 sm:items-center sm:justify-center lg:px-12">
                <div className="flex w-full max-w-sm flex-col gap-8">
                    <Link href={home()} className="w-fit lg:hidden">
                        <img
                            src={branding.logo}
                            alt={branding.name}
                            className="h-9 w-auto object-contain dark:hidden"
                        />
                        <img
                            src={branding.logo_dark}
                            alt={branding.name}
                            className="hidden h-9 w-auto object-contain dark:block"
                        />
                    </Link>

                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            {title}
                        </h1>
                        {description && (
                            <p className="mt-1.5 text-sm text-muted-foreground">
                                {description}
                            </p>
                        )}
                    </div>

                    {children}

                    <PoweredBy className="lg:hidden" />
                </div>
            </main>
        </div>
    );
}
