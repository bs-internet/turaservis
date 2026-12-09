import { router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { FormField, SelectInput } from '@/components/panel/form';
import { Section } from '@/components/panel/page';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { Option } from '@/types';

/** Raporun dönemi (App\Support\Reports\ReportPeriod::toArray). */
export type ReportPeriod = {
    period: string;
    from: string;
    to: string;
    label: string;
    presets: Option[];
};

/**
 * Dönem seçimi: hazır dönem seçilince sayfa hemen yenilenir; "Tarih aralığı"
 * seçilince başlangıç / bitiş günü girilir ve "Uygula" ile gelir. `extra`
 * sayfanın diğer süzgeçleridir (ör. ödeme yöntemi), korunur.
 */
export function PeriodFilter({
    url,
    period,
    extra = {},
    children,
}: {
    url: string;
    period: ReportPeriod;
    extra?: Record<string, string | undefined>;
    children?: ReactNode;
}) {
    const [preset, setPreset] = useState(period.period);
    const [from, setFrom] = useState(period.from);
    const [to, setTo] = useState(period.to);

    const go = (next: string, range?: { from: string; to: string }) =>
        router.get(
            url,
            {
                ...extra,
                period: next,
                ...(next === 'custom' ? range : {}),
            },
            { preserveState: true, preserveScroll: true },
        );

    return (
        <div className="flex flex-col gap-3 lg:flex-row lg:items-end">
            <FormField label="Dönem" className="lg:w-56">
                <SelectInput
                    value={preset}
                    onChange={(value) => {
                        setPreset(value);

                        if (value !== 'custom') {
                            go(value);
                        }
                    }}
                    options={period.presets}
                    aria-label="Dönem"
                />
            </FormField>
            {preset === 'custom' && (
                <form
                    className="flex flex-wrap items-end gap-3"
                    onSubmit={(event) => {
                        event.preventDefault();
                        go('custom', { from, to });
                    }}
                >
                    <FormField label="Başlangıç" htmlFor="report_from">
                        <Input
                            id="report_from"
                            type="date"
                            value={from}
                            onChange={(event) => setFrom(event.target.value)}
                        />
                    </FormField>
                    <FormField label="Bitiş" htmlFor="report_to">
                        <Input
                            id="report_to"
                            type="date"
                            value={to}
                            onChange={(event) => setTo(event.target.value)}
                        />
                    </FormField>
                    <Button type="submit" variant="secondary">
                        <Search />
                        Uygula
                    </Button>
                </form>
            )}
            {children}
            <p className="text-sm text-muted-foreground lg:ml-auto lg:pb-2">
                {period.label}
            </p>
        </div>
    );
}

/** Rapor kutucuğu (panodaki kutucuklarla aynı görünüm). */
export function StatTile({
    title,
    value,
    hint,
}: {
    title: string;
    value: ReactNode;
    hint?: string | null;
}) {
    return (
        <div className="rounded-xl border bg-card p-4 md:p-5">
            <div className="text-[13px] leading-snug text-muted-foreground">
                {title}
            </div>
            <div className="mt-1.5 text-2xl font-bold tracking-tight tabular-nums md:text-[1.75rem]">
                {value}
            </div>
            {hint && (
                <div className="mt-1 text-xs text-muted-foreground">{hint}</div>
            )}
        </div>
    );
}

/**
 * Ad / adet listesi (sık arızalar, kategori, marka). Her satırda en büyük
 * değere göre ince bir oran çizgisi.
 */
export function CountList({
    title,
    description,
    rows,
    empty,
}: {
    title: string;
    description?: string;
    rows: { label: string; count: number }[];
    empty: string;
}) {
    const max = Math.max(1, ...rows.map((row) => row.count));

    return (
        <Section title={title} description={description}>
            {rows.length === 0 ? (
                <p className="text-sm text-muted-foreground">{empty}</p>
            ) : (
                <ul className="flex flex-col gap-3">
                    {rows.map((row) => (
                        <li key={row.label} className="text-sm">
                            <div className="flex items-baseline justify-between gap-3">
                                <span className="min-w-0 truncate">
                                    {row.label}
                                </span>
                                <span className="font-medium tabular-nums">
                                    {row.count}
                                </span>
                            </div>
                            <div className="mt-1 h-1.5 rounded-full bg-muted">
                                <div
                                    className="h-1.5 rounded-full bg-primary/70"
                                    style={{
                                        width: `${(row.count / max) * 100}%`,
                                    }}
                                />
                            </div>
                        </li>
                    ))}
                </ul>
            )}
        </Section>
    );
}
