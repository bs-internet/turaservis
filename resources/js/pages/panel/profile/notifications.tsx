import { Form, Head } from '@inertiajs/react';
import { Bell, CheckCircle2 } from 'lucide-react';
import { markAsRead } from '@/actions/App/Http/Controllers/Panel/Profile/NotificationsController';
import { DataPagination } from '@/components/data-pagination';
import { EmptyState, Page, Section } from '@/components/panel/page';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import { notifications } from '@/routes/panel/profile';
import type { NotificationItem, Paginated } from '@/types';

type NotificationsProps = {
    notifications?: Paginated<NotificationItem>;
};

function getNotificationText(
    notification: NotificationItem,
    key: 'title' | 'message',
): string {
    const value = notification.data[key];

    return typeof value === 'string' ? value : '-';
}

export default function Notifications({
    notifications: items,
}: NotificationsProps) {
    const notificationItems = items?.data ?? [];

    return (
        <>
            <Head title="Bildirimler" />

            <Page
                inset
                title="Bildirimler"
                description="Hesabınıza gelen bildirimler."
                className="max-w-3xl"
            >
                {notificationItems.length === 0 ? (
                    <EmptyState
                        icon={Bell}
                        title="Henüz bildirim yok"
                        description="Yeni bildirimler oluştuğunda burada görünür."
                    />
                ) : (
                    <Section title="Bildirimler" flush>
                        <ul className="divide-y">
                            {notificationItems.map((notification) => (
                                <li
                                    key={notification.id}
                                    className={cn(
                                        'flex items-start gap-3 px-4 py-3 md:px-5',
                                        !notification.read_at && 'bg-accent/40',
                                    )}
                                >
                                    {notification.read_at ? (
                                        <CheckCircle2 className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                                    ) : (
                                        <Bell className="mt-0.5 size-4 shrink-0 text-primary" />
                                    )}
                                    <div className="min-w-0 flex-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="text-sm font-medium">
                                                {getNotificationText(
                                                    notification,
                                                    'title',
                                                )}
                                            </span>
                                            {!notification.read_at && (
                                                <Badge variant="secondary">
                                                    Yeni
                                                </Badge>
                                            )}
                                        </div>
                                        <p className="text-sm text-muted-foreground">
                                            {getNotificationText(
                                                notification,
                                                'message',
                                            )}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {formatDateTime(
                                                notification.created_at,
                                            )}
                                        </p>
                                    </div>
                                    {!notification.read_at && (
                                        <Form
                                            {...markAsRead.form(
                                                notification.id,
                                            )}
                                            options={{ preserveScroll: true }}
                                        >
                                            {({ processing }) => (
                                                <Button
                                                    type="submit"
                                                    size="icon-sm"
                                                    variant="ghost"
                                                    disabled={processing}
                                                    aria-label="Okundu olarak işaretle"
                                                    title="Okundu olarak işaretle"
                                                >
                                                    <CheckCircle2 />
                                                </Button>
                                            )}
                                        </Form>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </Section>
                )}

                {items && (
                    <DataPagination
                        paginator={items}
                        label="bildirim"
                        showRange={false}
                    />
                )}
            </Page>
        </>
    );
}

Notifications.layout = {
    breadcrumbs: [{ title: 'Bildirimler', href: notifications() }],
};
