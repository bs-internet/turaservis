import { ExternalLink } from 'lucide-react';
import { FormField, SelectInput } from '@/components/panel/form';
import { Input } from '@/components/ui/input';
import type { CarrierOption, ServiceCargo } from '@/types';

/**
 * Kargo firması + takip numarası alanları: kabulde "Kargoyla geldi" (isteğe
 * bağlı) ve teslimde "Kargoyla gönder" (zorunlu). Firmalar Tanımlamalar →
 * Kargo Firmaları'ndan gelir.
 */
export function CargoFields({
    carriers,
    carrierId,
    trackingNumber,
    onCarrierChange,
    onTrackingNumberChange,
    errors,
    required = false,
    idPrefix = 'cargo',
}: {
    carriers: CarrierOption[];
    carrierId: string;
    trackingNumber: string;
    onCarrierChange: (value: string) => void;
    onTrackingNumberChange: (value: string) => void;
    errors: { carrier?: string; tracking_number?: string };
    required?: boolean;
    idPrefix?: string;
}) {
    return (
        <div className="grid gap-4 sm:grid-cols-2">
            <FormField
                label="Kargo firması"
                error={errors.carrier}
                required={required}
                hint={
                    carriers.length === 0
                        ? "Aktif kargo firması yok. Tanımlamalar → Kargo Firmaları'ndan ekleyin."
                        : undefined
                }
            >
                <SelectInput
                    value={carrierId}
                    onChange={onCarrierChange}
                    options={carriers.map((carrier) => ({
                        value: carrier.id,
                        label: carrier.name,
                    }))}
                    placeholder="Seçin"
                />
            </FormField>
            <FormField
                label="Takip numarası"
                htmlFor={`${idPrefix}_tracking_number`}
                error={errors.tracking_number}
                required={required}
            >
                <Input
                    id={`${idPrefix}_tracking_number`}
                    value={trackingNumber}
                    maxLength={64}
                    autoComplete="off"
                    onChange={(event) =>
                        onTrackingNumberChange(event.target.value)
                    }
                />
            </FormField>
        </div>
    );
}

/** "Yurtiçi Kargo · 123456" + varsa takip bağlantısı. */
export function CargoLine({ cargo }: { cargo: ServiceCargo }) {
    return (
        <span className="inline-flex flex-wrap items-center gap-x-1.5">
            <span>{cargo.carrier ?? 'Kargo'}</span>
            {cargo.tracking_number && (
                <span className="font-mono text-muted-foreground">
                    · {cargo.tracking_number}
                </span>
            )}
            {cargo.tracking_url && (
                <a
                    href={cargo.tracking_url}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="inline-flex items-center gap-1 text-primary hover:underline"
                >
                    Takip et
                    <ExternalLink className="size-3.5" />
                </a>
            )}
        </span>
    );
}
