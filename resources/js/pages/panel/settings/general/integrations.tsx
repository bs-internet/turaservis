import { Head, router, useForm } from '@inertiajs/react';
import { ExternalLink, PlugZap, Settings2, Unplug } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { FormField, SelectInput } from '@/components/panel/form';
import { FormSheet } from '@/components/panel/form-sheet';
import { EmptyState, Page, Section } from '@/components/panel/page';
import PasswordInput from '@/components/password-input';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Switch } from '@/components/ui/switch';
import { formatDateTime } from '@/lib/format';
import {
    index,
    status,
    test,
    update,
} from '@/routes/panel/settings/general/integrations';
import type { Option } from '@/types';

type Field = {
    key: string;
    label: string;
    type: 'text' | 'secret' | 'url' | 'select' | 'toggle';
    required: boolean;
    help: string | null;
    options: Option[];
    default: string | boolean | null;
};

type Integration = {
    key: string;
    name: string;
    category: string;
    description: string | null;
    website: string | null;
    fields: Field[];
    /** Gizli alanların değeri hiç gelmez (boş). */
    values: Record<string, string | boolean | null>;
    /** Alanın kayıtlı bir değeri var mı (gizli alanlar için "kayıtlı"). */
    saved: Record<string, boolean>;
    configured: boolean;
    active: boolean;
    testable: boolean;
    updated_at: string | null;
    updated_by: string | null;
};

type Props = {
    integrations: Integration[];
};

