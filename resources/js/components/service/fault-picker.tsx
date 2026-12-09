import { Check } from 'lucide-react';
import { cn } from '@/lib/utils';

/** Tanımlı arıza (App\Support\Service\Faults::options). */
export type FaultOption = {
    name: string;
    /** null: her cihazda; aksi hâlde kategori ve alt kategorileri. */
    category_ids: string[] | null;
};

/**
 * Kabulde tanımlı arıza / hasar seçimi: cihazın kategorisine uyan arızalar düğme
 * olarak dizilir, tıklayınca seçilir / bırakılır. Seçilen ama artık listede
 * olmayan (kategori değişti, tanım silindi) arıza da görünür kalır.
 */
export function FaultPicker({
    value,
    onChange,
    options,
    categoryId,
    emptyText = "Bu cihaz için tanımlı arıza yok. Servis Tanımları → Tanımlı Arızalar'dan ekleyebilirsiniz.",
}: {
    value: string[];
    onChange: (next: string[]) => void;
    options: FaultOption[];
    /** Cihazın kategorisi; yoksa yalnız kategorisiz tanımlar. */
    categoryId: string | null | undefined;
    emptyText?: string;
}) {
    const visible = options
        .filter(
            (option) =>
                option.category_ids === null ||
                (categoryId ? option.category_ids.includes(categoryId) : false),
        )
        .map((option) => option.name);
    const names = [
        ...visible,
        ...value.filter((name) => !visible.includes(name)),
    ];

    if (names.length === 0) {
        return <p className="text-sm text-muted-foreground">{emptyText}</p>;
    }

    const toggle = (name: string) =>
        onChange(
            value.includes(name)
                ? value.filter((item) => item !== name)
                : [...value, name],
        );

    return (
        <div className="flex flex-wrap gap-2">
            {names.map((name) => {
                const selected = value.includes(name);

                return (
                    <button
                        key={name}
                        type="button"
                        onClick={() => toggle(name)}
                        aria-pressed={selected}
                        className={cn(
                            'inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-sm transition-colors',
                            selected
                                ? 'border-primary bg-primary text-primary-foreground'
                                : 'hover:border-primary/50 hover:bg-muted',
                        )}
                    >
                        {selected && <Check className="size-3.5" />}
                        {name}
                    </button>
                );
            })}
        </div>
    );
}
