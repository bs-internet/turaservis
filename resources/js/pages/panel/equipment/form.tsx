import { Head, Link, useForm } from '@inertiajs/react';
import { Save, X } from 'lucide-react';
import type { FormEvent } from 'react';
import { CustomFieldInputs } from '@/components/panel/custom-fields';
import { FormField, SelectInput } from '@/components/panel/form';
import { DeleteSection } from '@/components/panel/form-sheet';
import { Page, Section } from '@/components/panel/page';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { FormExtensionSlot } from '@/lib/extensions';
import type { ExtensionValues } from '@/lib/extensions';
import { useQuickCatalog } from '@/lib/quick-catalog';
import { destroy, index, show, store, update } from '@/routes/panel/equipment';
import { show as memberShow } from '@/routes/panel/members';
import type {
    CustomFieldDefinition,
    CustomFieldValues,
    Equipment,
    Option,
} from '@/types';

type Props = {
    equipment: { data: Equipment } | null;
    customer: { id: string; name: string; member_id: string | null };
    categories: Option[];
    brands: Option[];
    /** Modül alanlarının başlangıç değerleri. */
    formExtensions?: ExtensionValues;
    /** Özel alanlar; kategoriye özel olanlar seçilen kategoriye göre çıkar. */
    customFields: CustomFieldDefinition[];
    customFieldValues: CustomFieldValues;
};

export default function EquipmentForm({
    equipment,
    customer,
    categories,
    brands,
    formExtensions,
    customFields,
    customFieldValues,
}: Props) {
    const current = equipment?.data ?? null;
    // Kategori / marka listede yoksa formdan çıkmadan eklenir.
    const quickCreate = useQuickCatalog();

    const form = useForm({
        account_id: customer.id,
        equipment_category_id: current?.equipment_category_id ?? '',
        equipment_brand_id: current?.equipment_brand_id ?? '',
        model: current?.model ?? '',
        serial_no: current?.serial_no ?? '',
        notes: current?.notes ?? '',
        // Modül alanları (`equipment.form.fields` yuvası).
        extensions: (formExtensions ?? {}) as ExtensionValues,
        custom_fields: { ...customFieldValues } as CustomFieldValues,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();

        form.transform((data) => ({
            ...data,
            equipment_category_id: data.equipment_category_id || null,
            equipment_brand_id: data.equipment_brand_id || null,
            model: data.model || null,
            serial_no: data.serial_no || null,
            notes: data.notes || null,
        }));

        if (current) {
            form.put(update(current.id).url);
        } else {
            form.post(store().url);
        }
    };

    const cancelHref = current
        ? show(current.id)
        : customer.member_id
          ? memberShow(customer.member_id)
          : index();

    const title = current ? 'Cihazı düzenle' : 'Cihaz ekle';

    return (
        <>
            <Head title={title} />

            <Page title={title} description={`Müşteri: ${customer.name}`}>
                <form
                    onSubmit={submit}
                    className="flex max-w-3xl flex-col gap-5"
                >
                    <Section title="Cihaz bilgileri">
                        <div className="grid gap-4 md:grid-cols-2">
                            <FormField
                                label="Kategori"
                                error={form.errors.equipment_category_id}
                            >
                                <SelectInput
                                    value={form.data.equipment_category_id}
                                    onChange={(value) =>
                                        form.setData(
                                            'equipment_category_id',
                                            value,
                                        )
                                    }
                                    options={categories}
                                    placeholder="Seçin"
                                    onCreate={quickCreate.category}
                                />
                            </FormField>
                            <FormField
                                label="Marka"
                                error={form.errors.equipment_brand_id}
                            >
                                <SelectInput
                                    value={form.data.equipment_brand_id}
                                    onChange={(value) =>
                                        form.setData(
                                            'equipment_brand_id',
                                            value,
                                        )
                                    }
                                    options={brands}
                                    placeholder="Seçin"
                                    onCreate={quickCreate.brand}
                                />
                            </FormField>
                            <FormField
                                label="Model"
                                htmlFor="model"
                                error={form.errors.model}
                            >
                                <Input
                                    id="model"
                                    value={form.data.model}
                                    onChange={(event) =>
                                        form.setData(
                                            'model',
                                            event.target.value,
                                        )
                                    }
                                />
                            </FormField>
                            <FormField
                                label="Seri no"
                                htmlFor="serial_no"
                                error={form.errors.serial_no}
                                hint="Yoksa boş bırakın."
                            >
                                <Input
                                    id="serial_no"
                                    value={form.data.serial_no}
                                    onChange={(event) =>
                                        form.setData(
                                            'serial_no',
                                            event.target.value,
                                        )
                                    }
                                    className="font-mono uppercase"
                                />
                            </FormField>
                            <FormField
                                label="Notlar"
                                htmlFor="notes"
                                error={form.errors.notes}
                                className="md:col-span-2"
                            >
                                <Textarea
                                    id="notes"
                                    rows={3}
                                    value={form.data.notes}
                                    onChange={(event) =>
                                        form.setData(
                                            'notes',
                                            event.target.value,
                                        )
                                    }
                                />
                            </FormField>
                        </div>
                        <CustomFieldInputs
                            fields={customFields}
                            values={form.data.custom_fields}
                            onChange={(next) =>
                                form.setData('custom_fields', next)
                            }
                            errors={form.errors}
                            categoryId={form.data.equipment_category_id}
                            className="mt-4"
                        />
                        <FormExtensionSlot
                            name="equipment.form.fields"
                            values={form.data.extensions}
                            onChange={(next) =>
                                form.setData('extensions', next)
                            }
                            errors={form.errors}
                            context={{ equipment: current }}
                            fields={{
                                equipment_category_id:
                                    form.data.equipment_category_id,
                                equipment_brand_id:
                                    form.data.equipment_brand_id,
                                model: form.data.model,
                                serial_no: form.data.serial_no,
                            }}
                            setField={(key, value) =>
                                form.setData((data) => ({
                                    ...data,
                                    [key]: value,
                                }))
                            }
                        />
                    </Section>

                    <div className="flex justify-end gap-2">
                        <Button variant="ghost" asChild>
                            <Link href={cancelHref}>
                                <X />
                                Vazgeç
                            </Link>
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing ? <Spinner /> : <Save />}
                            Kaydet
                        </Button>
                    </div>
                </form>

                {current && (
                    <Section title="Cihazı sil" className="max-w-3xl">
                        {(current.service_records_count ?? 0) > 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Servis kaydı olan cihaz silinemez; geçmişi
                                korunur.
                            </p>
                        ) : (
                            <DeleteSection
                                action={destroy(current.id)}
                                title="Cihazı sil"
                                confirmTitle="Cihaz silinsin mi?"
                                description="Cihaz kaydı silinir. Servis kaydı olmadığı için iz kalmaz."
                            />
                        )}
                    </Section>
                )}
            </Page>
        </>
    );
}

EquipmentForm.layout = {
    breadcrumbs: [{ title: 'Cihazlar', href: index() }],
};
