import { Head, useForm } from '@inertiajs/react';
import { CircleCheck, Pencil } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import {
    CustomFieldInputs,
    CustomFieldList,
} from '@/components/panel/custom-fields';
import { FormField } from '@/components/panel/form';
import { FormSheet } from '@/components/panel/form-sheet';
import { InfoRow, Section } from '@/components/panel/page';
import { AccessoryList } from '@/components/service/accessory-list';
import { CargoFields, CargoLine } from '@/components/service/cargo-fields';
import { DiagnosisSection } from '@/components/service/diagnosis-section';
import { FaultPicker } from '@/components/service/fault-picker';
import type { FaultOption } from '@/components/service/fault-picker';
import {
    ServiceCustomerCard,
    ServiceTotalsCard,
} from '@/components/service/record-cards';
import { ServiceRecordShell } from '@/components/service/record-shell';
import type { ServiceRecordPageProps } from '@/components/service/record-shell';
import { ServicePhotos } from '@/components/service/service-photos';
import type { ServicePhoto } from '@/components/service/service-photos';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { Slot } from '@/lib/extensions';
import { formatDateTime } from '@/lib/format';
import { index, update } from '@/routes/panel/service';
import type {
    CarrierOption,
    CustomFieldDefinition,
    CustomFieldDisplay,
    CustomFieldValues,
    ServiceRecordDetail,
} from '@/types';

