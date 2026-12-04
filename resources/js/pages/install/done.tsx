import { Head } from '@inertiajs/react';
import { CircleCheck, LogIn } from 'lucide-react';

import { InstallShell } from '@/components/install-shell';
import { Button } from '@/components/ui/button';

type Props = {
    admin_email: string;
    login_url: string;
    sample_data: boolean;
};

export default function InstallDone({
    admin_email,
    login_url,
    sample_data,
}: Props) {
    return (
        <>
            <Head title={'Kurulum tamamlandı'} />

            <InstallShell step={4}>
                <div className="flex flex-col gap-6">
                    <div className="flex flex-col items-center gap-3 text-center">
                        <CircleCheck className="size-10 text-emerald-600" />
                        <h2 className="text-lg font-semibold">
                            {'Kurulum tamamlandı'}
                        </h2>
                        <p className="text-sm text-muted-foreground">
                            {admin_email} adresi ve belirlediğiniz şifreyle
                            panele giriş yapabilirsiniz.
                        </p>
                    </div>

                    <div className="flex flex-col gap-2 rounded-lg bg-muted/60 p-4 text-sm">
                        <p className="font-medium">{'Sıradaki adımlar'}</p>
                        <ul className="list-disc space-y-1 pl-5 text-muted-foreground">
                            <li>
                                {
                                    'Logo, telefon ve adres bilgilerini girin: Ayarlar → Genel Ayarlar (fişte ve takip sayfasında görünür).'
                                }
                            </li>
                            <li>
                                {
                                    'Cihaz kategorilerini ve markaları tanımlayın: Ayarlar → Servis Tanımları.'
                                }
                            </li>
                            <li>
                                {
                                    'Sunucunuzda zamanlanmış görev (cron) tanımlayın: * * * * * php artisan schedule:run'
                                }
                            </li>
                            {sample_data && (
                                <li>
                                    {
                                        'Örnek müşteriler ve servis kayıtları eklendi; denemek için Servisler ekranına bakın.'
                                    }
                                </li>
                            )}
                        </ul>
                    </div>

                    <Button asChild className="self-center">
                        <a href={login_url}>
                            <LogIn />
                            {'Giriş yap'}
                        </a>
                    </Button>
                </div>
            </InstallShell>
        </>
    );
}
