import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { FormActions, Page, Section } from '@/components/panel/page';
import { Switch } from '@/components/ui/switch';
import { edit, update } from '@/routes/panel/settings/general/notifications';

type Kind =
    | 'notify_service_received'
    | 'notify_service_ready'
    | 'notify_service_delivered';

type Props = {
    /** Boş değer açık sayılır; kapalı "0". */
    settings: Record<Kind, string | null>;
};

const KINDS: { name: Kind; label: string; description: string }[] = [
    {
        name: 'notify_service_received',
        label: 'Servise alındı',
        description:
            'Kayıt açıldığında; servis numarası ve takip bağlantısıyla.',
    },
    {
        name: 'notify_service_ready',
        label: 'Cihaz hazır',
        description: 'Durum “Hazır” olduğunda; tutar ve kalan borçla.',
    },
    {
        name: 'notify_service_delivered',
        label: 'Teslim edildi',
        description: 'Teslimde; yapılan işlemlerin özetiyle.',
    },
];

/** Genel Ayarlar → Müşteri Bildirimleri. */
export default function NotificationSettings({ settings }: Props) {
    const form = useForm<Record<Kind, string>>({
        notify_service_received:
            settings.notify_service_received === '0' ? '0' : '1',
        notify_service_ready: settings.notify_service_ready === '0' ? '0' : '1',
        notify_service_delivered:
            settings.notify_service_delivered === '0' ? '0' : '1',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(update().url, { preserveScroll: true });
    };

    return (
        <>
            <Head title="Müşteri Bildirimleri" />

            <Page
                inset
                title="Müşteri Bildirimleri"
                description="Müşteriye e-posta gider (e-posta adresi kayıtlıysa). Her e-postada takip bağlantısı bulunur."
            >
                <form
                    onSubmit={submit}
                    className="flex max-w-3xl flex-col gap-5 md:gap-6"
                >
                    <Section title="E-postalar" flush>
                        <div className="divide-y">
                            {KINDS.map((kind) => (
                                <label
                                    key={kind.name}
                                    className="flex cursor-pointer items-center justify-between gap-4 px-4 py-3.5 md:px-5"
                                >
                                    <span>
                                        <span className="block text-sm font-medium">
                                            {kind.label}
                                        </span>
                                        <span className="block text-xs text-muted-foreground">
                                            {kind.description}
                                        </span>
                                    </span>
                                    <Switch
                                        checked={form.data[kind.name] === '1'}
                                        onCheckedChange={(checked) =>
                                            form.setData(
                                                kind.name,
                                                checked ? '1' : '0',
                                            )
                                        }
                                    />
                                </label>
                            ))}
                        </div>
                    </Section>

                    <FormActions processing={form.processing} />
                </form>
            </Page>
        </>
    );
}

NotificationSettings.layout = {
    breadcrumbs: [{ title: 'Müşteri Bildirimleri', href: edit() }],
};
