import { FormField, SelectInput } from '@/components/panel/form';
import { InfoRow } from '@/components/panel/page';
import { Input } from '@/components/ui/input';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';
import type {
    CustomFieldDefinition,
    CustomFieldDisplay,
    CustomFieldValues,
} from '@/types';

/** Kayda uyan alanlar: kategorisiz olanlar ve cihazın kategorisine özel olanlar. */
export function applicableFields(
    fields: CustomFieldDefinition[],
    categoryId?: string | null,
): CustomFieldDefinition[] {
    return fields.filter(
        (field) =>
            field.category_ids === null ||
            (categoryId ? field.category_ids.includes(categoryId) : false),
    );
}

/**
 * Özel alan girişleri (Servis Tanımları → Özel Alanlar). Müşteri, cihaz ve
 * servis formları ile modüllerin formları kullanır; değerler
 * `{prefix}.{alan kimliği}` adıyla gönderilir, hatalar aynı anahtardan okunur.
 */
export function CustomFieldInputs({
    fields,
    values,
    onChange,
    errors = {},
    categoryId,
    prefix = 'custom_fields',
    className,
}: {
    fields: CustomFieldDefinition[];
    values: CustomFieldValues;
    onChange: (next: CustomFieldValues) => void;
    errors?: Record<string, string | undefined>;
    /** Cihazın kategorisi: kategoriye özel alanlar buna göre çıkar. */
    categoryId?: string | null;
    prefix?: string;
    className?: string;
}) {
    const visible = applicableFields(fields, categoryId);

    if (visible.length === 0) {
        return null;
    }

    const set = (id: string, value: string) =>
        onChange({ ...values, [id]: value });

    return (
        <div className={cn('grid gap-4 md:grid-cols-2', className)}>
            {visible.map((field) => {
                const id = `cf-${prefix}-${field.id}`;
                const value = values[field.id] ?? '';
                const error = errors[`${prefix}.${field.id}`];

                if (field.type === 'boolean') {
                    return (
                        <FormField
                            key={field.id}
                            label={field.label}
                            error={error}
                            required={field.required}
                        >
                            <div className="flex h-9 items-center gap-2">
                                <Switch
                                    id={id}
                                    checked={value === '1'}
                                    onCheckedChange={(checked) =>
                                        set(field.id, checked ? '1' : '0')
                                    }
                                />
                                <span className="text-sm text-muted-foreground">
                                    {value === '1' ? 'Evet' : 'Hayır'}
                                </span>
                            </div>
                        </FormField>
                    );
                }

                return (
                    <FormField
                        key={field.id}
                        label={field.label}
                        htmlFor={id}
                        error={error}
                        required={field.required}
                        className={
                            field.type === 'textarea'
                                ? 'md:col-span-2'
                                : undefined
                        }
                    >
                        {field.type === 'textarea' ? (
                            <Textarea
                                id={id}
                                rows={3}
                                value={value}
                                onChange={(event) =>
                                    set(field.id, event.target.value)
                                }
                            />
                        ) : field.type === 'select' ? (
                            <SelectInput
                                id={id}
                                value={value}
                                onChange={(next) => set(field.id, next)}
                                placeholder="Seçin"
                                options={field.options.map((option) => ({
                                    value: option,
                                    label: option,
                                }))}
                            />
                        ) : (
                            <Input
                                id={id}
                                type={
                                    field.type === 'number'
                                        ? 'number'
                                        : field.type === 'date'
                                          ? 'date'
                                          : 'text'
                                }
                                step={
                                    field.type === 'number' ? 'any' : undefined
                                }
                                value={value}
                                onChange={(event) =>
                                    set(field.id, event.target.value)
                                }
                                aria-invalid={Boolean(error)}
                            />
                        )}
                    </FormField>
                );
            })}
        </div>
    );
}

/** Dolu özel alanların listesi (detay sayfaları). */
export function CustomFieldList({ items }: { items: CustomFieldDisplay[] }) {
    if (items.length === 0) {
        return null;
    }

    return (
        <dl className="grid gap-x-8 sm:grid-cols-2">
            {items.map((item) => (
                <InfoRow key={item.label} label={item.label}>
                    <span className="whitespace-pre-line">{item.value}</span>
                </InfoRow>
            ))}
        </dl>
    );
}