function IntakeSheet({
    record,
    accessoryOptions,
    faultOptions,
    damageOptions,
    customFields,
    customFieldValues,
    carriers,
    onClose,
}: {
    record: ServiceRecordDetail;
    carriers: CarrierOption[];
    accessoryOptions: string[];
    faultOptions: FaultOption[];
    damageOptions: FaultOption[];
    customFields: CustomFieldDefinition[];
    customFieldValues: CustomFieldValues;
    onClose: () => void;
}) {
    // Kayıttaki firma artık pasif / silinmişse yine listede görünür.
    const carrierOptions =
        record.arrival?.carrier_id &&
        !carriers.some((carrier) => carrier.id === record.arrival?.carrier_id)
            ? [
                  ...carriers,
                  {
                      id: record.arrival.carrier_id,
                      name: record.arrival.carrier ?? '',
                      tracking_url: null,
                  },
              ]
            : carriers;
    const form = useForm({
        complaint: record.complaint,
        faults: record.faults,
        damages: record.damages,
        dropoff_name: record.dropoff?.name ?? '',
        dropoff_phone: record.dropoff?.phone_display ?? '',
        dropoff_relation: record.dropoff?.relation ?? '',
        arrived_by_cargo: record.arrival != null,
        arrival_carrier_id: record.arrival?.carrier_id ?? '',
        arrival_tracking_number: record.arrival?.tracking_number ?? '',
        custom_fields: { ...customFieldValues } as CustomFieldValues,
        accessories: record.accessories ?? [],
        intake_note: record.intake_note ?? '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.patch(update(record.id).url, {
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    return (
        <FormSheet
            title="Kayıt bilgileri"
            description="Arıza, aksesuarlar ve kayıt notu fişte ve takip sayfasında görünür."
            onSubmit={submit}
            onClose={onClose}
            processing={form.processing}
        >
            <FormField
                label="Tanımlı arızalar"
                error={
                    form.errors.faults ??
                    Object.entries(
                        form.errors as Record<string, string | undefined>,
                    ).find(([key]) => key.startsWith('faults.'))?.[1]
                }
            >
                <FaultPicker
                    value={form.data.faults}
                    onChange={(next) => form.setData('faults', next)}
                    options={faultOptions}
                    categoryId={record.equipment?.category_id}
                />
            </FormField>
            <FormField
                label="Müşterinin anlatımı"
                htmlFor="complaint"
                error={form.errors.complaint}
                required={form.data.faults.length === 0}
            >
                <Textarea
                    id="complaint"
                    rows={4}
                    value={form.data.complaint}
                    onChange={(event) =>
                        form.setData('complaint', event.target.value)
                    }
                />
            </FormField>
            <FormField
                label="Aksesuarlar"
                error={
                    form.errors.accessories ??
                    Object.entries(
                        form.errors as Record<string, string | undefined>,
                    ).find(([key]) => key.startsWith('accessories.'))?.[1]
                }
            >
                <AccessoryList
                    value={form.data.accessories}
                    onChange={(next) => form.setData('accessories', next)}
                    options={accessoryOptions}
                />
            </FormField>
            <FormField
                label="Cihazın hâli (hasarlar)"
                error={
                    form.errors.damages ??
                    Object.entries(
                        form.errors as Record<string, string | undefined>,
                    ).find(([key]) => key.startsWith('damages.'))?.[1]
                }
            >
                <FaultPicker
                    value={form.data.damages}
                    onChange={(next) => form.setData('damages', next)}
                    options={damageOptions}
                    categoryId={record.equipment?.category_id}
                    emptyText="Tanımlı hasar yok."
                />
            </FormField>
            <label className="flex cursor-pointer items-center gap-2.5 text-sm">
                <Checkbox
                    checked={form.data.arrived_by_cargo}
                    onCheckedChange={(value) =>
                        form.setData('arrived_by_cargo', value === true)
                    }
                />
                Cihaz kargoyla geldi
            </label>
            {form.data.arrived_by_cargo && (
                <CargoFields
                    idPrefix="arrival"
                    carriers={carrierOptions}
                    carrierId={form.data.arrival_carrier_id}
                    trackingNumber={form.data.arrival_tracking_number}
                    onCarrierChange={(value) =>
                        form.setData('arrival_carrier_id', value)
                    }
                    onTrackingNumberChange={(value) =>
                        form.setData('arrival_tracking_number', value)
                    }
                    errors={{
                        carrier: form.errors.arrival_carrier_id,
                        tracking_number: form.errors.arrival_tracking_number,
                    }}
                />
            )}
            <div
                className="grid gap-4 sm:grid-cols-3"
                hidden={form.data.arrived_by_cargo}
            >
                <FormField
                    label="Getiren"
                    htmlFor="dropoff_name"
                    error={form.errors.dropoff_name}
                    hint="Müşteri dışında biri getirdiyse."
                    className="sm:col-span-3"
                >
                    <Input
                        id="dropoff_name"
                        value={form.data.dropoff_name}
                        onChange={(event) =>
                            form.setData('dropoff_name', event.target.value)
                        }
                    />
                </FormField>
                {form.data.dropoff_name.trim() !== '' && (
                    <>
                        <FormField
                            label="Telefon"
                            htmlFor="dropoff_phone"
                            error={form.errors.dropoff_phone}
                            className="sm:col-span-2"
                        >
                            <Input
                                id="dropoff_phone"
                                type="tel"
                                value={form.data.dropoff_phone}
                                onChange={(event) =>
                                    form.setData(
                                        'dropoff_phone',
                                        event.target.value,
                                    )
                                }
                            />
                        </FormField>
                        <FormField
                            label="Yakınlığı"
                            htmlFor="dropoff_relation"
                            error={form.errors.dropoff_relation}
                        >
                            <Input
                                id="dropoff_relation"
                                value={form.data.dropoff_relation}
                                onChange={(event) =>
                                    form.setData(
                                        'dropoff_relation',
                                        event.target.value,
                                    )
                                }
                            />
                        </FormField>
                    </>
                )}
            </div>
            <CustomFieldInputs
                fields={customFields}
                values={form.data.custom_fields}
                onChange={(next) => form.setData('custom_fields', next)}
                errors={form.errors}
                categoryId={record.equipment?.category_id}
                className="md:grid-cols-1"
            />
            <FormField
                label="Kayıt notu"
                htmlFor="intake_note"
                error={form.errors.intake_note}
            >
                <Textarea
                    id="intake_note"
                    rows={3}
                    value={form.data.intake_note}
                    onChange={(event) =>
                        form.setData('intake_note', event.target.value)
                    }
                />
            </FormField>
        </FormSheet>
    );
}

/** Servis kaydı · Genel sekmesi: kabul bilgileri, teslim, müşteri ve özet. */
export default function ServiceShow({
    record: { data: record },
    photos,
    photoLimit,
    accessoryOptions,
    faultOptions,
    damageOptions,
    customFields,
    customFieldValues,
    customFieldDisplay,
    diagnosisBlocker,
    editBlocker,
    deliveryCheck,
    ...shell
}: ServiceRecordPageProps & {
    photos: ServicePhoto[];
    photoLimit: number;
    accessoryOptions: string[];
    faultOptions: FaultOption[];
    damageOptions: FaultOption[];
    /** Servis kaydının özel alanları: tanımlar, değerler ve dolu olanlar. */
    customFields: CustomFieldDefinition[];
    customFieldValues: CustomFieldValues;
    customFieldDisplay: CustomFieldDisplay[];
    /** Tespit girilemiyorsa nedeni (işleme alınmamış / kapanmış kayıt). */
    diagnosisBlocker: string | null;
    /** Kayıt bilgileri düzenlenemiyorsa nedeni ("Hazır" / kapanmış kayıt). */
    editBlocker: string | null;
    /** Son teslim öncesi kontrol ("Hazır"a geçerken işaretlenen maddeler). */
    deliveryCheck: {
        items: string[];
        note: string | null;
        user: string | null;
        created_at: string | null;
    } | null;
}) {
    const [editing, setEditing] = useState(false);

    return (
        <>
            <Head title={record.number} />

            <ServiceRecordShell record={record} {...shell}>
                <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
                    <div className="flex min-w-0 flex-col gap-6">
                        <Section
                            title="Kayıt"
                            actions={
                                editBlocker === null && (
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        onClick={() => setEditing(true)}
                                    >
                                        <Pencil />
                                        Düzenle
                                    </Button>
                                )
                            }
                        >
                            {record.faults.length > 0 && (
                                <div className="mb-2 flex flex-wrap gap-1.5">
                                    {record.faults.map((fault) => (
                                        <span
                                            key={fault}
                                            className="rounded-full border bg-muted/50 px-2.5 py-0.5 text-sm font-medium"
                                        >
                                            {fault}
                                        </span>
                                    ))}
                                </div>
                            )}
                            {record.complaint && (
                                <p className="text-sm whitespace-pre-line">
                                    {record.complaint}
                                </p>
                            )}
                            {record.intake_note && (
                                <p className="mt-3 rounded-lg bg-muted/50 p-3 text-sm whitespace-pre-line text-muted-foreground">
                                    {record.intake_note}
                                </p>
                            )}
                            <dl className="mt-3 grid gap-x-8 sm:grid-cols-2">
                                <InfoRow label="Aksesuarlar">
                                    {record.accessories?.join(', ')}
                                </InfoRow>
                                {record.damages.length > 0 && (
                                    <InfoRow label="Kabuldeki hasar">
                                        {record.damages.join(', ')}
                                    </InfoRow>
                                )}
                                {record.arrival && (
                                    <InfoRow label="Geliş">
                                        <span className="block">
                                            Kargoyla geldi
                                        </span>
                                        {(record.arrival.carrier ||
                                            record.arrival.tracking_number) && (
                                            <CargoLine cargo={record.arrival} />
                                        )}
                                    </InfoRow>
                                )}
                                {record.dropoff && (
                                    <InfoRow label="Getiren">
                                        {[
                                            record.dropoff.name +
                                                (record.dropoff.relation
                                                    ? ` (${record.dropoff.relation})`
                                                    : ''),
                                            record.dropoff.phone_display,
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </InfoRow>
                                )}
                                <InfoRow label="Kayıt">
                                    {formatDateTime(record.received_at)}
                                </InfoRow>
                                <InfoRow label="Kaydı açan">
                                    {record.received_by}
                                </InfoRow>
                                <InfoRow label="Takip şifresi">
                                    <span className="font-mono">
                                        {record.tracking_code}
                                    </span>
                                </InfoRow>
                                {record.cancelled_at && (
                                    <InfoRow label="İptal nedeni">
                                        {record.cancel_reason}
                                    </InfoRow>
                                )}
                            </dl>
                            {customFieldDisplay.length > 0 && (
                                <div className="mt-2 border-t pt-2">
                                    <CustomFieldList
                                        items={customFieldDisplay}
                                    />
                                </div>
                            )}
                        </Section>

                        <DiagnosisSection
                            recordId={record.id}
                            diagnoses={record.diagnoses ?? []}
                            blocker={diagnosisBlocker}
                        />

                        {deliveryCheck && (
                            <Section
                                title="Teslim öncesi kontrol"
                                description={[
                                    deliveryCheck.user,
                                    deliveryCheck.created_at &&
                                        formatDateTime(
                                            deliveryCheck.created_at,
                                        ),
                                ]
                                    .filter(Boolean)
                                    .join(' · ')}
                            >
                                <ul className="grid gap-1.5 sm:grid-cols-2">
                                    {deliveryCheck.items.map((item) => (
                                        <li
                                            key={item}
                                            className="flex items-start gap-2 text-sm"
                                        >
                                            <CircleCheck className="mt-0.5 size-4 shrink-0 text-primary" />
                                            {item}
                                        </li>
                                    ))}
                                </ul>
                                {deliveryCheck.note && (
                                    <p className="mt-3 rounded-lg bg-muted/50 p-3 text-sm whitespace-pre-line text-muted-foreground">
                                        {deliveryCheck.note}
                                    </p>
                                )}
                            </Section>
                        )}

                        {record.delivery && (
                            <Section title="Teslim">
                                <dl className="grid gap-x-8 sm:grid-cols-2">
                                    {record.delivery.cargo && (
                                        <InfoRow label="Kargoyla gönderildi">
                                            <CargoLine
                                                cargo={record.delivery.cargo}
                                            />
                                        </InfoRow>
                                    )}
                                    <InfoRow
                                        label={
                                            record.delivery.cargo
                                                ? 'Alıcı'
                                                : 'Teslim alan'
                                        }
                                    >
                                        {record.delivery.recipient_name}
                                        {record.delivery.recipient_relation &&
                                            ` (${record.delivery.recipient_relation})`}
                                    </InfoRow>
                                    <InfoRow label="Telefon">
                                        {record.delivery.recipient_phone}
                                    </InfoRow>
                                    <InfoRow label="Tarih">
                                        {formatDateTime(
                                            record.delivery.delivered_at,
                                        )}
                                    </InfoRow>
                                    <InfoRow label="Teslim eden">
                                        {record.delivery.delivered_by}
                                    </InfoRow>
                                </dl>
                                {record.delivery.note && (
                                    <p className="mt-3 text-sm whitespace-pre-line text-muted-foreground">
                                        {record.delivery.note}
                                    </p>
                                )}
                            </Section>
                        )}

                        <ServicePhotos
                            recordId={record.id}
                            photos={photos}
                            limit={photoLimit}
                        />

                        <Slot
                            name="service.show.main"
                            record={record}
                            extensions={shell.extensions ?? {}}
                        />
                    </div>

                    <aside className="flex flex-col gap-6">
                        <ServiceCustomerCard record={record} />
                        <ServiceTotalsCard record={record} />
                        <Slot
                            name="service.show.aside"
                            record={record}
                            extensions={shell.extensions ?? {}}
                        />
                    </aside>
                </div>
            </ServiceRecordShell>

            {editing && (
                <IntakeSheet
                    record={record}
                    accessoryOptions={accessoryOptions}
                    faultOptions={faultOptions}
                    damageOptions={damageOptions}
                    customFields={customFields}
                    customFieldValues={customFieldValues}
                    carriers={shell.carriers ?? []}
                    onClose={() => setEditing(false)}
                />
            )}
        </>
    );
}

ServiceShow.layout = {
    breadcrumbs: [{ title: 'Servisler', href: index() }],
};
