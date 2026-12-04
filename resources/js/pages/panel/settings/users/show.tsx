import { Form, Head, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    LogIn,
    LogOut,
    Mail,
    MailCheck,
    MoreHorizontal,
    MonitorCheck,
    RefreshCw,
    Send,
    UserCog,
    X,
} from 'lucide-react';
import { useState } from 'react';
import UsersController from '@/actions/App/Http/Controllers/Panel/Settings/User/UsersController';
import InputError from '@/components/input-error';
import { ActivityChanges } from '@/components/panel/activity-changes';
import { InfoRow, Page, Section } from '@/components/panel/page';
import { SearchSelect } from '@/components/search-select';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatDateTime } from '@/lib/format';
import { index } from '@/routes/panel/settings/users';
import type {
    Activity as ActivityItem,
    EditableUserStatus,
    PanelUser,
    RoleOption,
    UserSessionLog,
} from '@/types';

type Props = {
    user: {
        data: PanelUser;
    };
    activities: {
        data: ActivityItem[];
    };
    sessions: {
        data: UserSessionLog[];
    };
    assignableRoles: RoleOption[];
    manageBlocker: string | null;
};

function statusLabel(status: PanelUser['status']): string {
    switch (status) {
        case 'active':
            return 'Aktif';
        case 'passive':
            return 'Pasif';
        case 'draft':
            return 'Kısıtlı';
        default:
            return String(status);
    }
}

function statusVariant(
    status: PanelUser['status'],
): 'default' | 'secondary' | 'destructive' | 'outline' {
    switch (status) {
        case 'active':
            return 'default';
        case 'passive':
            return 'destructive';
        case 'draft':
            return 'secondary';
        default:
            return 'outline';
    }
}

function eventLabel(event: string | null): string {
    switch (event) {
        case 'created':
            return 'Oluşturuldu';
        case 'updated':
            return 'Güncellendi';
        case 'deleted':
            return 'Silindi';
        case 'session_revoked':
            return 'Oturum kapatıldı';
        case 'api_token_created':
            return 'API anahtarı oluşturuldu';
        case 'api_token_revoked':
            return 'API anahtarı silindi';
        default:
            return event ?? 'Kayıt';
    }
}

function eventVariant(
    event: string | null,
): 'default' | 'secondary' | 'destructive' | 'outline' {
    switch (event) {
        case 'created':
            return 'default';
        case 'updated':
            return 'secondary';
        case 'deleted':
            return 'destructive';
        default:
            return 'outline';
    }
}

