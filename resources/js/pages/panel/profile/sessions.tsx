import { Head } from '@inertiajs/react';
import { LogIn, MonitorCheck, Power } from 'lucide-react';
import { destroy } from '@/actions/App/Http/Controllers/Panel/Profile/SessionsController';
import { ConfirmDelete } from '@/components/confirm-delete';
import { EmptyState, Page, Section } from '@/components/panel/page';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { sessions } from '@/routes/panel/profile';
import type { SessionItem } from '@/types';

type SessionsProps = {
    last_login_at?: string | null;
    sessions?: {
        data: SessionItem[];
    };
};

function formatDate(value: string | null | undefined): string {
    if (!value) {
        return '-';
    }

    return new Date(value).toLocaleString('tr-TR');
}

export default function Sessions({
    last_login_at,
    sessions: items,
}: SessionsProps) {
    const sessionItems = items?.data ?? [];

    return (
        <>
            <Head title="Oturumlar" />

            <Page
                inset
                title="Oturumlar"
                description={`Hesabınızın açık olduğu cihazlar. Son giriş: ${formatDate(last_login_at)}`}
                className="max-w-3xl"
            >
                {sessionItems.length === 0 ? (
                    <EmptyState
                        icon={MonitorCheck}
                        title="Açık oturum yok"
                        description="Bir cihazdan giriş yaptığınızda burada görünür."
                    />
                ) : (
                    <Section
                        title="Açık oturumlar"
                        description={`${sessionItems.length} cihaz`}
                        flush
                    >
                        <ul className="divide-y">
                            {sessionItems.map((session) => (
                                <li
                                    key={session.id}
                                    className="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center md:px-5"
                                >
                                    <div className="min-w-0 flex-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <MonitorCheck
                                                className={cn(
                                                    'size-4',
                                                    session.is_current
                                                        ? 'text-primary'
                                                        : 'text-muted-foreground',
                                                )}
                                            />
                                            <span className="text-sm font-medium">
                                                {session.device} ·{' '}
                                                {session.browser}
                                            </span>
                                            {session.is_current && (
                                                <Badge variant="secondary">
                                                    Bu cihaz
                                                </Badge>
                                            )}
                                            {session.session_count > 1 && (
                                                <Badge variant="outline">
                                                    {session.session_count}{' '}
                                                    oturum
                                                </Badge>
                                            )}
                                        </div>
                                        <div className="mt-1 flex flex-wrap gap-x-4 gap-y-0.5 text-xs text-muted-foreground">
                                            <span>{session.platform}</span>
                                            <span>
                                                IP: {session.ip_address ?? '-'}
                                            </span>
                                            <span className="flex items-center gap-1">
                                                <LogIn className="size-3.5" />
                                                {formatDate(session.login_at)}
                                            </span>
                                            <span>
                                                Son hareket:{' '}
                                                {formatDate(
                                                    session.last_activity_at,
                                                )}
                                            </span>
                                        </div>
                                    </div>
                                    {!session.is_current && (
                                        <ConfirmDelete
                                            action={destroy(session.id)}
                                            title="Oturum kapatılsın mı?"
                                            description="Bu cihazdaki oturum sonlandırılacak."
                                            confirmLabel="Oturumu kapat"
                                            confirmIcon={Power}
                                        >
                                            <Button size="sm" variant="outline">
                                                <Power />
                                                Oturumu kapat
                                            </Button>
                                        </ConfirmDelete>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </Section>
                )}
            </Page>
        </>
    );
}

Sessions.layout = {
    breadcrumbs: [{ title: 'Oturumlar', href: sessions() }],
};
