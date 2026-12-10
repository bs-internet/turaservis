import type { InertiaLinkProps } from '@inertiajs/react';
import { Link } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import { RotateCcw, Save, Search, X } from 'lucide-react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import {
    Empty,
    EmptyContent,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';

/**
 * Sayfa başlık bandı: üst çubuğun altında, açık mavi zeminde sayfa adı,
 * açıklama ve sağda eylemler; `children` bandın altına (ör. sekmeler) gelir.
 * Page, servis kaydı başlığı ve iç menülü düzenler aynı bandı kullanır.
 */
export function PageHeader({
    title,
    badge,
    description,
    actions,
    mobileActions = true,
    children,
}: {
    title: ReactNode;
    /** Başlığın yanında (ör. durum rozeti). */
    badge?: ReactNode;
    description?: ReactNode;
    actions?: ReactNode;
    /** false: eylemler telefonda gizli (ör. alt çubuktaki ana düğme aynı işi yapıyorsa). */
    mobileActions?: boolean;
    children?: ReactNode;
}) {
    return (
        <header
            className={cn(
                'border-b bg-head px-4 pt-5 md:px-8 md:pt-7',
                children ? 'pb-0' : 'pb-5 md:pb-7',
            )}
        >
            <div className="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div className="min-w-0 md:flex-1">
                    <div className="flex flex-wrap items-center gap-x-3 gap-y-2">
                        <h1 className="text-2xl font-bold tracking-tight md:text-[1.75rem] md:leading-tight">
                            {title}
                        </h1>
                        {badge}
                    </div>
                    {description && (
                        <div className="mt-1.5 text-sm text-muted-foreground md:truncate">
                            {description}
                        </div>
                    )}
                </div>
                {actions && (
                    <div
                        className={cn(
                            'flex flex-wrap items-center gap-2 *:max-md:flex-1',
                            !mobileActions && 'max-md:hidden',
                        )}
                    >
                        {actions}
                    </div>
                )}
            </div>
            {children && <div className="mt-4 md:mt-5">{children}</div>}
        </header>
    );
}

/**
 * Panel sayfasının iskeleti: başlık bandı (ad, açıklama, eylemler) ve altında
 * içerik. Alt düzeni olmayan (yalnız PanelLayout'lu) sayfalar kullanır; `inset`
 * verilirse iç menülü bir düzenin içindedir: bant yok, başlık küçük.
 */
export function Page({
    title,
    description,
    actions,
    children,
    className,
    inset = false,
    mobileActions = true,
    tabs,
}: {
    title: ReactNode;
    description?: ReactNode;
    actions?: ReactNode;
    /** Bandın altındaki sekmeler (ör. durum sekmeleri). */
    tabs?: ReactNode;
    children: ReactNode;
    className?: string;
    inset?: boolean;
    /** false: eylemler telefonda gizli (ör. alt çubuktaki ana düğme aynı işi yapıyorsa). */
    mobileActions?: boolean;
}) {
    if (inset) {
        return (
            <div
                className={cn('flex flex-1 flex-col gap-5 md:gap-6', className)}
            >
                <div className="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                    <div className="min-w-0 md:flex-1">
                        <h2 className="text-lg font-semibold tracking-tight">
                            {title}
                        </h2>
                        {description && (
                            <div className="mt-1 text-sm text-muted-foreground md:truncate">
                                {description}
                            </div>
                        )}
                    </div>
                    {actions && (
                        <div className="flex flex-wrap items-center gap-2 *:max-md:flex-1">
                            {actions}
                        </div>
                    )}
                </div>
                {children}
            </div>
        );
    }

    return (
        <div className="flex flex-1 flex-col">
            <PageHeader
                title={title}
                description={description}
                actions={actions}
                mobileActions={mobileActions}
            >
                {tabs}
            </PageHeader>
            <div
                className={cn(
                    'flex flex-1 flex-col gap-5 px-4 pt-5 pb-6 md:gap-6 md:p-8',
                    className,
                )}
            >
                {children}
            </div>
        </div>
    );
}

/** Başlıklı içerik kartı. */
export function Section({
    title,
    description,
    actions,
    children,
    className,
    flush = false,
}: {
    title?: ReactNode;
    description?: ReactNode;
    actions?: ReactNode;
    children: ReactNode;
    className?: string;
    /** true: içerik kenara dayanır (tablo, liste); iç boşluk yok. */
    flush?: boolean;
}) {
    return (
        <section
            className={cn(
                'rounded-xl border bg-card text-card-foreground',
                className,
            )}
        >
            {(title || actions) && (
                <div
                    className={cn(
                        'flex justify-between gap-3 rounded-t-[calc(var(--radius)-1px)] border-b bg-head px-4 text-head-foreground md:px-5',
                        actions
                            ? 'items-center py-2 [&_[data-slot=button]]:h-8'
                            : 'items-start py-3.5',
                    )}
                >
                    <div className="min-w-0">
                        {title && (
                            <h2 className="text-[0.9375rem] font-semibold">
                                {title}
                            </h2>
                        )}
                        {description && (
                            <p className="mt-0.5 text-xs text-head-foreground/75">
                                {description}
                            </p>
                        )}
                    </div>
                    {actions && (
                        <div className="flex shrink-0 items-center gap-2">
                            {actions}
                        </div>
                    )}
                </div>
            )}
            <div
                className={
                    flush ? 'overflow-hidden rounded-b-[inherit]' : 'p-4 md:p-5'
                }
            >
                {children}
            </div>
        </section>
    );
}

