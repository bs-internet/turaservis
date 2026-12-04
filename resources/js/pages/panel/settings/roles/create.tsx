import { Form, Head } from '@inertiajs/react';
import RolesController from '@/actions/App/Http/Controllers/Panel/Settings/Roles/RolesController';
import { FormField } from '@/components/panel/form';
import { FormActions, Page, Section } from '@/components/panel/page';
import { PermissionPicker } from '@/components/panel/permission-picker';
import { Input } from '@/components/ui/input';
import { create, index } from '@/routes/panel/settings/roles';
import type { PermissionRow } from '@/types';

type Props = {
    permissionGroups: Record<string, PermissionRow[]>;
};

export default function CreateRole({ permissionGroups }: Props) {
    return (
        <>
            <Head title="Yeni Görev" />

            <Page
                inset
                title="Yeni Görev"
                description="Görev adını yazın ve bu görevdeki çalışanların yapabileceklerini seçin."
            >
                <Form
                    {...RolesController.store.form()}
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
                                        required
                                        autoFocus
                                        placeholder="Ör. Teknisyen"
                                        aria-invalid={Boolean(errors.name)}
                                    />
                                </FormField>
                            </Section>

                            <PermissionPicker
                                groups={permissionGroups}
                                error={errors.permissions}
                            />

                            <FormActions
                                processing={processing}
                                submitLabel="Görevi oluştur"
                                cancel={index()}
                            />
                        </>
                    )}
                </Form>
            </Page>
        </>
    );
}

CreateRole.layout = {
    breadcrumbs: [{ title: 'Yeni Görev', href: create() }],
};
