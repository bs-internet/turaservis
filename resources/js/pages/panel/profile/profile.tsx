import { Form, Head, Link } from '@inertiajs/react';
import { Mail, X } from 'lucide-react';
import { useState } from 'react';
import ProfileController from '@/actions/App/Http/Controllers/Panel/Profile/ProfileController';
import InputError from '@/components/input-error';
import { FormField } from '@/components/panel/form';
import { FormActions, Page, Section } from '@/components/panel/page';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { usePanelAuth } from '@/hooks/use-panel-auth';
import { edit } from '@/routes/panel/profile';
import { send } from '@/routes/verification';

export default function Profile({
    mustVerifyEmail,
    status,
}: {
    mustVerifyEmail: boolean;
    status?: string;
}) {
    const { user } = usePanelAuth();
    const [emailDialogOpen, setEmailDialogOpen] = useState<boolean>(false);

    return (
        <>
            <Head title="Bilgilerim" />

            <Page
                inset
                title="Bilgilerim"
                description="Adınız ve giriş e-posta adresiniz."
            >
                <Form
                    {...ProfileController.update.form()}
                    options={{ preserveScroll: true }}
                    className="flex max-w-3xl flex-col gap-5 md:gap-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <Section title="Profil">
                                <div className="grid gap-4 md:grid-cols-2">
                                    <FormField
                                        label="Ad soyad"
                                        htmlFor="name"
                                        error={errors.name}
                                        required
                                    >
                                        <Input
                                            id="name"
                                            name="name"
                                            defaultValue={user?.name}
                                            required
                                            autoComplete="name"
                                        />
                                    </FormField>
                                    <FormField
                                        label="E-posta"
                                        htmlFor="email"
                                        hint={
                                            <Button
                                                type="button"
                                                variant="link"
                                                className="h-auto min-h-0 px-0 py-0 text-xs"
                                                onClick={() =>
                                                    setEmailDialogOpen(true)
                                                }
                                            >
                                                E-posta adresini değiştir
                                            </Button>
                                        }
                                    >
                                        <Input
                                            id="email"
                                            type="email"
                                            value={user?.email ?? ''}
                                            autoComplete="username"
                                            disabled
                                        />
                                    </FormField>
                                </div>

                                {mustVerifyEmail &&
                                    user?.email_verified_at === null && (
                                        <div className="mt-4 text-sm text-muted-foreground">
                                            E-posta adresiniz onaylanmamış.{' '}
                                            <Link
                                                href={send()}
                                                as="button"
                                                className="text-foreground underline underline-offset-4"
                                            >
                                                Onay e-postasını yeniden
                                                gönderin.
                                            </Link>
                                            {status ===
                                                'verification-link-sent' && (
                                                <div className="mt-2 font-medium text-emerald-700">
                                                    Yeni onay bağlantısı
                                                    gönderildi.
                                                </div>
                                            )}
                                        </div>
                                    )}
                            </Section>

                            <FormActions processing={processing} />
                        </>
                    )}
                </Form>
            </Page>

            <Dialog open={emailDialogOpen} onOpenChange={setEmailDialogOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>E-posta adresini değiştir</DialogTitle>
                        <DialogDescription>
                            E-posta adresinizi değiştirdiğinizde yeni adresinizi
                            tekrar doğrulamanız gerekir. Güvenliğiniz için tüm
                            cihazlardaki oturumlarınız kapatılır.
                        </DialogDescription>
                    </DialogHeader>

                    <Form
                        {...ProfileController.updateEmail.form()}
                        className="space-y-6"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="new_email">
                                        Yeni e-posta adresi
                                    </Label>
                                    <Input
                                        id="new_email"
                                        type="email"
                                        name="email"
                                        required
                                        autoComplete="email"
                                        placeholder="yeni@ornek.com"
                                    />
                                    <InputError message={errors.email} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="email_current_password">
                                        Mevcut şifre
                                    </Label>
                                    <PasswordInput
                                        id="email_current_password"
                                        name="current_password"
                                        required
                                        autoComplete="current-password"
                                        placeholder="Mevcut şifre"
                                    />
                                    <InputError
                                        message={errors.current_password}
                                    />
                                </div>

                                <DialogFooter>
                                    <DialogClose asChild>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            disabled={processing}
                                        >
                                            <X />
                                            Vazgeç
                                        </Button>
                                    </DialogClose>
                                    <Button type="submit" disabled={processing}>
                                        {processing ? <Spinner /> : <Mail />}
                                        E-postayı değiştir
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>
        </>
    );
}

Profile.layout = {
    breadcrumbs: [{ title: 'Bilgilerim', href: edit() }],
};
