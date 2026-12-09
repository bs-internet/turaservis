import { Head, useForm } from '@inertiajs/react';
import { Copy, KeyRound, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import {
    destroy,
    store,
} from '@/actions/App/Http/Controllers/Panel/Profile/ApiTokensController';
import { ConfirmDelete } from '@/components/confirm-delete';
import { FormField, SelectInput } from '@/components/panel/form';
import { FormSheet } from '@/components/panel/form-sheet';
import { EmptyState, InfoRow, Page, Section } from '@/components/panel/page';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type ApiToken = {
    id: string;
    name: string;
    write: boolean;
    last_used_at: string | null;
    expires_at: string | null;
    expired: boolean;
    created_at: string | null;
};

type ApiTokensProps = {
    tokens: ApiToken[];
    apiUrl: string;
    mcpUrl: string;
    enabled: boolean;
};

const ACCESS_OPTIONS = [
    { value: 'read', label: 'Yalnız okuma' },
    { value: 'write', label: 'Okuma ve yazma' },
];

const EXPIRES_OPTIONS = [
    { value: '30', label: '30 gün' },
    { value: '90', label: '90 gün' },
    { value: '365', label: '1 yıl' },
    { value: 'never', label: 'Süresiz' },
];

function formatDate(value: string | null): string {
    return value ? new Date(value).toLocaleString('tr-TR') : '-';
}

function copy(text: string, message: string) {
    void navigator.clipboard
        .writeText(text)
        .then(() => toast.success(message))
        .catch(() => toast.error('Kopyalanamadı.'));
}

export default function ApiTokens({
    tokens,
    apiUrl,
    mcpUrl,
    enabled,
}: ApiTokensProps) {
    const [creating, setCreating] = useState(false);
    const [plainText, setPlainText] = useState<string | null>(null);
    const form = useForm({ name: '', access: 'read', expires: '90' });

    const submit = () => {
        form.post(store().url, {
            preserveScroll: true,
            onSuccess: (page) => {
                const token = (page.flash as { apiToken?: string } | undefined)
                    ?.apiToken;

                setCreating(false);
                form.reset();
                setPlainText(token ?? null);
            },
        });
    };

    return (
        <>
            <Head title="API Anahtarları" />

            <Page
                inset
                title="API Anahtarları"
                description="Başka yazılımları ve yapay zekâ asistanlarını (MCP) Tura Servis'e bağlamak için."
                className="max-w-3xl"
                actions={
                    <Button
                        onClick={() => setCreating(true)}
                        disabled={!enabled}
                    >
                        <Plus />
                        Anahtar oluştur
                    </Button>
                }
            >
                {!enabled && (
                    <Section title="API kapalı">
                        <p className="text-sm text-muted-foreground">
                            Bu sunucuda API kapatılmış
                            (TURASERVIS_API_ENABLED=false). Anahtarlar çalışmaz.
                        </p>
                    </Section>
                )}

                {plainText && (
                    <Section
                        title="Yeni anahtarınız"
                        description="Şimdi kopyalayıp güvenli bir yere kaydedin; bu anahtar bir daha gösterilmez."
                    >
                        <div className="flex flex-col gap-3 sm:flex-row">
                            <Input
                                readOnly
                                value={plainText}
                                className="font-mono text-xs"
                                onFocus={(event) => event.target.select()}
                            />
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() =>
                                    copy(plainText, 'Anahtar kopyalandı.')
                                }
                            >
                                <Copy />
                                Kopyala
                            </Button>
                        </div>
                    </Section>
                )}

                <Section
                    title="Bağlantı bilgileri"
                    description="Anahtar, istekte Authorization: Bearer başlığıyla gönderilir."
                >
                    <dl>
                        <InfoRow label="REST API">
                            <button
                                type="button"
                                className="font-mono text-xs hover:underline"
                                onClick={() =>
                                    copy(apiUrl, 'API adresi kopyalandı.')
                                }
                            >
                                {apiUrl}
                            </button>
                        </InfoRow>
                        <InfoRow label="MCP sunucusu">
                            <button
                                type="button"
                                className="font-mono text-xs hover:underline"
                                onClick={() =>
                                    copy(mcpUrl, 'MCP adresi kopyalandı.')
                                }
                            >
                                {mcpUrl}
                            </button>
                        </InfoRow>
                    </dl>
                    <p className="mt-3 text-xs text-muted-foreground">
                        Anahtar sizin görevinizdeki izinlerle çalışır: panelde
                        yapamadığınızı API ile de yapamazsınız. Yalnız okuma
                        anahtarı hiçbir kaydı değiştiremez.
                    </p>
                </Section>

                {tokens.length === 0 ? (
                    <EmptyState
                        icon={KeyRound}
                        title="Henüz anahtar yok"
                        description="Bir yazılımı ya da yapay zekâ asistanını bağlamak için anahtar oluşturun."
                    />
                ) : (
                    <Section
                        title="Anahtarlarınız"
                        description={`${tokens.length} anahtar`}
                        flush
                    >
                        <ul className="divide-y">
                            {tokens.map((token) => (
                                <li
                                    key={token.id}
                                    className="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center md:px-5"
                                >
                                    <div className="min-w-0 flex-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <KeyRound className="size-4 text-muted-foreground" />
                                            <span className="text-sm font-medium">
                                                {token.name}
                                            </span>
                                            <Badge variant="secondary">
                                                {token.write
                                                    ? 'Okuma ve yazma'
                                                    : 'Yalnız okuma'}
                                            </Badge>
                                            {token.expired && (
                                                <Badge variant="destructive">
                                                    Süresi doldu
                                                </Badge>
                                            )}
                                        </div>
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            Oluşturuldu:{' '}
                                            {formatDate(token.created_at)} · Son
                                            kullanım:{' '}
                                            {formatDate(token.last_used_at)} ·
                                            Geçerlilik:{' '}
                                            {token.expires_at
                                                ? formatDate(token.expires_at)
                                                : 'Süresiz'}
                                        </p>
                                    </div>
                                    <ConfirmDelete
                                        action={destroy(token.id)}
                                        title="Anahtar silinsin mi?"
                                        description={`"${token.name}" anahtarıyla yapılan istekler hemen reddedilir. Bu işlem geri alınamaz.`}
                                    >
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                        >
                                            <Trash2 />
                                            Sil
                                        </Button>
                                    </ConfirmDelete>
                                </li>
                            ))}
                        </ul>
                    </Section>
                )}
            </Page>

            {creating && (
                <FormSheet
                    title="Anahtar oluştur"
                    description="Anahtarın düz metni yalnız bir kez gösterilir."
                    onSubmit={submit}
                    onClose={() => setCreating(false)}
                    processing={form.processing}
                    submitLabel="Oluştur"
                >
                    <FormField
                        label="Anahtar adı"
                        htmlFor="token-name"
                        error={form.errors.name}
                        hint="Nerede kullanacağınızı yazın (ör. Claude, muhasebe yazılımı)."
                        required
                    >
                        <Input
                            id="token-name"
                            value={form.data.name}
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                            maxLength={100}
                            autoFocus
                        />
                    </FormField>
                    <FormField
                        label="Yetki"
                        error={form.errors.access}
                        hint="Yalnız okuma anahtarı kayıtları görür ama değiştiremez."
                        required
                    >
                        <SelectInput
                            options={ACCESS_OPTIONS}
                            value={form.data.access}
                            onChange={(value) => form.setData('access', value)}
                        />
                    </FormField>
                    <FormField
                        label="Geçerlilik süresi"
                        error={form.errors.expires}
                        required
                    >
                        <SelectInput
                            options={EXPIRES_OPTIONS}
                            value={form.data.expires}
                            onChange={(value) => form.setData('expires', value)}
                        />
                    </FormField>
                </FormSheet>
            )}
        </>
    );
}
