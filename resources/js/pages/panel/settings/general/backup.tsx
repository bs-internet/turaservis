import { Head, useForm } from '@inertiajs/react';
import { CircleAlert, CircleCheck } from 'lucide-react';
import type { FormEvent } from 'react';
import { FormField } from '@/components/panel/form';
import { FormActions, Page, Section } from '@/components/panel/page';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { edit, update } from '@/routes/panel/settings/general/backup';

type Props = {
    mailTo: string;
    passwordSet: boolean;
    envMailTo: string;
    envPasswordSet: boolean;
    /** Adres ve şifre (ayar ya da .env) tanımlı: yedek e-postayla gidiyor. */
    active: boolean;
    keep: number;
    /** Yalnız Super Admin değiştirir. */
    canEdit: boolean;
};

/** Genel Ayarlar → Yedekleme: günlük yedeğin şifreli zip olarak e-postayla gönderimi. */
export default function BackupSettings({
    mailTo,
    passwordSet,
    envMailTo,
    envPasswordSet,
    active,
    keep,
    canEdit,
}: Props) {
    const form = useForm({
        backup_mail_to: mailTo,
        backup_mail_password: '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(update().url, {
            preserveScroll: true,
            onSuccess: () => form.reset('backup_mail_password'),
        });
    };

    let passwordHint = 'En az 8 karakter.';

    if (passwordSet) {
        passwordHint =
            'Şifre kayıtlı; değiştirmek için yenisini yazın, boş bırakılırsa korunur.';
    } else if (envPasswordSet) {
        passwordHint =
            'Boşken sunucu ayarındaki şifre kullanılır. En az 8 karakter.';
    }

    return (
        <>
            <Head title="Yedekleme" />

            <Page
                inset
                title="Yedekleme"
                description={`Veritabanı her gece 03:30'da yedeklenir; sunucuda son ${keep} yedek saklanır.`}
            >
                <form
                    onSubmit={submit}
                    className="flex max-w-3xl flex-col gap-5 md:gap-6"
                >
                    <Section
                        title="E-postayla gönderim"
                        description="Günlük yedek bu adreslere şifreli zip eki olarak gider. Şifre olmadan yedek gönderilmez; zip yalnız o şifreyle açılır."
                    >
                        <div className="flex flex-col gap-4">
                            <p
                                className={cn(
                                    'flex items-center gap-2 text-sm font-medium',
                                    active
                                        ? 'text-emerald-700 dark:text-emerald-400'
                                        : 'text-muted-foreground',
                                )}
                            >
                                {active ? (
                                    <CircleCheck className="size-4 shrink-0" />
                                ) : (
                                    <CircleAlert className="size-4 shrink-0" />
                                )}
                                {active
                                    ? 'Günlük yedek e-postayla gönderiliyor.'
                                    : 'Günlük yedek e-postayla gönderilmiyor.'}
                            </p>

                            <fieldset
                                disabled={!canEdit}
                                className="grid gap-4 md:grid-cols-2"
                            >
                                <FormField
                                    label="E-posta adresleri"
                                    htmlFor="backup_mail_to"
                                    error={form.errors.backup_mail_to}
                                    hint={
                                        envMailTo && !mailTo
                                            ? `Virgülle birden çok adres. Boşken sunucu ayarındaki adres kullanılır: ${envMailTo}`
                                            : 'Virgülle birden çok adres. Boşsa yedek e-postayla gönderilmez.'
                                    }
                                >
                                    <Input
                                        id="backup_mail_to"
                                        value={form.data.backup_mail_to}
                                        onChange={(event) =>
                                            form.setData(
                                                'backup_mail_to',
                                                event.target.value,
                                            )
                                        }
                                        placeholder={
                                            envMailTo || 'yedek@ornek.com'
                                        }
                                    />
                                </FormField>
                                <FormField
                                    label="Zip şifresi"
                                    htmlFor="backup_mail_password"
                                    error={form.errors.backup_mail_password}
                                    hint={passwordHint}
                                >
                                    <Input
                                        id="backup_mail_password"
                                        type="password"
                                        autoComplete="new-password"
                                        value={form.data.backup_mail_password}
                                        onChange={(event) =>
                                            form.setData(
                                                'backup_mail_password',
                                                event.target.value,
                                            )
                                        }
                                        placeholder={
                                            passwordSet ? '••••••••' : undefined
                                        }
                                    />
                                </FormField>
                            </fieldset>

                            {!canEdit && (
                                <p className="text-sm text-muted-foreground">
                                    Yedek tüm veritabanını içerir; bu ayarları
                                    yalnız Super Admin değiştirebilir.
                                </p>
                            )}
                        </div>
                    </Section>

                    {canEdit && <FormActions processing={form.processing} />}
                </form>
            </Page>
        </>
    );
}

BackupSettings.layout = {
    breadcrumbs: [{ title: 'Yedekleme', href: edit() }],
};