export default function Show({
    user,
    activities,
    sessions,
    assignableRoles,
    manageBlocker,
}: Props) {
    const currentUser = user.data;
    const activityItems = activities.data;
    const sessionItems = sessions.data;
    const currentRole = currentUser.roles?.[0] ?? null;
    const [verifyEmailDialogOpen, setVerifyEmailDialogOpen] =
        useState<boolean>(false);
    const [emailChangeDialogOpen, setEmailChangeDialogOpen] =
        useState<boolean>(false);
    const [statusDialogOpen, setStatusDialogOpen] = useState<boolean>(false);
    const [statusValue, setStatusValue] = useState<EditableUserStatus>(
        currentUser.status === 'active' ? 'passive' : 'active',
    );
    const [roleDialogOpen, setRoleDialogOpen] = useState<boolean>(false);
    const [roleValue, setRoleValue] = useState<string>(
        currentRole ?? assignableRoles[0]?.name ?? '',
    );
    const canChangeRole =
        manageBlocker === null &&
        assignableRoles.length > 0 &&
        (currentRole === null ||
            assignableRoles.some((r) => r.name === currentRole));

    const openStatusDialog = (): void => {
        setStatusValue(currentUser.status === 'active' ? 'passive' : 'active');
        setStatusDialogOpen(true);
    };

    return (
        <>
            <Head title={currentUser.name} />

            <Page
                inset
                title={currentUser.name}
                description={currentUser.email}
                actions={
                    <>
                        <Button asChild variant="outline">
                            <Link href={index()}>
                                <ArrowLeft />
                                Kullanıcılar
                            </Link>
                        </Button>
                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <Button type="button" variant="outline">
                                    <MoreHorizontal />
                                    İşlemler
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" className="w-56">
                                <DropdownMenuGroup>
                                    {!currentUser.email_verified_at && (
                                        <DropdownMenuItem
                                            onSelect={() =>
                                                setVerifyEmailDialogOpen(true)
                                            }
                                        >
                                            <MailCheck />
                                            E-posta adresini onayla
                                        </DropdownMenuItem>
                                    )}
                                    <DropdownMenuItem
                                        onSelect={() =>
                                            setEmailChangeDialogOpen(true)
                                        }
                                    >
                                        <Mail />
                                        E-posta adresini değiştir
                                    </DropdownMenuItem>
                                    <DropdownMenuItem
                                        onSelect={openStatusDialog}
                                        disabled={manageBlocker !== null}
                                    >
                                        <RefreshCw />
                                        Durum değiştir
                                    </DropdownMenuItem>
                                    {canChangeRole && (
                                        <DropdownMenuItem
                                            onSelect={() =>
                                                setRoleDialogOpen(true)
                                            }
                                        >
                                            <UserCog />
                                            Görev değiştir
                                        </DropdownMenuItem>
                                    )}
                                </DropdownMenuGroup>
                                {manageBlocker !== null && (
                                    <p className="px-2 py-1.5 text-xs text-muted-foreground">
                                        {manageBlocker}
                                    </p>
                                )}
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </>
                }
            >
                <Section title="Bilgiler">
                    <dl>
                        <InfoRow label="Görev">
                            {currentRole ?? 'Görevsiz'}
                        </InfoRow>
                        <InfoRow label="Durum">
                            <Badge variant={statusVariant(currentUser.status)}>
                                {statusLabel(currentUser.status)}
                            </Badge>
                        </InfoRow>
                        <InfoRow label="E-posta onayı">
                            {currentUser.email_verified_at
                                ? formatDateTime(currentUser.email_verified_at)
                                : 'Onaylanmadı'}
                        </InfoRow>
                        <InfoRow label="Son giriş">
                            {formatDateTime(
                                currentUser.last_login_at as
                                    string | null | undefined,
                            )}
                        </InfoRow>
                        <InfoRow label="Kayıt tarihi">
                            {formatDateTime(currentUser.created_at)}
                        </InfoRow>
                    </dl>
                </Section>

                <Section
                    title="Etkinlik"
                    description="Kullanıcıyla ilgili son 20 kayıt."
                    flush
                >
                    {activityItems.length === 0 ? (
                        <p className="px-4 py-6 text-center text-sm text-muted-foreground md:px-5">
                            Henüz kayıtlı etkinlik yok.
                        </p>
                    ) : (
                        <ul className="divide-y">
                            {activityItems.map((activity) => (
                                <li
                                    key={activity.id}
                                    className="flex flex-col gap-0.5 px-4 py-3 md:px-5"
                                >
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="text-sm font-medium">
                                            {activity.description ??
                                                eventLabel(activity.event)}
                                        </span>
                                        <Badge
                                            variant={eventVariant(
                                                activity.event,
                                            )}
                                        >
                                            {eventLabel(activity.event)}
                                        </Badge>
                                    </div>
                                    <span className="text-xs text-muted-foreground">
                                        {formatDateTime(activity.created_at)} ·{' '}
                                        {activity.subject_label ?? '-'} ·{' '}
                                        {activity.causer?.name ?? '-'}
                                    </span>
                                    <ActivityChanges activity={activity} />
                                </li>
                            ))}
                        </ul>
                    )}
                </Section>

                <Section
                    title="Oturumlar"
                    description="Son 20 giriş ve çıkış."
                    flush
                >
                    {sessionItems.length === 0 ? (
                        <p className="px-4 py-6 text-center text-sm text-muted-foreground md:px-5">
                            Kullanıcı giriş yaptığında kayıtlar burada görünür.
                        </p>
                    ) : (
                        <ul className="divide-y">
                            {sessionItems.map((session) => (
                                <li
                                    key={session.id}
                                    className="flex flex-col gap-1 px-4 py-3 md:px-5"
                                >
                                    <div className="flex flex-wrap items-center gap-2">
                                        <MonitorCheck className="size-4 text-muted-foreground" />
                                        <span className="text-sm font-medium">
                                            {session.device} · {session.browser}
                                        </span>
                                        <Badge
                                            variant={
                                                session.logout_at
                                                    ? 'outline'
                                                    : 'secondary'
                                            }
                                        >
                                            {session.logout_at
                                                ? 'Kapandı'
                                                : 'Açık olabilir'}
                                        </Badge>
                                    </div>
                                    <div className="flex flex-wrap gap-x-4 gap-y-0.5 text-xs text-muted-foreground">
                                        <span>{session.platform}</span>
                                        <span>
                                            IP: {session.ip_address ?? '-'}
                                        </span>
                                        <span className="flex items-center gap-1">
                                            <LogIn className="size-3.5" />
                                            {formatDateTime(session.login_at)}
                                        </span>
                                        <span className="flex items-center gap-1">
                                            <LogOut className="size-3.5" />
                                            {formatDateTime(session.logout_at)}
                                        </span>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </Section>
            </Page>

            <Dialog
                open={verifyEmailDialogOpen}
                onOpenChange={setVerifyEmailDialogOpen}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>E-posta adresini onayla</DialogTitle>
                        <DialogDescription>
                            {currentUser.email} adresini bu kullanıcı için
                            onaylamak istediğinize emin misiniz? İşlem
                            kaydedilecek ve kullanıcıya bilgilendirme e-postası
                            gönderilecek.
                        </DialogDescription>
                    </DialogHeader>

                    <Form
                        {...UsersController.verifyEmail.form(currentUser)}
                        options={{
                            preserveScroll: true,
                        }}
                        onSuccess={() => setVerifyEmailDialogOpen(false)}
                    >
                        {({ processing }) => (
                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        disabled={processing}
                                    >
                                        <X />
                                        Vazgeç
                                    </Button>
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    {processing ? <Spinner /> : <MailCheck />}
                                    E-postayı onayla
                                </Button>
                            </DialogFooter>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>

            <Dialog
                open={emailChangeDialogOpen}
                onOpenChange={setEmailChangeDialogOpen}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>E-posta adresini değiştir</DialogTitle>
                        <DialogDescription>
                            Yeni adrese onay bağlantısı gönderilecek. Bağlantı
                            onaylandığında e-posta değişecek, yeni adres
                            onaylanacak ve kullanıcının oturumları kapatılacak.
                        </DialogDescription>
                    </DialogHeader>

                    <Form
                        {...UsersController.requestEmailChange.form(
                            currentUser,
                        )}
                        options={{
                            preserveScroll: true,
                        }}
                        onSuccess={() => setEmailChangeDialogOpen(false)}
                        resetOnSuccess={['email']}
                        className="flex flex-col gap-6"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="current_email">
                                        Var olan e-posta adresi
                                    </Label>
                                    <Input
                                        id="current_email"
                                        type="email"
                                        value={currentUser.email}
                                        disabled
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="new_email">
                                        Yeni e-posta adresi
                                    </Label>
                                    <Input
                                        id="new_email"
                                        type="email"
                                        name="email"
                                        required
                                        autoComplete="email"
                                        placeholder="yeni@ornek.com"
                                        aria-invalid={Boolean(errors.email)}
                                    />
                                    <InputError message={errors.email} />
                                </div>

                                <DialogFooter>
                                    <DialogClose asChild>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            disabled={processing}
                                        >
                                            <X />
                                            Vazgeç
                                        </Button>
                                    </DialogClose>
                                    <Button type="submit" disabled={processing}>
                                        {processing ? <Spinner /> : <Send />}
                                        Onay bağlantısı gönder
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>

            <Dialog open={roleDialogOpen} onOpenChange={setRoleDialogOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Görev Değiştir</DialogTitle>
                        <DialogDescription>
                            Kullanıcının görevini güncelleyin. Yalnızca
                            atayabileceğiniz görevler listelenir.
                        </DialogDescription>
                    </DialogHeader>

                    <Form
                        {...UsersController.updateRole.form(currentUser)}
                        options={{ preserveScroll: true }}
                        onSuccess={() => setRoleDialogOpen(false)}
                        className="flex flex-col gap-6"
                    >
                        {({ errors, processing }) => (
                            <>
                                <input
                                    type="hidden"
                                    name="role"
                                    value={roleValue}
                                />
                                <div className="grid gap-2">
                                    <Label>Yeni görev</Label>
                                    <SearchSelect
                                        value={roleValue}
                                        onChange={setRoleValue}
                                        placeholder="Görev seçin"
                                        options={assignableRoles.map((r) => ({
                                            value: r.name,
                                            label: r.name,
                                        }))}
                                    />
                                    <InputError message={errors.role} />
                                </div>

                                <DialogFooter>
                                    <DialogClose asChild>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            disabled={processing}
                                        >
                                            <X />
                                            Vazgeç
                                        </Button>
                                    </DialogClose>
                                    <Button type="submit" disabled={processing}>
                                        {processing ? <Spinner /> : <UserCog />}
                                        Görevi güncelle
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>

            <Dialog open={statusDialogOpen} onOpenChange={setStatusDialogOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Durum değiştir</DialogTitle>
                        <DialogDescription>
                            Kullanıcının panel erişim durumunu active/passive
                            olarak güncelleyin. İşlem kaydedilecek ve
                            kullanıcıya bilgilendirme e-postası gönderilecek.
                        </DialogDescription>
                    </DialogHeader>

                    <Form
                        {...UsersController.updateStatus.form(currentUser)}
                        options={{
                            preserveScroll: true,
                        }}
                        onSuccess={() => setStatusDialogOpen(false)}
                        className="flex flex-col gap-6"
                    >
                        {({ errors, processing }) => (
                            <>
                                <input
                                    type="hidden"
                                    name="status"
                                    value={statusValue}
                                />
                                <div className="grid gap-2">
                                    <Label>Yeni durum</Label>
                                    <SearchSelect
                                        value={statusValue}
                                        onChange={(value) =>
                                            setStatusValue(
                                                value as EditableUserStatus,
                                            )
                                        }
                                        options={[
                                            { value: 'active', label: 'Aktif' },
                                            {
                                                value: 'passive',
                                                label: 'Pasif',
                                            },
                                        ]}
                                    />
                                    <InputError message={errors.status} />
                                </div>

                                <DialogFooter>
                                    <DialogClose asChild>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            disabled={processing}
                                        >
                                            <X />
                                            Vazgeç
                                        </Button>
                                    </DialogClose>
                                    <Button type="submit" disabled={processing}>
                                        {processing ? (
                                            <Spinner />
                                        ) : (
                                            <RefreshCw />
                                        )}
                                        Durumu güncelle
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>
        </>
    );
}

Show.layout = {
    breadcrumbs: [{ title: 'Kullanıcılar', href: index() }],
};
