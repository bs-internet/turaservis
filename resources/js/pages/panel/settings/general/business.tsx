import { Head, router, useForm } from '@inertiajs/react';
import type { ComponentProps, FormEvent } from 'react';
import { FormField, SelectInput } from '@/components/panel/form';
import { FormActions, Page, Section } from '@/components/panel/page';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { edit, update } from '@/routes/panel/settings/general/business';
import type { Option } from '@/types';

type Values = {
    business_name: string;
    business_title: string;
    business_phone: string;
    business_email: string;
    business_website: string;
    business_address: string;
    business_city_id: string;
    business_district_id: string;
    business_postal_code: string;
    business_tax_office: string;
    business_tax_number: string;
    receipt_terms: string;
};

type Props = {
    settings: Record<keyof Values, string | null>;
    /** Firma adı boşsa belgelerde kullanılan ad (panel adı). */
    fallbackName: string;
    cities: Option[];
    /** Seçili ilin ilçeleri; il değişince yeniden istenir. */
    districts: Option[];
};

/**
 * Genel Ayarlar → Kurumsal Bilgiler: firma bilgileri fişte, takip sayfasında,
 * müşteri e-postalarında ve eklentilerin belgelerinde (teklif vb.) kullanılır.
 */
export default function BusinessSettings({
    settings,
    fallbackName,
    cities,
    districts,
}: Props) {
    const form = useForm<Values>({
        business_name: settings.business_name ?? '',
        business_title: settings.business_title ?? '',
        business_phone: settings.business_phone ?? '',
        business_email: settings.business_email ?? '',
        business_website: settings.business_website ?? '',
        business_address: settings.business_address ?? '',
        business_city_id: settings.business_city_id ?? '',
        business_district_id: settings.business_district_id ?? '',
        business_postal_code: settings.business_postal_code ?? '',
        business_tax_office: settings.business_tax_office ?? '',
        business_tax_number: settings.business_tax_number ?? '',
        receipt_terms: settings.receipt_terms ?? '',
    });

    const changeCity = (cityId: string) => {
        form.setData((data) => ({
            ...data,
            business_city_id: cityId,
            business_district_id: '',
        }));
        router.reload({
            only: ['districts'],
            data: { city_id: cityId || undefined },
        });
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(update().url, { preserveScroll: true });
    };

    const text = (
        name: keyof Values,
        label: string,
        props: Partial<ComponentProps<typeof Input>> = {},
        className?: string,
    ) => (
        <FormField
            label={label}
            htmlFor={name}
            error={form.errors[name]}
            className={className}
        >
            <Input
                id={name}
                value={form.data[name]}
                onChange={(event) => form.setData(name, event.target.value)}
                aria-invalid={Boolean(form.errors[name])}
                {...props}
            />
        </FormField>
    );

    return (
        <>
            <Head title="Kurumsal Bilgiler" />

            <Page
                inset
                title="Kurumsal Bilgiler"
                description="Kayıt / teslim fişinde, müşterinin takip sayfasında, müşteri e-postalarında ve belgelerde kullanılır."
            >
                <form
                    onSubmit={submit}
                    className="flex max-w-3xl flex-col gap-5 md:gap-6"
                >
                    <Section title="Firma">
                        <div className="grid gap-4 md:grid-cols-2">
                            {text('business_name', 'Firma adı', {
                                placeholder: fallbackName,
                            })}
                            {text('business_title', 'Ticari ünvan', {
                                placeholder:
                                    'Ör. Örnek Teknik Servis Ltd. Şti.',
                            })}
                        </div>
                    </Section>

                    <Section title="İletişim">
                        <div className="grid gap-4 md:grid-cols-2">
                            {text('business_phone', 'Telefon', { type: 'tel' })}
                            {text('business_email', 'E-posta', {
                                type: 'email',
                            })}
                            {text(
                                'business_website',
                                'Web adresi',
                                { placeholder: 'www.ornekservis.com' },
                                'md:col-span-2',
                            )}
                        </div>
                    </Section>

                    <Section title="Adres">
                        <div className="grid gap-4 md:grid-cols-[1fr_1fr_140px]">
                            <FormField
                                label="Açık adres"
                                htmlFor="business_address"
                                error={form.errors.business_address}
                                className="md:col-span-3"
                            >
                                <Textarea
                                    id="business_address"
                                    rows={2}
                                    placeholder="Mahalle, cadde / sokak, no"
                                    value={form.data.business_address}
                                    onChange={(event) =>
                                        form.setData(
                                            'business_address',
                                            event.target.value,
                                        )
                                    }
                                />
                            </FormField>
                            <FormField
                                label="İl"
                                htmlFor="business_city_id"
                                error={form.errors.business_city_id}
                            >
                                <SelectInput
                                    id="business_city_id"
                                    value={form.data.business_city_id}
                                    onChange={changeCity}
                                    options={cities}
                                    placeholder="İl seçin"
                                />
                            </FormField>
                            <FormField
                                label="İlçe"
                                htmlFor="business_district_id"
                                error={form.errors.business_district_id}
                            >
                                <SelectInput
                                    id="business_district_id"
                                    value={form.data.business_district_id}
                                    onChange={(value) =>
                                        form.setData(
                                            'business_district_id',
                                            value,
                                        )
                                    }
                                    options={districts}
                                    placeholder={
                                        form.data.business_city_id
                                            ? 'İlçe seçin'
                                            : 'Önce il seçin'
                                    }
                                    disabled={form.data.business_city_id === ''}
                                />
                            </FormField>
                            {text('business_postal_code', 'Posta kodu', {
                                inputMode: 'numeric',
                                maxLength: 5,
                                placeholder: '34000',
                            })}
                        </div>
                    </Section>

                    <Section title="Vergi">
                        <div className="grid gap-4 md:grid-cols-2">
                            {text('business_tax_office', 'Vergi dairesi')}
                            {text(
                                'business_tax_number',
                                'Vergi / TC kimlik no',
                                { inputMode: 'numeric' },
                            )}
                        </div>
                    </Section>

                    <Section
                        title="Fiş"
                        description="Kayıt ve teslim fişinin altına yazılır."
                    >
                        <FormField
                            label="Fiş alt notu"
                            htmlFor="receipt_terms"
                            error={form.errors.receipt_terms}
                        >
                            <Textarea
                                id="receipt_terms"
                                rows={4}
                                value={form.data.receipt_terms}
                                onChange={(event) =>
                                    form.setData(
                                        'receipt_terms',
                                        event.target.value,
                                    )
                                }
                                placeholder="Ör. 90 gün içinde teslim alınmayan cihazlardan işletmemiz sorumlu değildir."
                            />
                        </FormField>
                    </Section>

                    <FormActions processing={form.processing} />
                </form>
            </Page>
        </>
    );
}

BusinessSettings.layout = {
    breadcrumbs: [{ title: 'Kurumsal Bilgiler', href: edit() }],
};
