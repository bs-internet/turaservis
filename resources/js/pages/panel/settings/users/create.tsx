import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import UsersController from '@/actions/App/Http/Controllers/Panel/Settings/User/UsersController';
import { FormField, SelectInput } from '@/components/panel/form';
import { FormActions, Page, Section } from '@/components/panel/page';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { create, index } from '@/routes/panel/settings/users';
import type { Option, RoleOption, UserStatus } from '@/types';

type Props = {
    statuses: Option<UserStatus>[];
    roles: RoleOption[];
};

export default function Create({ statuses, roles }: Props) {
    const [status, setStatus] = useState<UserStatus>('active');
    const [emailVerified, setEmailVerified] = useState<boolean>(true);
    const [role, setRole] = useState<string>(roles[0]?.name ?? '');

    return (
        <>
            <Head title="Yeni Kullanıcı" />

            <Page
                inset
                title="Yeni Kullanıcı"
                description="Panele girecek bir çalışan ekleyin; şifresini kendisi belirler."
            >
                <Form
                    {...UsersController.store.form()}
                    resetOnSuccess
                    className="flex max-w-3xl flex-col gap-5 md:gap-6"
                >
                    {({ errors, processing }) => (
                        <>
                            <input type="hidden" name="status" value={status} />
                            <input type="hidden" name="role" value={role} />
                            <input
                                type="hidden"
                                name="email_verified"
                                value={emailVerified ? '1' : '0'}
                            />

                            <Section title="Kullanıcı">
                                <div className="grid gap-4 md:grid-cols-2">
                                    <FormField
                                        label="Ad soyad"
                                        htmlFor="name"
                                        error={errors.name}
                                        required
                                    >
                                        <Input
                                            id="name"
                                            name="name"
                                            required
                                            autoComplete="name"
                                            autoFocus
                                            aria-invalid={Boolean(errors.name)}
                                        />
                                    </FormField>
                                    <FormField
                                        label="E-posta"
                                        htmlFor="email"
                                        error={errors.email}
                                        required
                                    >
                                        <Input
                                            id="email"
                                            type="email"
                                            name="email"
                                            required
                                            autoComplete="email"
                                            placeholder="kullanici@ornek.com"
                                            aria-invalid={Boolean(errors.email)}
                                        />
                                    </FormField>
                                    <FormField
                                        label="Görev"
                                        error={errors.role}
                                        required
                                        hint={
                                            roles.length === 0
                                                ? 'Atayabileceğiniz bir görev yok.'
                                                : undefined
                                        }
                                    >
                                        <SelectInput
                                            value={role}
                                            onChange={setRole}
                                            placeholder="Görev seçin"
                                            disabled={roles.length === 0}
                                            options={roles.map((option) => ({
                                                value: option.name,
                                                label: option.name,
                                            }))}
                                        />
                                    </FormField>
                                    <FormField
                                        label="Durum"
                                        error={errors.status}
                                    >
                                        <SelectInput
                                            value={status}
                                            onChange={(value) =>
                                                setStatus(value as UserStatus)
                                            }
                                            options={statuses}
                                        />
                                    </FormField>
                                </div>
                            </Section>

                            <Section title="E-posta onayı">
                                <div className="flex items-start gap-3">
                                    <Checkbox
                                        id="email_verified"
                                        checked={emailVerified}
                                        onCheckedChange={(checked) =>
                                            setEmailVerified(checked === true)
                                        }
                                    />
                                    <div className="grid gap-1">
                                        <Label htmlFor="email_verified">
                                            E-posta adresi onaylı olsun
                                        </Label>
                                        <p className="text-sm text-muted-foreground">
                                            Seçili değilse hoş geldin bağlantısı
                                            önce e-postayı onaylar, sonra şifre
                                            belirleme ekranını açar.
                                        </p>
                                    </div>
                                </div>
                            </Section>

                            <FormActions
                                processing={processing}
                                disabled={roles.length === 0}
                                submitLabel="Kullanıcıyı ekle"
                                cancel={index()}
                            />
                        </>
                    )}
                </Form>
            </Page>
        </>
    );
}

Create.layout = {
    breadcrumbs: [{ title: 'Yeni Kullanıcı', href: create() }],
};
