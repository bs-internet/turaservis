import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { FormField, SelectInput } from '@/components/panel/form';
import { FormActions, Page, Section } from '@/components/panel/page';
import { Input } from '@/components/ui/input';
import { Switch } from '@/components/ui/switch';
import { Slot } from '@/lib/extensions';
import type { ExtensionValues } from '@/lib/extensions';
import { overview } from '@/routes/panel/settings/service';
import { edit, update } from '@/routes/panel/settings/service/settings';

type Values = {
    service_number_prefix: string;
    /** '1' = yıl numarada yazılır, '0' = yazılmaz. */
    service_number_year: string;
    service_number_digits: string;
    /** '1' = tespiti girilmemiş kayıt "Hazır"a geçmez. */
    require_diagnosis: string;
};

type Props = {
    settings: Record<keyof Values, string | null>;
    /** Modül bölümlerinin verisi (`settings.service.values` filtresi), anahtar: modül. */
    extensions: Record<string, ExtensionValues>;
};

/**
 * Servis Tanımları → Servis Ayarları: servis numarası biçimi ve arıza tespiti
 * kuralı. Modüller kendi bölümlerini (kendi formlarıyla) formun altındaki
 * `settings.service.sections` yuvasına ekler.
 */
export default function ServiceSettings({ settings, extensions }: Props) {
    const form = useForm<Values>({
        service_number_prefix: settings.service_number_prefix ?? '',
        service_number_year: settings.service_number_year === '0' ? '0' : '1',
        service_number_digits: settings.service_number_digits || '6',
        require_diagnosis: settings.require_diagnosis === '1' ? '1' : '0',
    });

    // Biçimin örneği (ServiceNumberGenerator::format ile aynı kural).
    const example = [
        form.data.service_number_prefix.trim().toUpperCase() || 'TS',
        ...(form.data.service_number_year === '1'
            ? [String(new Date().getFullYear())]
            : []),
        '184'.padStart(Number(form.data.service_number_digits) || 6, '0'),
    ].join('-');

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(update().url, { preserveScroll: true });
    };

    return (
        <>
            <Head title="Servis Ayarları" />

            <Page
                inset
                title="Servis Ayarları"
                description="Servis kaydının numarası ve akış kuralları."
            >
                <form
                    onSubmit={submit}
                    className="flex max-w-3xl flex-col gap-5 md:gap-6"
                >
                    <Section
                        title="Servis numarası"
                        description="Yeni kayıtlardan itibaren geçerli; verilmiş numaralar değişmez."
                    >
                        <div className="grid gap-4 md:grid-cols-3">
                            <FormField
                                label="Önek"
                                htmlFor="service_number_prefix"
                                error={form.errors.service_number_prefix}
                                hint="En çok 6 harf ya da rakam. Boşsa TS."
                            >
                                <Input
                                    id="service_number_prefix"
                                    maxLength={6}
                                    value={form.data.service_number_prefix}
                                    onChange={(event) =>
                                        form.setData(
                                            'service_number_prefix',
                                            event.target.value
                                                .toUpperCase()
                                                .replace(/[^A-Z0-9]/g, ''),
                                        )
                                    }
                                    placeholder="TS"
                                    className="font-mono uppercase"
                                />
                            </FormField>
                            <FormField
                                label="Yıl"
                                error={form.errors.service_number_year}
                                hint="Yıllı numarada sıra her yıl 1'den başlar."
                            >
                                <SelectInput
                                    value={form.data.service_number_year}
                                    onChange={(value) =>
                                        form.setData(
                                            'service_number_year',
                                            value,
                                        )
                                    }
                                    options={[
                                        {
                                            value: '1',
                                            label: 'Numarada yıl yazsın',
                                        },
                                        {
                                            value: '0',
                                            label: 'Yıl yazmasın (kesintisiz sıra)',
                                        },
                                    ]}
                                />
                            </FormField>
                            <FormField
                                label="Sıra hanesi"
                                error={form.errors.service_number_digits}
                            >
                                <SelectInput
                                    value={form.data.service_number_digits}
                                    onChange={(value) =>
                                        form.setData(
                                            'service_number_digits',
                                            value,
                                        )
                                    }
                                    options={['4', '5', '6', '7', '8'].map(
                                        (digits) => ({
                                            value: digits,
                                            label: `${digits} hane`,
                                        }),
                                    )}
                                />
                            </FormField>
                        </div>
                        <p className="mt-4 text-sm text-muted-foreground">
                            Örnek:{' '}
                            <span className="font-mono font-medium text-foreground">
                                {example}
                            </span>
                        </p>
                    </Section>

                    <Section title="Arıza tespiti" flush>
                        <label className="flex cursor-pointer items-center justify-between gap-4 px-4 py-3.5 md:px-5">
                            <span>
                                <span className="block text-sm font-medium">
                                    Tespit girilmeden “Hazır”a geçilmesin
                                </span>
                                <span className="block text-xs text-muted-foreground">
                                    Açıksa, arıza tespiti yazılmamış kayıt
                                    teslime hazırlanamaz.
                                </span>
                            </span>
                            <Switch
                                checked={form.data.require_diagnosis === '1'}
                                onCheckedChange={(checked) =>
                                    form.setData(
                                        'require_diagnosis',
                                        checked ? '1' : '0',
                                    )
                                }
                            />
                        </label>
                    </Section>

                    <FormActions processing={form.processing} />
                </form>

                <div className="flex max-w-3xl flex-col gap-5 empty:hidden md:gap-6">
                    <Slot
                        name="settings.service.sections"
                        extensions={extensions}
                    />
                </div>
            </Page>
        </>
    );
}

ServiceSettings.layout = {
    breadcrumbs: [
        { title: 'Servis Tanımları', href: overview() },
        { title: 'Servis Ayarları', href: edit() },
    ],
};
