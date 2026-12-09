import { Head, useForm } from '@inertiajs/react';
import { ChevronRight, CircleDollarSign } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { FormField, SelectInput } from '@/components/panel/form';
import { DeleteSection, FormSheet } from '@/components/panel/form-sheet';
import { InfoRow, Section } from '@/components/panel/page';
import { ServiceTotalsCard } from '@/components/service/record-cards';
import { ServiceRecordShell } from '@/components/service/record-shell';
import type { ServiceRecordPageProps } from '@/components/service/record-shell';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDateTime } from '@/lib/format';
import { formatMinor, minorToInput } from '@/lib/money';
import { index } from '@/routes/panel/service';
import {
    destroy as destroyPayment,
    store as storePayment,
} from '@/routes/panel/service/payments';
import type { Option, ServicePayment } from '@/types';

type Props = ServiceRecordPageProps & {
    /** Tahsilat girilemiyorsa nedeni (yalnız teslime hazır ve teslim edilmiş kayıtta girilir). */
    paymentBlocker: string | null;
};

function NewPaymentSheet({
    recordId,
    balance,
    methods,
    onClose,
}: {
    recordId: string;
    balance: number;
    methods: Option[];
    onClose: () => void;
}) {
    const form = useForm({
        amount: balance > 0 ? minorToInput(balance) : '',
        method: methods[0]?.value ?? 'cash',
        note: '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(storePayment(recordId).url, {
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    return (
        <FormSheet
            title="Tahsilat"
            description="Alınan ödemeyi kaydedin. Bu bir fatura değildir."
            onSubmit={submit}
            onClose={onClose}
            processing={form.processing}
            submitLabel="Tahsilatı kaydet"
            submitIcon={<CircleDollarSign />}
        >
            <FormField
                label="Tutar"
                htmlFor="amount"
                error={form.errors.amount}
                required
            >
                <Input
                    id="amount"
                    inputMode="decimal"
                    value={form.data.amount}
                    onChange={(event) =>
                        form.setData('amount', event.target.value)
                    }
                    autoFocus
                />
            </FormField>
            <FormField label="Ödeme yöntemi" error={form.errors.method}>
                <SelectInput
                    value={form.data.method}
                    onChange={(value) => form.setData('method', value)}
                    options={methods}
                />
            </FormField>
            <FormField
                label="Not"
                htmlFor="payment_note"
                error={form.errors.note}
            >
                <Input
                    id="payment_note"
                    value={form.data.note}
                    onChange={(event) =>
                        form.setData('note', event.target.value)
                    }
                />
            </FormField>
        </FormSheet>
    );
}

/**
 * Kayıtlı tahsilat: değiştirilmez; yanlışsa silinip yeniden girilir.
 * Kapanmış (teslim / iptal) kayıtta silinemez.
 */
function PaymentSheet({
    recordId,
    payment,
    closed,
    onClose,
}: {
    recordId: string;
    payment: ServicePayment;
    closed: boolean;
    onClose: () => void;
}) {
    return (
        <FormSheet
            title="Tahsilat"
            description={
                closed
                    ? 'Servis kapandığı için tahsilat değiştirilemez ve silinemez.'
                    : 'Kayıtlı tahsilat değiştirilmez; yanlış girildiyse silip yeniden girin.'
            }
            onClose={onClose}
            danger={
                !closed && (
                    <DeleteSection
                        action={destroyPayment({
                            record: recordId,
                            payment: payment.id,
                        })}
                        title="Tahsilatı sil"
                        confirmTitle="Tahsilat silinsin mi?"
                        description={`${formatMinor(payment.amount)} tutarındaki tahsilat silinir; kalan borç yeniden hesaplanır.`}
                    />
                )
            }
        >
            <dl>
                <InfoRow label="Tutar">{formatMinor(payment.amount)}</InfoRow>
                <InfoRow label="Yöntem">{payment.method_label}</InfoRow>
                <InfoRow label="Tarih">
                    {formatDateTime(payment.paid_at)}
                </InfoRow>
                <InfoRow label="Alan">{payment.received_by}</InfoRow>
                <InfoRow label="Not">{payment.note}</InfoRow>
            </dl>
        </FormSheet>
    );
}

type OpenSheet =
    | { kind: 'new-payment' }
    | { kind: 'payment'; payment: ServicePayment }
    | null;

/**
 * Servis kaydı · Ödemeler sekmesi: tahsilat yalnız teslime hazır (ve teslim
 * edilmiş) kayıtta girilir; iş sürerken sekme görünmez.
 */
export default function ServicePayments({
    record: { data: record },
    paymentBlocker,
    ...shell
}: Props) {
    const [sheet, setSheet] = useState<OpenSheet>(null);
    const close = () => setSheet(null);
    const methods: Option[] = shell.paymentMethods;

    return (
        <>
            <Head title={`${record.number} · Ödemeler`} />

            <ServiceRecordShell record={record} {...shell}>
                <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
                    <div className="flex min-w-0 flex-col gap-6">
                        <Section
                            title="Tahsilatlar"
                            actions={
                                paymentBlocker === null && (
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            setSheet({ kind: 'new-payment' })
                                        }
                                    >
                                        <CircleDollarSign />
                                        Tahsilat
                                    </Button>
                                )
                            }
                        >
                            {record.payments.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Tahsilat yok.
                                </p>
                            ) : (
                                <ul className="-mx-2 divide-y">
                                    {record.payments.map((payment) => (
                                        <li key={payment.id}>
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    setSheet({
                                                        kind: 'payment',
                                                        payment,
                                                    })
                                                }
                                                className="flex w-full items-center justify-between gap-3 rounded-md px-2 py-2 text-left hover:bg-muted/50"
                                            >
                                                <div className="min-w-0 text-sm">
                                                    <div className="font-medium tabular-nums">
                                                        {formatMinor(
                                                            payment.amount,
                                                        )}{' '}
                                                        <span className="font-normal text-muted-foreground">
                                                            ·{' '}
                                                            {
                                                                payment.method_label
                                                            }
                                                        </span>
                                                    </div>
                                                    <div className="text-xs text-muted-foreground">
                                                        {formatDateTime(
                                                            payment.paid_at,
                                                        )}
                                                        {payment.received_by &&
                                                            ` · ${payment.received_by}`}
                                                        {payment.note &&
                                                            ` · ${payment.note}`}
                                                    </div>
                                                </div>
                                                <ChevronRight className="size-4 shrink-0 text-muted-foreground" />
                                            </button>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </Section>
                        {paymentBlocker !== null && (
                            <p className="rounded-lg bg-muted/50 p-3 text-sm text-muted-foreground">
                                {paymentBlocker}
                            </p>
                        )}
                    </div>

                    <aside className="flex flex-col gap-6">
                        <ServiceTotalsCard record={record} />
                    </aside>
                </div>
            </ServiceRecordShell>

            {sheet?.kind === 'new-payment' && (
                <NewPaymentSheet
                    recordId={record.id}
                    balance={record.balance}
                    methods={methods}
                    onClose={close}
                />
            )}
            {sheet?.kind === 'payment' && (
                <PaymentSheet
                    recordId={record.id}
                    payment={sheet.payment}
                    closed={record.is_closed === true}
                    onClose={close}
                />
            )}
        </>
    );
}

ServicePayments.layout = {
    breadcrumbs: [{ title: 'Servisler', href: index() }],
};
