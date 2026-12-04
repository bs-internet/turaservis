import type { PageProps as InertiaPageProps } from '@inertiajs/core';
import { Head, useForm, usePage } from '@inertiajs/react';
import { Activity as ActivityIcon, RotateCcw, Search } from 'lucide-react';
import { DataPagination } from '@/components/data-pagination';
import { ActivityChanges } from '@/components/panel/activity-changes';
import { FormField } from '@/components/panel/form';
import { EmptyState, Page, TableCard } from '@/components/panel/page';
import { SearchSelect } from '@/components/search-select';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatDateTime } from '@/lib/format';
import { activity } from '@/routes/panel/tools';
import type {
    Activity,
    ActivityCauserTypeOption,
    ActivityFilters,
    ActivitySubjectTypeOption,
} from '@/types/activity';
import type { Paginated } from '@/types/pagination';

type PageProps = InertiaPageProps & {
    activities: Paginated<Activity>;
    filters: ActivityFilters;
    causer_types: ActivityCauserTypeOption[];
    subject_types: ActivitySubjectTypeOption[];
};

const EVENT_LABELS: Record<string, string> = {
    created: 'Oluşturuldu',
    updated: 'Güncellendi',
    deleted: 'Silindi',
    restored: 'Geri Yüklendi',
    force_deleted: 'Kalıcı Silindi',
    activated: 'Aktifleştirildi',
    deactivated: 'Pasifleştirildi',
    cleared: 'Temizlendi',
    bulk_added: 'Toplu Eklendi',
    permissions_synced: 'Yetkiler Güncellendi',
    role_assigned: 'Görev Atandı',
    role_revoked: 'Görev Kaldırıldı',
    status_updated: 'Durum Güncellendi',
    preferences_updated: 'Tercihler Güncellendi',
    password_updated: 'Şifre Güncellendi',
    password_reset_requested: 'Şifre Sıfırlama İstendi',
    email_updated: 'E-posta Güncellendi',
    email_changed: 'E-posta Değiştirildi',
    email_change_requested: 'E-posta Değişikliği İstendi',
    email_verified: 'E-posta Doğrulandı',
    email_verification_requested: 'E-posta Doğrulaması İstendi',
    verified: 'Doğrulandı',
    session_revoked: 'Oturum Kapatıldı',
    api_token_created: 'API Anahtarı Oluşturuldu',
    api_token_revoked: 'API Anahtarı Silindi',
    new_device_login: 'Yeni Cihaz Girişi',
    media_directory_assigned: 'Medya Dizini Atandı',
};

const DESTRUCTIVE_EVENTS = new Set([
    'deleted',
    'force_deleted',
    'deactivated',
    'role_revoked',
    'session_revoked',
    'api_token_revoked',
]);

const POSITIVE_EVENTS = new Set([
    'created',
    'restored',
    'activated',
    'role_assigned',
    'email_verified',
    'verified',
    'bulk_added',
]);

function getEventVariant(
    event: string | null,
): 'default' | 'secondary' | 'destructive' | 'outline' {
    if (event === null) {
        return 'outline';
    }

    if (DESTRUCTIVE_EVENTS.has(event)) {
        return 'destructive';
    }

    if (POSITIVE_EVENTS.has(event)) {
        return 'default';
    }

    return 'secondary';
}

function getEventLabel(event: string | null): string {
    if (event === null) {
        return '-';
    }

    return (
        EVENT_LABELS[event] ??
        event
            .replace(/_/g, ' ')
            .replace(/^\w/, (char) => char.toLocaleUpperCase('tr-TR'))
    );
}

