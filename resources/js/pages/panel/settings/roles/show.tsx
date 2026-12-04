import { Form, Head } from '@inertiajs/react';
import RolesController from '@/actions/App/Http/Controllers/Panel/Settings/Roles/RolesController';
import { FormField } from '@/components/panel/form';
import { DeleteSection } from '@/components/panel/form-sheet';
import { FormActions, Page, Section } from '@/components/panel/page';
import { PermissionPicker } from '@/components/panel/permission-picker';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import { index } from '@/routes/panel/settings/roles';
import type { PermissionRow, RoleDetail } from '@/types';

type Props = {
    role: { data: RoleDetail };
    permissionGroups: Record<string, PermissionRow[]>;
    isSystem: boolean;
    locked: string | null;
};

export default function ShowRole({
    role,
    permissionGroups,
    isSystem,
    locked,
}: Props) {
    const current = role.data;

    return (
        <>
            <Head title={current.name} />

            <Page
                inset
                title={
                    <span className="flex flex-wrap items-center gap-2">
                        {current.name}
                        {isSystem && (
                            <Badge variant="secondary">Sistem görevi</Badge>
                        )}
                    </span>
                }
                description={
                    locked ??
                    (isSystem
                        ? 'Sistem görevinin adı değişmez ve silinemez; yetkilerini düzenleyebilirsiniz.'
                        : 'Görev adını ve yetkilerini güncelleyin.')
                }
            >
                <Form
                    {...RolesController.update.form(current.uuid)}
                    options={{ preserveScroll: true }}
                    className="flex max-w-4xl flex-col gap-5 md:gap-6"
                >
                    {({ errors, processing }) => (
                        <>
                            <Section title="Görev">
                                <FormField
                                    label="Görev adı"
                                    htmlFor="name"
                                    error={errors.name}
                                    required
                                    className="max-w-md"
                                >
                                    <Input
                                        id="name"
                                        name="name"
                                        defaultValue={current.name}
                                        required
                                        disabled={isSystem}
                                        aria-invalid={Boolean(errors.name)}
                                    />
                                </FormField>
                            </Section>

                            <PermissionPicker
                                groups={permissionGroups}
                                initial={current.permissions}
                                disabled={locked !== null}
                                error={errors.permissions}
                            />

                            {locked === null && (
                                <FormActions
                                    processing={processing}
                                    cancel={index()}
                                />
                            )}
                        </>
                    )}
                </Form>

                {!isSystem && (
                    <Section title="Görevi sil" className="max-w-4xl">
                        <DeleteSection
                            action={RolesController.destroy(current.uuid)}
                            title="Bu görevi sil"
                            confirmTitle={`"${current.name}" görevi silinsin mi?`}
                            description="Göreve atanmış kullanıcı varsa silinmez; önce kullanıcılara başka görev verin."
                        />
                    </Section>
                )}
            </Page>
        </>
    );
}

ShowRole.layout = {
    breadcrumbs: [{ title: 'Görevler', href: index() }],
};
