import { Form, Head, router } from '@inertiajs/react';
import { useState } from 'react';

import SettingsController from '@/actions/App/Http/Controllers/Panel/Settings/General/SettingsController';
import ImageUpload from '@/components/image-upload';
import { FormField } from '@/components/panel/form';
import { FormActions, Page, Section } from '@/components/panel/page';
import { SearchSelect } from '@/components/search-select';
import type { SearchSelectOption } from '@/components/search-select';
import { Input } from '@/components/ui/input';
import { useBranding } from '@/hooks/use-branding';
import { edit, overview } from '@/routes/panel/settings/general';
import type { Country, Currency, Language, Tax } from '@/types';

type SettingsValues = {
    app_name?: string | null;
    app_slogan?: string | null;
    logo_path?: string | null;
    logo_url?: string | null;
    logo_dark_path?: string | null;
    logo_dark_url?: string | null;
    favicon_path?: string | null;
    favicon_url?: string | null;
    default_country_id?: string | null;
    default_currency_id?: string | null;
    default_tax_id?: string | null;
    default_language_code?: string | null;
    default_timezone?: string | null;
};

type ResourceCollection<T> = {
    data: T[];
};

type Props = {
    settings: SettingsValues;
    countries: ResourceCollection<Country>;
    currencies: ResourceCollection<Currency>;
    taxes: ResourceCollection<Tax>;
    languages: ResourceCollection<Language>;
    timezones: string[];
};

type DefaultKey =
    | 'default_country_id'
    | 'default_currency_id'
    | 'default_tax_id'
    | 'default_language_code'
    | 'default_timezone';

