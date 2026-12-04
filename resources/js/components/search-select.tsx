import {
    CheckIcon,
    ChevronsUpDownIcon,
    Loader2Icon,
    PlusIcon,
    XIcon,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

import {
    Command,
    CommandEmpty,
    CommandGroup,
    CommandInput,
    CommandItem,
    CommandList,
} from '@/components/ui/command';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { cn } from '@/lib/utils';

export type SearchSelectOption = {
    value: string;
    label: string;
    /** Ağaç listelerde (kategori) girinti düzeyi. */
    depth?: number;
    disabled?: boolean;
};

/** Bu sayıdan fazla seçenekte liste üstünde arama kutusu gösterilir (searchable verilmezse). */
const SEARCH_THRESHOLD = 0;

const fold = (s: string) => s.toLocaleLowerCase('tr-TR');

/**
 * Aramalı seçim kutusu (tom-select benzeri). Native <select> yerine geçer:
 * `name` verilirse değeri gizli bir input ile forma (Inertia <Form> dahil)
 * gönderir; `required` tarayıcı doğrulamasıyla çalışır. Kontrollü
 * (`value` + `onChange`) ya da kontrolsüz (`defaultValue`) kullanılabilir.
 */
export function SearchSelect({
    name,
    id,
    form,
    options,
    value,
    defaultValue,
    onChange,
    placeholder = 'Seçin',
    searchPlaceholder = 'Ara…',
    emptyText = 'Sonuç yok.',
    required = false,
    disabled = false,
    clearable = false,
    searchable,
    className,
    triggerClassName,
    contentClassName,
    'aria-invalid': ariaInvalid,
    'aria-label': ariaLabel,
    onCreate,
}: {
    name?: string;
    id?: string;
    form?: string;
    options: SearchSelectOption[];
    value?: string | null;
    defaultValue?: string | null;
    onChange?: (value: string) => void;
    placeholder?: string;
    searchPlaceholder?: string;
    emptyText?: string;
    required?: boolean;
    disabled?: boolean;
    /** Seçimi temizleme düğmesi (boş değer = "hepsi" / "yok"). */
    clearable?: boolean;
    /** Arama kutusu: varsayılan olarak her listede; false ile kapatılır. */
    searchable?: boolean;
    className?: string;
    /** Tetikleyici görünümü (ör. vitrin teması) için ek sınıflar. */
    triggerClassName?: string;
    contentClassName?: string;
    'aria-invalid'?: boolean;
    'aria-label'?: string;
    /**
     * Listede yoksa anında ekleme: aranan metin hiçbir seçenekle birebir
     * eşleşmezse listenin altında "“…” ekle" çıkar. Eklenen seçeneği döndürür
     * (hata olursa null; liste açık kalır).
     */
    onCreate?: (label: string) => Promise<SearchSelectOption | null>;
}) {
    const [open, setOpen] = useState(false);
    const [inner, setInner] = useState(defaultValue ?? '');
    const [search, setSearch] = useState('');
    const [creating, setCreating] = useState(false);
    // Anında eklenenler: üst bileşenin listesi yenilenene kadar burada durur.
    const [created, setCreated] = useState<SearchSelectOption[]>([]);
    const current = value !== undefined ? (value ?? '') : inner;
    const allOptions = [
        ...options,
        ...created.filter((c) => !options.some((o) => o.value === c.value)),
    ];
    const selected = allOptions.find((o) => o.value === current);
    const term = search.trim();
    const canCreate =
        onCreate !== undefined &&
        term !== '' &&
        !allOptions.some((o) => fold(o.label) === fold(term));
    const hiddenRef = useRef<HTMLInputElement>(null);
    const first = useRef(true);

    // Formun "değişti" takibi (isDirty vb.) native olay dinler.
    useEffect(() => {
        if (first.current) {
            first.current = false;

            return;
        }

        hiddenRef.current?.dispatchEvent(new Event('input', { bubbles: true }));
        hiddenRef.current?.dispatchEvent(
            new Event('change', { bubbles: true }),
        );
    }, [current]);

    const choose = (next: string) => {
        if (value === undefined) {
            setInner(next);
        }

        onChange?.(next);
        changeOpen(false);
    };

    const changeOpen = (next: boolean) => {
        setOpen(next);

        if (!next) {
            setSearch('');
        }
    };

    const create = async () => {
        if (!onCreate || creating || term === '') {
            return;
        }

        setCreating(true);

        try {
            const option = await onCreate(term);

            if (option) {
                setCreated((list) => [...list, option]);
                choose(option.value);
            }
        } finally {
            setCreating(false);
        }
    };

    return (
        <Popover open={open} onOpenChange={changeOpen}>
            <div className={cn('relative w-full', className)}>
                {name ? (
                    // Görünmez ama doğrulanabilir (required) input.
                    <input
                        ref={hiddenRef}
                        name={name}
                        form={form}
                        value={current}
                        required={required}
                        onChange={() => {}}
                        tabIndex={-1}
                        aria-hidden
                        className="pointer-events-none absolute inset-x-0 bottom-0 h-px w-full opacity-0"
                        onInvalid={() => setOpen(true)}
                    />
                ) : null}
                <PopoverTrigger asChild>
                    <button
                        type="button"
                        id={id}
                        role="combobox"
                        aria-expanded={open}
                        aria-invalid={ariaInvalid}
                        aria-label={ariaLabel}
                        disabled={disabled}
                        className={cn(
                            'flex h-9 w-full min-w-0 items-center justify-between gap-2 rounded-md border border-input bg-transparent px-3 py-1 text-left text-sm shadow-xs outline-none focus-visible:border-[var(--input-focus)] disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-destructive/20 dark:bg-input/30',
                            triggerClassName,
                        )}
                    >
                        <span
                            className={cn(
                                'truncate',
                                !selected && 'text-muted-foreground',
                            )}
                        >
                            {selected?.label ?? placeholder}
                        </span>
                        <span className="flex shrink-0 items-center gap-1">
                            {clearable && current !== '' && !disabled ? (
                                <span
                                    role="button"
                                    tabIndex={-1}
                                    aria-label="Seçimi temizle"
                                    onPointerDown={(e) => {
                                        e.preventDefault();
                                        e.stopPropagation();
                                        choose('');
                                    }}
                                    className="rounded-sm p-0.5 text-muted-foreground hover:text-foreground"
                                >
                                    <XIcon className="size-3.5" />
                                </span>
                            ) : null}
                            <ChevronsUpDownIcon className="size-4 text-muted-foreground" />
                        </span>
                    </button>
                </PopoverTrigger>
            </div>
            <PopoverContent
                align="start"
                className={cn(
                    'w-(--radix-popover-trigger-width) min-w-56 p-0',
                    contentClassName,
                )}
            >
                <Command
                    filter={(itemValue, search, keywords) =>
                        fold((keywords ?? []).join(' ')).includes(fold(search))
                            ? 1
                            : 0
                    }
                >
                    {(searchable ??
                    (onCreate !== undefined ||
                        options.length > SEARCH_THRESHOLD)) ? (
                        <CommandInput
                            placeholder={
                                onCreate
                                    ? 'Ara ya da yeni ad yazın…'
                                    : searchPlaceholder
                            }
                            value={search}
                            onValueChange={setSearch}
                        />
                    ) : null}
                    <CommandList>
                        <CommandEmpty>{emptyText}</CommandEmpty>
                        <CommandGroup>
                            {allOptions.map((o) => (
                                <CommandItem
                                    key={o.value}
                                    value={
                                        o.value === '' ? '__empty__' : o.value
                                    }
                                    keywords={[o.label]}
                                    disabled={o.disabled}
                                    onSelect={() => choose(o.value)}
                                    style={
                                        o.depth
                                            ? {
                                                  paddingLeft: `${0.5 + o.depth * 0.75}rem`,
                                              }
                                            : undefined
                                    }
                                >
                                    <span className="min-w-0 flex-1 truncate">
                                        {o.label}
                                    </span>
                                    <CheckIcon
                                        className={cn(
                                            'size-4',
                                            o.value === current
                                                ? 'opacity-100'
                                                : 'opacity-0',
                                        )}
                                    />
                                </CommandItem>
                            ))}
                        </CommandGroup>
                        {canCreate ? (
                            <CommandGroup forceMount>
                                <CommandItem
                                    forceMount
                                    value="__create__"
                                    disabled={creating}
                                    onSelect={() => void create()}
                                    className="text-primary"
                                >
                                    {creating ? (
                                        <Loader2Icon className="size-4 animate-spin" />
                                    ) : (
                                        <PlusIcon className="size-4" />
                                    )}
                                    <span className="min-w-0 flex-1 truncate">
                                        “{term}” ekle
                                    </span>
                                </CommandItem>
                            </CommandGroup>
                        ) : null}
                    </CommandList>
                    {/* Anında ekleme var ama henüz yazılmadı: nasıl ekleneceği söylenir. */}
                    {onCreate !== undefined && term === '' ? (
                        <div className="flex items-center gap-2 border-t px-3 py-2 text-xs text-muted-foreground">
                            <PlusIcon className="size-3.5 shrink-0" />
                            Listede yoksa adını yazın, buradan ekleyin.
                        </div>
                    ) : null}
                </Command>
            </PopoverContent>
        </Popover>
    );
}