export default function ActivityIndex() {
    const { activities, filters, causer_types, subject_types } =
        usePage<PageProps>().props;

    const form = useForm<ActivityFilters>({
        user_id: filters.user_id,
        subject_type: filters.subject_type,
        causer_type: filters.causer_type,
        from: filters.from,
        to: filters.to,
    });

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        form.get(activity({ query: form.data }).url);
    };

    const handleReset = () => {
        // form.reset() başlangıç (uygulanmış filtre) değerlerine döndüğü için
        // seçimi temizlemez; alanları açıkça boşaltıp filtresiz sayfaya gidiyoruz.
        form.setData({
            user_id: '',
            subject_type: '',
            causer_type: '',
            from: '',
            to: '',
        });
        form.get(activity().url);
    };

    const filtered = Object.values(filters).some(
        (value) => value !== '' && value !== null && value !== undefined,
    );

    return (
        <>
            <Head title="Etkinlik Kayıtları" />

            <Page
                inset
                title="Etkinlik Kayıtları"
                description="Kim, ne zaman, neyi değiştirdi: paneldeki bütün işlemlerin kaydı."
            >
                <form
                    onSubmit={handleSubmit}
                    className="grid grid-cols-2 items-end gap-2 lg:grid-cols-[repeat(4,minmax(0,1fr))_auto]"
                >
                    <FormField label="Kullanıcı türü" htmlFor="causer_type">
                        <SearchSelect
                            id="causer_type"
                            value={form.data.causer_type}
                            onChange={(value) =>
                                form.setData('causer_type', value)
                            }
                            placeholder="Hepsi"
                            clearable
                            options={causer_types}
                        />
                    </FormField>
                    <FormField label="Kayıt türü" htmlFor="subject_type">
                        <SearchSelect
                            id="subject_type"
                            value={form.data.subject_type}
                            onChange={(value) =>
                                form.setData('subject_type', value)
                            }
                            placeholder="Hepsi"
                            clearable
                            options={subject_types}
                        />
                    </FormField>
                    <FormField label="Başlangıç" htmlFor="from">
                        <Input
                            id="from"
                            type="date"
                            value={form.data.from}
                            onChange={(e) =>
                                form.setData('from', e.target.value)
                            }
                        />
                    </FormField>
                    <FormField label="Bitiş" htmlFor="to">
                        <Input
                            id="to"
                            type="date"
                            value={form.data.to}
                            onChange={(e) => form.setData('to', e.target.value)}
                        />
                    </FormField>
                    <div className="col-span-2 flex gap-2 lg:col-span-1">
                        <Button
                            type="submit"
                            variant="secondary"
                            disabled={form.processing}
                        >
                            <Search />
                            Ara
                        </Button>
                        {filtered && (
                            <Button
                                type="button"
                                variant="ghost"
                                onClick={handleReset}
                            >
                                <RotateCcw />
                                Temizle
                            </Button>
                        )}
                    </div>
                </form>

                {activities.data.length === 0 ? (
                    <EmptyState
                        icon={ActivityIcon}
                        title="Kayıt bulunamadı"
                        description={
                            filtered
                                ? 'Süzgece uyan kayıt yok; süzgeci temizleyin.'
                                : 'Panelde işlem yapıldıkça kayıtlar burada görünür.'
                        }
                    />
                ) : (
                    <TableCard>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Tarih</TableHead>
                                    <TableHead>Kullanıcı</TableHead>
                                    <TableHead>Olay</TableHead>
                                    <TableHead>Kayıt türü</TableHead>
                                    <TableHead>Açıklama</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {activities.data.map((item) => (
                                    <TableRow key={item.id}>
                                        <TableCell className="text-sm whitespace-nowrap text-muted-foreground">
                                            {formatDateTime(item.created_at)}
                                        </TableCell>
                                        <TableCell>
                                            {item.causer?.name ?? '-'}
                                        </TableCell>
                                        <TableCell>
                                            <Badge
                                                variant={getEventVariant(
                                                    item.event,
                                                )}
                                            >
                                                {getEventLabel(item.event)}
                                            </Badge>
                                        </TableCell>
                                        <TableCell>
                                            {item.subject_label ?? '-'}
                                        </TableCell>
                                        <TableCell className="max-w-md">
                                            <div className="truncate">
                                                {item.description ?? '-'}
                                            </div>
                                            <ActivityChanges
                                                activity={item}
                                                className="mt-1"
                                            />
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </TableCard>
                )}

                <DataPagination paginator={activities} />
            </Page>
        </>
    );
}

ActivityIndex.layout = {
    breadcrumbs: [{ title: 'Etkinlik Kayıtları', href: activity() }],
};
