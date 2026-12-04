import { Form, Head } from '@inertiajs/react';
import { ShieldCheck, ShieldOff, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import SecurityController from '@/actions/App/Http/Controllers/Panel/Profile/SecurityController';
import InputError from '@/components/input-error';
import { FormActions, Page, Section } from '@/components/panel/page';
import PasswordInput from '@/components/password-input';
import TwoFactorRecoveryCodes from '@/components/two-factor-recovery-codes';
import TwoFactorSetupModal from '@/components/two-factor-setup-modal';
import {
    AlertDialog,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    AlertDialogTrigger,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { useTwoFactorAuth } from '@/hooks/use-two-factor-auth';
import { security } from '@/routes/panel/profile';
import { disable, enable } from '@/routes/two-factor';

type Props = {
    canManageTwoFactor?: boolean;
    requiresConfirmation?: boolean;
    twoFactorEnabled?: boolean;
};

export default function Security({
    canManageTwoFactor = false,
    requiresConfirmation = false,
    twoFactorEnabled = false,
}: Props) {
    const passwordInput = useRef<HTMLInputElement>(null);
    const currentPasswordInput = useRef<HTMLInputElement>(null);

    const {
        qrCodeSvg,
        hasSetupData,
        manualSetupKey,
        clearSetupData,
        clearTwoFactorAuthData,
        fetchSetupData,
        recoveryCodesList,
        fetchRecoveryCodes,
        errors,
    } = useTwoFactorAuth();
    const [showSetupModal, setShowSetupModal] = useState<boolean>(false);
    const [showDisableModal, setShowDisableModal] = useState<boolean>(false);
    const prevTwoFactorEnabled = useRef(twoFactorEnabled);

    useEffect(() => {
        if (prevTwoFactorEnabled.current && !twoFactorEnabled) {
            clearTwoFactorAuthData();
        }

        prevTwoFactorEnabled.current = twoFactorEnabled;
    }, [twoFactorEnabled, clearTwoFactorAuthData]);

    return (
        <>
            <Head title="Güvenlik" />

            <Page
                inset
                title="Güvenlik"
                description="Giriş şifreniz ve iki aşamalı doğrulama."
                className="max-w-3xl"
            >
                <Form
                    {...SecurityController.update.form()}
                    options={{
                        preserveScroll: true,
                    }}
                    resetOnError={[
                        'password',
                        'password_confirmation',
                        'current_password',
                    ]}
                    resetOnSuccess
                    onError={(errors) => {
                        if (errors.password) {
                            passwordInput.current?.focus();
                        }

                        if (errors.current_password) {
                            currentPasswordInput.current?.focus();
                        }
                    }}
                    className="flex flex-col gap-5 md:gap-6"
                >
                    {({ errors, processing }) => (
                        <>
                            <Section
                                title="Şifre"
                                description="Güçlü ve başka yerde kullanmadığınız bir şifre seçin."
                            >
                                <div className="grid max-w-md gap-4">
                                    <div className="grid gap-2">
                                        <Label htmlFor="current_password">
                                            Mevcut şifre
                                        </Label>

                                        <PasswordInput
                                            id="current_password"
                                            ref={currentPasswordInput}
                                            name="current_password"
                                            className="mt-1 block w-full"
                                            autoComplete="current-password"
                                            placeholder="Mevcut şifre"
                                        />

                                        <InputError
                                            message={errors.current_password}
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="password">
                                            Yeni şifre
                                        </Label>

                                        <PasswordInput
                                            id="password"
                                            ref={passwordInput}
                                            name="password"
                                            className="mt-1 block w-full"
                                            autoComplete="new-password"
                                            placeholder="Yeni şifre"
                                        />

                                        <InputError message={errors.password} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="password_confirmation">
                                            Yeni şifre tekrar
                                        </Label>

                                        <PasswordInput
                                            id="password_confirmation"
                                            name="password_confirmation"
                                            className="mt-1 block w-full"
                                            autoComplete="new-password"
                                            placeholder="Yeni şifre tekrar"
                                        />

                                        <InputError
                                            message={
                                                errors.password_confirmation
                                            }
                                        />
                                    </div>
                                </div>
                            </Section>
                            <FormActions
                                processing={processing}
                                submitLabel="Şifreyi kaydet"
                            />
                        </>
                    )}
                </Form>

                {canManageTwoFactor && (
                    <Section
                        title="İki aşamalı doğrulama"
                        description="Girişte şifreye ek olarak doğrulama uygulamanızdaki kod istenir."
                    >
                        {twoFactorEnabled ? (
                            <div className="flex flex-col items-start justify-start space-y-4">
                                <p className="text-sm text-muted-foreground">
                                    Giriş sırasında doğrulama uygulamanızdan
                                    alacağınız tek kullanımlık kod istenir.
                                </p>

                                <AlertDialog
                                    open={showDisableModal}
                                    onOpenChange={setShowDisableModal}
                                >
                                    <AlertDialogTrigger asChild>
                                        <Button variant="destructive">
                                            <ShieldOff />
                                            2FA kapat
                                        </Button>
                                    </AlertDialogTrigger>
                                    <AlertDialogContent>
                                        <AlertDialogHeader>
                                            <AlertDialogTitle>
                                                İki aşamalı doğrulama kapatılsın
                                                mı?
                                            </AlertDialogTitle>
                                            <AlertDialogDescription>
                                                Bu işlem hesabınızdan girişte
                                                doğrulama kodu istemeyi
                                                kaldırır. Şifre doğrulama
                                                süreniz dolduysa sistem sizi
                                                doğrulama sayfasına
                                                yönlendirebilir.
                                            </AlertDialogDescription>
                                        </AlertDialogHeader>
                                        <Form
                                            {...disable.form()}
                                            onSuccess={() =>
                                                setShowDisableModal(false)
                                            }
                                        >
                                            {({ processing }) => (
                                                <AlertDialogFooter>
                                                    <AlertDialogCancel
                                                        disabled={processing}
                                                    >
                                                        <X />
                                                        Vazgeç
                                                    </AlertDialogCancel>
                                                    <Button
                                                        variant="destructive"
                                                        type="submit"
                                                        disabled={processing}
                                                    >
                                                        <ShieldOff />
                                                        2FA kapat
                                                    </Button>
                                                </AlertDialogFooter>
                                            )}
                                        </Form>
                                    </AlertDialogContent>
                                </AlertDialog>

                                <TwoFactorRecoveryCodes
                                    recoveryCodesList={recoveryCodesList}
                                    fetchRecoveryCodes={fetchRecoveryCodes}
                                    errors={errors}
                                />
                            </div>
                        ) : (
                            <div className="flex flex-col items-start justify-start space-y-4">
                                <p className="text-sm text-muted-foreground">
                                    İki aşamalı doğrulamayı açtığınızda giriş
                                    sırasında doğrulama uygulamanızdaki kodu
                                    girmeniz gerekir.
                                </p>

                                <div>
                                    {hasSetupData ? (
                                        <Button
                                            onClick={() =>
                                                setShowSetupModal(true)
                                            }
                                        >
                                            <ShieldCheck />
                                            Kuruluma devam et
                                        </Button>
                                    ) : (
                                        <Form
                                            {...enable.form()}
                                            onSuccess={() =>
                                                setShowSetupModal(true)
                                            }
                                        >
                                            {({ processing }) => (
                                                <Button
                                                    type="submit"
                                                    disabled={processing}
                                                >
                                                    <ShieldCheck />
                                                    2FA aç
                                                </Button>
                                            )}
                                        </Form>
                                    )}
                                </div>
                            </div>
                        )}

                        <TwoFactorSetupModal
                            isOpen={showSetupModal}
                            onClose={() => setShowSetupModal(false)}
                            requiresConfirmation={requiresConfirmation}
                            twoFactorEnabled={twoFactorEnabled}
                            qrCodeSvg={qrCodeSvg}
                            manualSetupKey={manualSetupKey}
                            clearSetupData={clearSetupData}
                            fetchSetupData={fetchSetupData}
                            errors={errors}
                        />
                    </Section>
                )}
            </Page>
        </>
    );
}

Security.layout = {
    breadcrumbs: [
        {
            title: 'Güvenlik',
            href: security(),
        },
    ],
};
