import { Head, Link } from '@inertiajs/react';
import {
    CheckCircle2,
    Circle,
    ClipboardCheck,
    Sparkles,
    X,
} from 'lucide-react';
import { useState } from 'react';
import { Page } from '@/components/panel/page';
import { ScanIntakeDialog } from '@/components/panel/scan-intake';
import { StatusPill } from '@/components/panel/status-pill';
import { Button } from '@/components/ui/button';
import { Slot } from '@/lib/extensions';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes/panel';
import { show } from '@/routes/panel/service';

type Stat = {
    key: string;
    title: string;
    value: string;
    href: string | null;
    hint: string | null;
};

type Row = {
    id: string;
    number: string;
    status: { name: string | null; color: string | null };
    customer: string;
    phone: string | null;
    equipment: string | null;
    received_at: string | null;
    balance: string | null;
};

type OnboardingStep = {
    key: string;
    title: string;
    description: string;
    href: string;
    done: boolean;
};

type Props = {
    stats: Stat[];
    ready: Row[];
    waiting: Row[];
    recent: Row[];
    onboarding: OnboardingStep[];
};

const DISMISS_KEY = 'turaservis.onboarding.dismissed';

function StatCard({ stat }: { stat: Stat }) {
    const body = (
        <>
            <div className="text-[13px] leading-snug text-muted-foreground">
                {stat.title}
            </div>
            <div className="mt-1.5 text-2xl font-bold tracking-tight tabular-nums md:text-[1.75rem]">
                {stat.value}
            </div>
            {stat.hint && (
                <div className="mt-1 text-xs text-muted-foreground">
                    {stat.hint}
                </div>
            )}
        </>
    );

    return stat.href ? (
        <Link
            href={stat.href}
            className="rounded-xl border bg-card p-4 transition-colors hover:border-primary/40 md:p-5"
        >
            {body}
        </Link>
    ) : (
        <div className="rounded-xl border bg-card p-4 md:p-5">{body}</div>
    );
}