/** Genel Ayarlar: panel kimliği (ad, slogan, logolar) ve varsayılan tanımlar. */
export default function Settings({
    settings,
    countries,
    currencies,
    taxes,
    languages,
    timezones,
}: Props) {
    const branding = useBranding();
    const [assetErrors, setAssetErrors] = useState<Record<string, string>>({});
    const [processingKey, setProcessingKey] = useState<string | null>(null);

    function uploadAsset(key: string, file: File) {
        router.post(
            SettingsController.uploadAsset().url,
            { key, file },
            {
                forceFormData: true,
                preserveScroll: true,
                only: ['settings'],
                onStart: () => setProcessingKey(key),
                onFinish: () => setProcessingKey(null),
                onSuccess: () =>
                    setAssetErrors((prev) => ({ ...prev, [key]: '' })),
                onError: (errors) =>
                    setAssetErrors((prev) => ({
                        ...prev,
                        [key]:
                            errors.file ?? errors.key ?? 'Görsel yüklenemedi.',
                    })),
            },
        );
    }

    function removeAsset(key: string) {
        router.delete(SettingsController.destroyAsset().url, {
            data: { key },
            preserveScroll: true,
            only: ['settings'],
            onStart: () => setProcessingKey(key),
            onFinish: () => setProcessingKey(null),
        });
    }

    const defaults: {
        key: DefaultKey;
        label: string;
        options: SearchSelectOption[];
    }[] = [
        {
            key: 'default_country_id',
            label: 'Ülke',
            options: countries.data.map((country) => ({
                value: country.id,
                label: country.name,
            })),
        },
        {
            key: 'default_currency_id',
            label: 'Para birimi',
            options: currencies.data.map((currency) => ({
                value: currency.id,
                label: `${currency.name} (${currency.code})`,
            })),
        },
        {
            key: 'default_tax_id',
            label: 'Vergi oranı',
            options: taxes.data.map((tax) => ({
                value: tax.id,
                label: `${tax.name} (%${tax.rate})`,
            })),
        },
        {
            key: 'default_language_code',
            label: 'Dil',
            options: languages.data.map((language) => ({
                value: language.code,
                label: `${language.native_name} (${language.code})`,
            })),
        },
        {
            key: 'default_timezone',
            label: 'Zaman dilimi',
            options: timezones.map((timezone) => ({
                value: timezone,
                label: timezone,
            })),
        },
    ];

    return (
        <>
            <Head title="Genel" />

            <Page
                inset
                title="Genel"
                description="Panelin adı, logoları ve varsayılan sistem tercihleri."
            >
                <Form
                    {...SettingsController.update.form()}
                    options={{ preserveScroll: true }}
                    className="flex max-w-3xl flex-col gap-5 md:gap-6"
                >
                    {({ errors, processing }) => (
                        <>
                            <Section title="Kimlik">
                                <div className="grid gap-4 md:grid-cols-2">
                                    <FormField
                                        label="Uygulama adı"
                                        htmlFor="app_name"
                                        error={errors.app_name}
                                    >
                                        <Input
                                            id="app_name"
                                            name="app_name"
                                            defaultValue={
                                                settings.app_name ?? ''
                                            }
                                            placeholder="Panel"
                                            aria-invalid={Boolean(
                                                errors.app_name,
                                            )}
                                        />
                                    </FormField>
                                    <FormField
                                        label="Slogan"
                                        htmlFor="app_slogan"
                                        error={errors.app_slogan}
                                    >
                                        <Input
                                            id="app_slogan"
                                            name="app_slogan"
                                            defaultValue={
                                                settings.app_slogan ?? ''
                                            }
                                            placeholder="Kısa ve net bir açıklama"
                                            aria-invalid={Boolean(
                                                errors.app_slogan,
                                            )}
                                        />
                                    </FormField>
                                </div>
                            </Section>

                            <Section
                                title="Logolar"
                                description="Seçilen görsel hemen yüklenir; Kaydet gerekmez."
                            >
                                <div className="flex flex-col gap-4">
                                    <ImageUpload
                                        title="Logo"
                                        description="Açık tema ve genel kullanım."
                                        currentUrl={settings.logo_url}
                                        fallbackUrl={branding.logo}
                                        error={assetErrors.logo_path}
                                        processing={
                                            processingKey === 'logo_path'
                                        }
                                        onUpload={(file) =>
                                            uploadAsset('logo_path', file)
                                        }
                                        onRemove={() =>
                                            removeAsset('logo_path')
                                        }
                                    />
                                    <ImageUpload
                                        title="Koyu tema logosu"
                                        description="Koyu temada kullanılır."
                                        currentUrl={settings.logo_dark_url}
                                        fallbackUrl={branding.logo_dark}
                                        error={assetErrors.logo_dark_path}
                                        processing={
                                            processingKey === 'logo_dark_path'
                                        }
                                        onUpload={(file) =>
                                            uploadAsset('logo_dark_path', file)
                                        }
                                        onRemove={() =>
                                            removeAsset('logo_dark_path')
                                        }
                                    />
                                    <ImageUpload
                                        title="Favicon"
                                        description="Kenar menüdeki ikon."
                                        currentUrl={settings.favicon_url}
                                        fallbackUrl={branding.favicon}
                                        error={assetErrors.favicon_path}
                                        processing={
                                            processingKey === 'favicon_path'
                                        }
                                        previewClassName="object-cover"
                                        onUpload={(file) =>
                                            uploadAsset('favicon_path', file)
                                        }
                                        onRemove={() =>
                                            removeAsset('favicon_path')
                                        }
                                    />
                                </div>
                            </Section>

                            <Section
                                title="Varsayılanlar"
                                description="Tanımlamalar'dan gelen sistem tercihleri."
                            >
                                <div className="grid gap-4 md:grid-cols-2">
                                    {defaults.map((item) => (
                                        <FormField
                                            key={item.key}
                                            label={item.label}
                                            htmlFor={item.key}
                                            error={errors[item.key]}
                                        >
                                            <SearchSelect
                                                id={item.key}
                                                name={item.key}
                                                defaultValue={
                                                    settings[item.key] ?? ''
                                                }
                                                aria-invalid={Boolean(
                                                    errors[item.key],
                                                )}
                                                placeholder="Seçilmedi"
                                                clearable
                                                options={item.options}
                                            />
                                        </FormField>
                                    ))}
                                </div>
                            </Section>

                            <FormActions processing={processing} />
                        </>
                    )}
                </Form>
            </Page>
        </>
    );
}

Settings.layout = {
    breadcrumbs: [
        { title: 'Genel Ayarlar', href: overview() },
        { title: 'Genel', href: edit() },
    ],
};
