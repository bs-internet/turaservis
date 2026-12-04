import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import PreferencesController from '@/actions/App/Http/Controllers/Panel/Profile/PreferencesController';
import AppearanceTabs from '@/components/panel/appearance-tabs';
import { FormField } from '@/components/panel/form';
import { FormActions, Page, Section } from '@/components/panel/page';
import { SearchSelect } from '@/components/search-select';
import { edit as editAppearance } from '@/routes/panel/profile/appearance';
import type { LanguageOption, Option } from '@/types';

type Preferences = {
    locale: string;
    timezone: string;
};

type Props = {
    languages: LanguageOption[];
    timezones: Option[];
    preferences: Preferences;
};

export default function Appearance({
    languages,
    timezones,
    preferences,
}: Props) {
    const { data, setData, put, processing, errors } = useForm({
        locale: preferences.locale,
        timezone: preferences.timezone,
    });

    const submit = (event: FormEvent<HTMLFormElement>): void => {
        event.preventDefault();

        put(PreferencesController.update.url(), {
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title="Tercihler" />

            <Page
                inset
                title="Tercihler"
                description="Görünüm, arayüz dili ve zaman dilimi."
            >
                <div className="flex max-w-3xl flex-col gap-5 md:gap-6">
                    <Section title="Görünüm">
                        <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <p className="text-sm text-muted-foreground">
                                Açık, koyu ya da cihazınızın temasına göre.
                            </p>
                            <AppearanceTabs className="self-start sm:self-center" />
                        </div>
                    </Section>

                    <form
                        onSubmit={submit}
                        className="flex flex-col gap-5 md:gap-6"
                    >
                        <Section title="Dil ve saat">
                            <div className="grid gap-4 md:grid-cols-2">
                                <FormField
                                    label="Arayüz dili"
                                    htmlFor="locale"
                                    error={errors.locale}
                                >
                                    <SearchSelect
                                        id="locale"
                                        value={data.locale}
                                        onChange={(value) =>
                                            setData('locale', value)
                                        }
                                        placeholder="Dil seçin"
                                        options={languages.map((language) => ({
                                            value: language.code,
                                            label: `${language.native_name} (${language.name})`,
                                        }))}
                                    />
                                </FormField>
                                <FormField
                                    label="Zaman dilimi"
                                    htmlFor="timezone"
                                    error={errors.timezone}
                                >
                                    <SearchSelect
                                        id="timezone"
                                        value={data.timezone}
                                        onChange={(value) =>
                                            setData('timezone', value)
                                        }
                                        placeholder="Zaman dilimi seçin"
                                        options={timezones.map((timezone) => ({
                                            value: timezone.value,
                                            label: timezone.label,
                                        }))}
                                    />
                                </FormField>
                            </div>
                        </Section>

                        <FormActions processing={processing} />
                    </form>
                </div>
            </Page>
        </>
    );
}

Appearance.layout = {
    breadcrumbs: [{ title: 'Tercihler', href: editAppearance() }],
};
