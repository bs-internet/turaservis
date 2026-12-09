import { Head, useForm } from '@inertiajs/react';
import { LockKeyhole } from 'lucide-react';
import type { FormEvent } from 'react';
import { FormField } from '@/components/panel/form';
import { PoweredBy } from '@/components/powered-by';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { useBranding } from '@/hooks/use-branding';

type Props = {
    number: string;
};

/**
 * Takip sayfasının kilidi: kayıt fişindeki 6 haneli takip şifresi girilince
 * kayıt bu tarayıcıda açılır.
 */
export default function TrackingUnlock({ number }: Props) {
    const branding = useBranding();
    const form = useForm({ code: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        // İmzalı adres olduğu gibi (imza parametreleriyle) gönderilir.
        form.post(window.location.pathname + window.location.search, {
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title={`Servis takibi · ${number}`}>
                <meta name="robots" content="noindex, nofollow" />
            </Head>

            <div className="flex min-h-svh items-center justify-center bg-muted/40 px-4 py-8">
                <div className="flex w-full max-w-sm flex-col gap-6">
                    <img
                        src={branding.logo}
                        alt={branding.name}
                        className="mx-auto max-h-12 max-w-48 object-contain dark:hidden"
                    />
                    <img
                        src={branding.logo_dark}
                        alt={branding.name}
                        className="mx-auto hidden max-h-12 max-w-48 object-contain dark:block"
                    />

                    <form
                        onSubmit={submit}
                        className="flex flex-col gap-4 rounded-xl border bg-card p-6"
                    >
                        <div className="flex flex-col items-center gap-2 text-center">
                            <span className="flex size-10 items-center justify-center rounded-full bg-muted">
                                <LockKeyhole className="size-5" />
                            </span>
                            <h1 className="font-semibold">
                                Servis takibi · {number}
                            </h1>
                            <p className="text-sm text-muted-foreground">
                                Kayıt fişinizdeki takip şifresini girin.
                            </p>
                        </div>
                        <FormField
                            label="Takip şifresi"
                            htmlFor="code"
                            error={form.errors.code}
                        >
                            <Input
                                id="code"
                                value={form.data.code}
                                onChange={(event) =>
                                    form.setData('code', event.target.value)
                                }
                                inputMode="numeric"
                                autoComplete="one-time-code"
                                maxLength={10}
                                className="text-center font-mono text-lg tracking-widest"
                                autoFocus
                            />
                        </FormField>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing && <Spinner />}
                            Görüntüle
                        </Button>
                    </form>

                    <PoweredBy className="text-center" />
                </div>
            </div>
        </>
    );
}