function RecordList({
    title,
    rows,
    empty,
    meta,
}: {
    title: string;
    rows: Row[];
    empty: string;
    meta: (row: Row) => string;
}) {
    return (
        <section className="flex flex-col rounded-xl border bg-card">
            <h2 className="flex items-center gap-2 rounded-t-[calc(var(--radius)-1px)] border-b bg-head px-4 py-3.5 text-[0.9375rem] font-semibold text-head-foreground">
                {title}
                <span className="rounded-full bg-muted px-2 text-xs font-medium text-muted-foreground tabular-nums">
                    {rows.length}
                </span>
            </h2>
            {rows.length === 0 ? (
                <p className="p-4 text-sm text-muted-foreground">{empty}</p>
            ) : (
                <ul className="divide-y">
                    {rows.map((row) => (
                        <li key={row.id}>
                            <Link
                                href={show(row.id)}
                                className="flex items-start justify-between gap-3 px-4 py-3 transition-colors hover:bg-accent/50 active:bg-accent"
                            >
                                <div className="min-w-0">
                                    <div className="flex items-center gap-2">
                                        <span className="text-sm font-semibold tabular-nums">
                                            {row.number}
                                        </span>
                                        {row.status.name && (
                                            <StatusPill
                                                name={row.status.name}
                                                color={
                                                    row.status.color ?? 'slate'
                                                }
                                            />
                                        )}
                                    </div>
                                    <div className="truncate text-sm">
                                        {row.customer}
                                        {row.phone && (
                                            <span className="text-muted-foreground tabular-nums">
                                                {' '}
                                                · {row.phone}
                                            </span>
                                        )}
                                    </div>
                                    <div className="truncate text-xs text-muted-foreground">
                                        {row.equipment}
                                    </div>
                                </div>
                                <div className="shrink-0 text-right text-xs text-muted-foreground">
                                    <div>{meta(row)}</div>
                                    {row.balance && (
                                        <div className="mt-0.5 font-medium text-foreground tabular-nums">
                                            {row.balance}
                                        </div>
                                    )}
                                </div>
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}

function Onboarding({ steps }: { steps: OnboardingStep[] }) {
    const [dismissed, setDismissed] = useState(
        () =>
            typeof window !== 'undefined' &&
            window.localStorage.getItem(DISMISS_KEY) === '1',
    );
    const doneCount = steps.filter((step) => step.done).length;

    if (dismissed || steps.length === 0 || doneCount === steps.length) {
        return null;
    }

    return (
        <section className="rounded-xl border bg-card">
            <div className="flex items-center justify-between gap-3 rounded-t-[calc(var(--radius)-1px)] border-b bg-head px-4 py-2 text-head-foreground">
                <div className="flex items-center gap-2">
                    <Sparkles className="size-4 text-primary" />
                    <h2 className="text-[0.9375rem] font-semibold">
                        Başlarken
                    </h2>
                    <span className="text-sm text-muted-foreground tabular-nums">
                        {doneCount} / {steps.length}
                    </span>
                </div>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    onClick={() => {
                        window.localStorage.setItem(DISMISS_KEY, '1');
                        setDismissed(true);
                    }}
                >
                    <X />
                    Gizle
                </Button>
            </div>
            <ol className="grid divide-y sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-3 sm:[&>li]:border-r sm:[&>li]:border-b">
                {steps.map((step) => (
                    <li key={step.key} className="bg-card">
                        <Link
                            href={step.href}
                            className={cn(
                                'flex h-full items-start gap-3 p-4 hover:bg-muted/50',
                                step.done && 'opacity-60',
                            )}
                        >
                            {step.done ? (
                                <CheckCircle2 className="mt-0.5 size-5 shrink-0 text-emerald-600" />
                            ) : (
                                <Circle className="mt-0.5 size-5 shrink-0 text-muted-foreground" />
                            )}
                            <span>
                                <span
                                    className={cn(
                                        'block text-sm font-medium',
                                        step.done && 'line-through',
                                    )}
                                >
                                    {step.title}
                                </span>
                                <span className="mt-0.5 block text-xs text-muted-foreground">
                                    {step.description}
                                </span>
                            </span>
                        </Link>
                    </li>
                ))}
            </ol>
        </section>
    );
}

export default function Dashboard({
    stats,
    ready,
    waiting,
    recent,
    onboarding,
}: Props) {
    // "Servis kayıt": önce seri no kutusu (spotlight) açılır.
    const [intakeOpen, setIntakeOpen] = useState(false);

    return (
        <>
            <Head title="Başlangıç" />
            <ScanIntakeDialog open={intakeOpen} onOpenChange={setIntakeOpen} />

            <Page
                title="Başlangıç"
                // Telefonda alt çubuktaki ana düğme aynı işi yapar.
                mobileActions={false}
                actions={
                    <Button onClick={() => setIntakeOpen(true)}>
                        <ClipboardCheck />
                        Servis kayıt
                    </Button>
                }
            >
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5 [&>*:last-child:nth-child(odd)]:col-span-2 sm:[&>*:last-child:nth-child(odd)]:col-span-1">
                    {stats.map((stat) => (
                        <StatCard key={stat.key} stat={stat} />
                    ))}
                </div>

                <Onboarding steps={onboarding} />

                <Slot name="panel.dashboard.widgets" />

                <div className="grid gap-4 lg:grid-cols-3">
                    <RecordList
                        title="Teslim bekleyenler"
                        rows={ready}
                        empty="Hazır bekleyen cihaz yok."
                        meta={(row) => `Kayıt ${formatDate(row.received_at)}`}
                    />
                    <RecordList
                        title="İşleme alınmayı bekleyenler"
                        rows={waiting}
                        empty="Bekleyen kayıt yok."
                        meta={(row) => `Kayıt ${formatDate(row.received_at)}`}
                    />
                    <RecordList
                        title="Son kayıtlar"
                        rows={recent}
                        empty="Henüz servis kaydı yok."
                        meta={(row) => formatDate(row.received_at)}
                    />
                </div>
            </Page>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Başlangıç', href: dashboard() }],
};