function SettingsSheet({
    integration,
    onClose,
}: {
    integration: Integration;
    onClose: () => void;
}) {
    const form = useForm<{ config: Record<string, string | boolean> }>({
        config: Object.fromEntries(
            integration.fields.map((field) => {
                const value = integration.values[field.key];

                return [
                    field.key,
                    field.type === 'toggle'
                        ? value === true || value === '1'
                        : value === null || value === undefined
                          ? ''
                          : String(value),
                ];
            }),
        ),
    });

    const errors = form.errors as Record<string, string | undefined>;

    const set = (key: string, value: string | boolean) =>
        form.setData('config', { ...form.data.config, [key]: value });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(update(integration.key).url, {
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    return (
        <FormSheet
            title={integration.name}
            description="Gizli alanlar (şifre, anahtar) gösterilmez; boş bırakırsanız kayıtlı değer korunur."
            onSubmit={submit}
            onClose={onClose}
            processing={form.processing}
        >
            {integration.fields.map((field) => {
                const id = `integration-${field.key}`;
                const value = form.data.config[field.key];
                const error = errors[`config.${field.key}`];

                if (field.type === 'toggle') {
                    return (
                        <label
                            key={field.key}
                            className="flex cursor-pointer items-center justify-between gap-4 rounded-lg border p-3"
                        >
                            <span>
                                <span className="block text-sm font-medium">
                                    {field.label}
                                </span>
                                {field.help && (
                                    <span className="block text-xs text-muted-foreground">
                                        {field.help}
                                    </span>
                                )}
                            </span>
                            <Switch
                                checked={value === true}
                                onCheckedChange={(checked) =>
                                    set(field.key, checked)
                                }
                            />
                        </label>
                    );
                }

                return (
                    <FormField
                        key={field.key}
                        label={field.label}
                        htmlFor={id}
                        error={error}
                        required={
                            field.required &&
                            !(
                                field.type === 'secret' &&
                                integration.saved[field.key]
                            )
                        }
                        hint={
                            field.type === 'secret' &&
                            integration.saved[field.key]
                                ? 'Kayıtlı. Değiştirmek için yenisini yazın.'
                                : (field.help ?? undefined)
                        }
                    >
                        {field.type === 'select' ? (
                            <SelectInput
                                id={id}
                                value={String(value ?? '')}
                                onChange={(next) => set(field.key, next)}
                                options={field.options}
                                placeholder={
                                    field.required ? undefined : 'Seçin'
                                }
                            />
                        ) : field.type === 'secret' ? (
                            <PasswordInput
                                id={id}
                                value={String(value ?? '')}
                                onChange={(event) =>
                                    set(field.key, event.target.value)
                                }
                                autoComplete="new-password"
                                placeholder={
                                    integration.saved[field.key]
                                        ? '••••••••'
                                        : undefined
                                }
                            />
                        ) : (
                            <Input
                                id={id}
                                type={field.type === 'url' ? 'url' : 'text'}
                                value={String(value ?? '')}
                                onChange={(event) =>
                                    set(field.key, event.target.value)
                                }
                            />
                        )}
                    </FormField>
                );
            })}
        </FormSheet>
    );
}

/**
 * Genel Ayarlar → Entegrasyonlar. Liste kurulu modüllerden gelir
 * (App\Support\Integrations\IntegrationRegistry); ayarlar şifreli saklanır.
 */
export default function IntegrationsSettings({ integrations }: Props) {
    const [editing, setEditing] = useState<Integration | null>(null);
    const [busy, setBusy] = useState<string | null>(null);

    const categories = [...new Set(integrations.map((item) => item.category))];

    const toggle = (integration: Integration, active: boolean) =>
        router.patch(
            status(integration.key).url,
            { active },
            {
                preserveScroll: true,
                onStart: () => setBusy(integration.key),
                onFinish: () => setBusy(null),
            },
        );

    const runTest = (integration: Integration) =>
        router.post(
            test(integration.key).url,
            {},
            {
                preserveScroll: true,
                onStart: () => setBusy(integration.key),
                onFinish: () => setBusy(null),
            },
        );

    return (
        <>
            <Head title="Entegrasyonlar" />

            <Page
                inset
                title="Entegrasyonlar"
                description="Muhasebe, e-fatura, kargo gibi dış servislerle bağlantılar. Liste kurulu eklentilerden gelir."
                className="max-w-4xl"
            >
                {integrations.length === 0 ? (
                    <EmptyState
                        icon={Unplug}
                        title="Kurulu entegrasyon yok"
                        description="Dış servis bağlantısı getiren bir eklenti kurulduğunda ayarları burada görünür."
                    />
                ) : (
                    categories.map((category) => (
                        <Section key={category} title={category} flush>
                            <div className="flex flex-col divide-y">
                                {integrations
                                    .filter(
                                        (item) => item.category === category,
                                    )
                                    .map((integration) => (
                                        <div
                                            key={integration.key}
                                            className="flex flex-col gap-3 p-4 sm:flex-row sm:items-start sm:justify-between"
                                        >
                                            <div className="min-w-0 space-y-1">
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <span className="font-medium">
                                                        {integration.name}
                                                    </span>
                                                    {integration.active ? (
                                                        <Badge>Açık</Badge>
                                                    ) : integration.configured ? (
                                                        <Badge variant="secondary">
                                                            Kapalı
                                                        </Badge>
                                                    ) : (
                                                        <Badge variant="outline">
                                                            Ayar bekliyor
                                                        </Badge>
                                                    )}
                                                </div>
                                                {integration.description && (
                                                    <p className="text-sm text-muted-foreground">
                                                        {
                                                            integration.description
                                                        }
                                                    </p>
                                                )}
                                                <p className="flex flex-wrap gap-x-3 text-xs text-muted-foreground">
                                                    {integration.website && (
                                                        <a
                                                            href={
                                                                integration.website
                                                            }
                                                            target="_blank"
                                                            rel="noopener"
                                                            className="inline-flex items-center gap-1 hover:underline"
                                                        >
                                                            <ExternalLink className="size-3" />
                                                            Web sitesi
                                                        </a>
                                                    )}
                                                    {integration.updated_at && (
                                                        <span>
                                                            Son değişiklik:{' '}
                                                            {formatDateTime(
                                                                integration.updated_at,
                                                            )}
                                                            {integration.updated_by &&
                                                                ` · ${integration.updated_by}`}
                                                        </span>
                                                    )}
                                                </p>
                                            </div>
                                            <div className="flex shrink-0 items-center gap-2">
                                                {integration.testable && (
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        disabled={
                                                            busy ===
                                                                integration.key ||
                                                            !integration.configured
                                                        }
                                                        onClick={() =>
                                                            runTest(integration)
                                                        }
                                                    >
                                                        <PlugZap />
                                                        Sına
                                                    </Button>
                                                )}
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() =>
                                                        setEditing(integration)
                                                    }
                                                >
                                                    <Settings2 />
                                                    Ayarlar
                                                </Button>
                                                <Switch
                                                    checked={integration.active}
                                                    disabled={
                                                        busy ===
                                                            integration.key ||
                                                        (!integration.active &&
                                                            !integration.configured)
                                                    }
                                                    onCheckedChange={(
                                                        checked,
                                                    ) =>
                                                        toggle(
                                                            integration,
                                                            checked,
                                                        )
                                                    }
                                                    aria-label={`${integration.name} açık`}
                                                />
                                            </div>
                                        </div>
                                    ))}
                            </div>
                        </Section>
                    ))
                )}
            </Page>

            {editing && (
                <SettingsSheet
                    integration={editing}
                    onClose={() => setEditing(null)}
                />
            )}
        </>
    );
}

IntegrationsSettings.layout = {
    breadcrumbs: [{ title: 'Entegrasyonlar', href: index() }],
};
