import { CheckCheck, Plus, X } from 'lucide-react';
import { useState } from 'react';
import { Section } from '@/components/panel/page';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import type { PermissionRow } from '@/types';

/**
 * Görev formundaki yetki seçimi: her yetki grubu bir kart, başlıkta "Tümünü
 * seç / kaldır". Seçilenler `permissions[]` gizli alanlarıyla forma gider.
 */
export function PermissionPicker({
    groups,
    initial = [],
    disabled = false,
    error,
}: {
    groups: Record<string, PermissionRow[]>;
    initial?: string[];
    disabled?: boolean;
    error?: string;
}) {
    const [selected, setSelected] = useState<Set<string>>(new Set(initial));

    const toggle = (name: string) =>
        setSelected((prev) => {
            const next = new Set(prev);

            if (next.has(name)) {
                next.delete(name);
            } else {
                next.add(name);
            }

            return next;
        });

    const add = (name: string) =>
        setSelected((prev) => new Set(prev).add(name));

    // Seçilen işlemlerin karşılanmamış bağımlılıkları (her listeden biri yeter).
    const rowsByName = new Map(
        Object.values(groups)
            .flat()
            .map((row) => [row.name, row]),
    );
    const missing = Array.from(selected).flatMap((name) => {
        const row = rowsByName.get(name);

        return (row?.requires ?? [])
            .filter(
                (alternatives) =>
                    !alternatives.some((permission) =>
                        selected.has(permission.name),
                    ),
            )
            .map((alternatives) => ({ row: row!, alternatives }));
    });

    const toggleGroup = (rows: PermissionRow[], all: boolean) =>
        setSelected((prev) => {
            const next = new Set(prev);
            rows.forEach((row) =>
                all ? next.delete(row.name) : next.add(row.name),
            );

            return next;
        });

    return (
        <>
            {Array.from(selected).map((name) => (
                <input
                    key={name}
                    type="hidden"
                    name="permissions[]"
                    value={name}
                />
            ))}

            {error && <p className="text-sm text-destructive">{error}</p>}

            {/* Seçilen işlem, ekranına giremeyeceği bir görev oluşturmasın. */}
            {missing.length > 0 && !disabled && (
                <div
                    role="alert"
                    className="rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm dark:border-amber-800 dark:bg-amber-950/40"
                >
                    <p className="font-medium text-amber-900 dark:text-amber-200">
                        Seçilen işlemler için gereken yetkiler eksik
                    </p>
                    <p className="mt-1 text-amber-800 dark:text-amber-300">
                        Eksikleri ekleyin ya da ilgili işlemin seçimini
                        kaldırın; birden çok seçenek varsa biri yeter.
                    </p>
                    <ul className="mt-3 flex flex-col gap-2.5">
                        {missing.map(({ row, alternatives }, index) => (
                            <li key={`${row.name}-${index}`}>
                                <span className="text-amber-900 dark:text-amber-200">
                                    {row.label} için:
                                </span>
                                <div className="mt-1 flex flex-wrap gap-2">
                                    {alternatives.map((permission) => (
                                        <Button
                                            key={permission.name}
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            className="bg-background"
                                            onClick={() => add(permission.name)}
                                        >
                                            <Plus />
                                            {permission.label}
                                        </Button>
                                    ))}
                                </div>
                            </li>
                        ))}
                    </ul>
                </div>
            )}

            {Object.entries(groups).map(([group, rows]) => {
                const all = rows.every((row) => selected.has(row.name));
                const count = rows.filter((row) =>
                    selected.has(row.name),
                ).length;

                return (
                    <Section
                        key={group}
                        title={group}
                        description={`${count} / ${rows.length} seçili`}
                        actions={
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                disabled={disabled}
                                onClick={() => toggleGroup(rows, all)}
                            >
                                {all ? <X /> : <CheckCheck />}
                                {all ? 'Tümünü kaldır' : 'Tümünü seç'}
                            </Button>
                        }
                    >
                        <div className="grid gap-x-4 gap-y-2.5 sm:grid-cols-2 lg:grid-cols-3">
                            {rows.map((row) => (
                                <label
                                    key={row.name}
                                    className="flex cursor-pointer items-start gap-2 text-sm"
                                >
                                    <Checkbox
                                        checked={selected.has(row.name)}
                                        disabled={disabled}
                                        onCheckedChange={() => toggle(row.name)}
                                    />
                                    <span>
                                        {row.label}
                                        {row.requires?.length ? (
                                            <span className="mt-0.5 block text-xs text-muted-foreground">
                                                Gereken:{' '}
                                                {row.requires
                                                    .map((alternatives) =>
                                                        alternatives
                                                            .map(
                                                                (permission) =>
                                                                    permission.label,
                                                            )
                                                            .join(' veya '),
                                                    )
                                                    .join('; ')}
                                            </span>
                                        ) : null}
                                    </span>
                                </label>
                            ))}
                        </div>
                    </Section>
                );
            })}
        </>
    );
}