/** Etiket / değer satırı (detay kartları). */
export function InfoRow({
    label,
    children,
}: {
    label: ReactNode;
    children: ReactNode;
}) {
    return (
        <div className="grid gap-0.5 py-2 text-sm sm:grid-cols-[9rem_1fr] sm:gap-3 sm:py-1.5">
            <dt className="text-xs text-muted-foreground sm:text-sm">
                {label}
            </dt>
            <dd className="min-w-0 break-words">{children || '-'}</dd>
        </div>
    );
}

/**
 * Formun altındaki düğme satırı (tüm panel formlarında aynı): sağda
 * "Vazgeç" (verilirse) ve "Kaydet". Telefonda düğmeler tam genişlik.
 */
export function FormActions({
    processing = false,
    disabled = false,
    submitLabel = 'Kaydet',
    cancel,
    children,
}: {
    processing?: boolean;
    /** Kaydet kapalı (ör. seçilecek görev yok). */
    disabled?: boolean;
    submitLabel?: string;
    /** Vazgeç bağlantısı (verilmezse düğme çıkmaz). */
    cancel?: NonNullable<InertiaLinkProps['href']>;
    /** Kaydet'in soluna ek düğmeler (ör. "Kaydet ve yazdır"). */
    children?: ReactNode;
}) {
    return (
        <div className="flex flex-wrap justify-end gap-2 *:max-sm:flex-1">
            {cancel !== undefined && (
                <Button asChild variant="outline">
                    <Link href={cancel}>
                        <X />
                        Vazgeç
                    </Link>
                </Button>
            )}
            {children}
            <Button type="submit" disabled={processing || disabled}>
                {processing ? <Spinner /> : <Save />}
                {submitLabel}
            </Button>
        </div>
    );
}

/** Tablo çerçevesi: kenarlıklı kart, tablo kenara dayanır. */
export function TableCard({
    children,
    className,
}: {
    children: ReactNode;
    className?: string;
}) {
    return (
        <div
            className={cn(
                'overflow-x-auto rounded-xl border bg-card [&_[data-slot=table-container]]:overflow-visible',
                className,
            )}
        >
            {children}
        </div>
    );
}

/** Boş liste: ikon, başlık, açıklama ve isteğe bağlı eylem (tüm listelerde aynı). */
export function EmptyState({
    icon: Icon,
    title,
    description,
    action,
}: {
    icon: LucideIcon;
    title: string;
    description?: ReactNode;
    action?: ReactNode;
}) {
    return (
        <Empty className="border">
            <EmptyHeader>
                <EmptyMedia variant="icon">
                    <Icon />
                </EmptyMedia>
                <EmptyTitle>{title}</EmptyTitle>
                {description && (
                    <EmptyDescription>{description}</EmptyDescription>
                )}
            </EmptyHeader>
            {action && <EmptyContent>{action}</EmptyContent>}
        </Empty>
    );
}

/**
 * Liste süzgeç satırı (tüm listelerde aynı): arama kutusu, isteğe bağlı
 * seçim kutuları (`children`), "Ara" ve süzgeç varsa "Temizle".
 */
export function ListFilters({
    search,
    onSearchChange,
    placeholder = 'Ara',
    onSubmit,
    filtered,
    resetHref,
    children,
}: {
    search: string;
    onSearchChange: (value: string) => void;
    placeholder?: string;
    onSubmit: () => void;
    /** Süzgeç uygulanmış: "Temizle" görünür. */
    filtered: boolean;
    resetHref: NonNullable<InertiaLinkProps['href']>;
    /** Arama kutusunun yanındaki seçim kutuları. */
    children?: ReactNode;
}) {
    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();
                onSubmit();
            }}
            className="flex flex-col gap-2 lg:flex-row lg:flex-wrap lg:items-center"
        >
            <div className="relative min-w-0 flex-1 lg:max-w-md lg:min-w-64">
                <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                <Input
                    value={search}
                    onChange={(event) => onSearchChange(event.target.value)}
                    placeholder={placeholder}
                    aria-label={placeholder}
                    className="pl-9"
                />
            </div>
            {/* Seçim kutuları geniş ekranda yan yana, eşit genişlikte; sığmazsa alt satıra geçer. */}
            {children && (
                <div className="grid grid-cols-2 gap-2 *:only:col-span-2 lg:flex lg:flex-wrap lg:*:w-48">
                    {children}
                </div>
            )}
            <div className="flex gap-2">
                <Button type="submit" variant="secondary">
                    <Search />
                    Ara
                </Button>
                {filtered && (
                    <Button asChild variant="ghost">
                        <Link href={resetHref}>
                            <RotateCcw />
                            Temizle
                        </Link>
                    </Button>
                )}
            </div>
        </form>
    );
}
