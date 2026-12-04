import { cn } from '@/lib/utils';

/**
 * Servis durumunun rozeti. Renk adı `service_statuses.color` alanından gelir
 * (Tanımlar → Servis Durumları); liste UpdateServiceStatusRequest::COLORS ile aynıdır.
 */
const tones: Record<string, string> = {
    slate: 'bg-slate-100 text-slate-700 ring-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:ring-slate-700',
    sky: 'bg-sky-50 text-sky-700 ring-sky-200 dark:bg-sky-950 dark:text-sky-300 dark:ring-sky-900',
    blue: 'bg-blue-50 text-blue-700 ring-blue-200 dark:bg-blue-950 dark:text-blue-300 dark:ring-blue-900',
    violet: 'bg-violet-50 text-violet-700 ring-violet-200 dark:bg-violet-950 dark:text-violet-300 dark:ring-violet-900',
    amber: 'bg-amber-50 text-amber-800 ring-amber-200 dark:bg-amber-950 dark:text-amber-300 dark:ring-amber-900',
    orange: 'bg-orange-50 text-orange-700 ring-orange-200 dark:bg-orange-950 dark:text-orange-300 dark:ring-orange-900',
    emerald:
        'bg-emerald-50 text-emerald-700 ring-emerald-200 dark:bg-emerald-950 dark:text-emerald-300 dark:ring-emerald-900',
    teal: 'bg-teal-50 text-teal-700 ring-teal-200 dark:bg-teal-950 dark:text-teal-300 dark:ring-teal-900',
    rose: 'bg-rose-50 text-rose-700 ring-rose-200 dark:bg-rose-950 dark:text-rose-300 dark:ring-rose-900',
};

const dots: Record<string, string> = {
    slate: 'bg-slate-400',
    sky: 'bg-sky-500',
    blue: 'bg-blue-500',
    violet: 'bg-violet-500',
    amber: 'bg-amber-500',
    orange: 'bg-orange-500',
    emerald: 'bg-emerald-500',
    teal: 'bg-teal-500',
    rose: 'bg-rose-500',
};

export const STATUS_COLOR_LABELS: Record<string, string> = {
    slate: 'Gri',
    sky: 'Açık mavi',
    blue: 'Mavi',
    violet: 'Mor',
    amber: 'Sarı',
    orange: 'Turuncu',
    emerald: 'Yeşil',
    teal: 'Camgöbeği',
    rose: 'Kırmızı',
};

export function StatusDot({
    color,
    className,
}: {
    color: string;
    className?: string;
}) {
    return (
        <span
            aria-hidden
            className={cn(
                'inline-block size-2 shrink-0 rounded-full',
                dots[color] ?? dots.slate,
                className,
            )}
        />
    );
}

export function StatusPill({
    name,
    color,
    className,
}: {
    name: string;
    color: string;
    className?: string;
}) {
    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap ring-1 ring-inset',
                tones[color] ?? tones.slate,
                className,
            )}
        >
            <StatusDot color={color} />
            {name}
        </span>
    );
}
