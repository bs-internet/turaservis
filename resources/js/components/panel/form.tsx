import type { ComponentProps, ReactNode } from 'react';
import InputError from '@/components/input-error';
import { SearchSelect } from '@/components/search-select';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import type { Option } from '@/types';

/** Etiket + alan + hata satırı. */
export function FormField({
    label,
    htmlFor,
    error,
    hint,
    required,
    className,
    children,
}: {
    label: ReactNode;
    htmlFor?: string;
    error?: string;
    hint?: ReactNode;
    required?: boolean;
    className?: string;
    children: ReactNode;
}) {
    return (
        <div className={cn('grid content-start gap-2', className)}>
            <Label htmlFor={htmlFor}>
                {label}
                {required && <span className="text-destructive">*</span>}
            </Label>
            {children}
            {hint && !error && (
                <p className="text-xs text-muted-foreground">{hint}</p>
            )}
            <InputError message={error} />
        </div>
    );
}

/**
 * Panel formlarının seçim kutusu: her zaman aramalı (SearchSelect).
 * `placeholder` verilirse boş değer seçilebilir ("Seçin" / "Tümü").
 */
export function SelectInput({
    options,
    placeholder,
    value,
    onChange,
    ...props
}: Omit<
    ComponentProps<typeof SearchSelect>,
    'options' | 'value' | 'onChange' | 'clearable'
> & {
    options: Option[];
    value: string;
    onChange: (value: string) => void;
}) {
    return (
        <SearchSelect
            {...props}
            value={value}
            onChange={onChange}
            placeholder={placeholder}
            // Boş değer seçilebilen listelerde seçim temizlenebilir.
            clearable={placeholder !== undefined}
            options={options.map((option) => ({
                value: String(option.value),
                label: option.label,
            }))}
        />
    );
}
