import { Plus, X } from 'lucide-react';
import { useId, useRef, useState } from 'react';
import type { KeyboardEvent } from 'react';
import { cn } from '@/lib/utils';

const fold = (s: string) => s.toLocaleLowerCase('tr-TR').trim();
const clean = (s: string) => s.replace(/\s+/g, ' ').trim();

/**
 * Servis kaydında cihazla bırakılan aksesuarlar. Ad elle yazılır; yazdıkça
 * Aksesuarlar listesinden öneri çıkar. Enter, virgül ya da öneriye tıklamak
 * adı ekler; listede olmayan ad da eklenir ve kayıt kaydedilince Aksesuarlar
 * listesine girer. Boş alanda Backspace son eklenen adı siler.
 */
export function AccessoryList({
    value,
    onChange,
    options,
    max = 20,
}: {
    value: string[];
    onChange: (value: string[]) => void;
    options: string[];
    max?: number;
}) {
    const listId = useId();
    const inputRef = useRef<HTMLInputElement>(null);
    const [text, setText] = useState('');
    const [open, setOpen] = useState(false);
    const [highlight, setHighlight] = useState(0);

    const term = fold(text);
    const takenKeys = new Set(value.map(fold));
    const matches = options
        .filter(
            (option) =>
                !takenKeys.has(fold(option)) &&
                (term === '' || fold(option).includes(term)),
        )
        // Yazılanla başlayanlar önce ("ka" → Kablo, Kalem; sonra Hafıza kartı).
        .sort(
            (a, b) =>
                Number(!fold(a).startsWith(term)) -
                Number(!fold(b).startsWith(term)),
        )
        .slice(0, 8);
    const exact =
        options.some((option) => fold(option) === term) || takenKeys.has(term);
    // Önce eşleşen öneriler (Enter ilkini seçer), en sonda listede olmayan
    // yazılan ad.
    const rows: { label: string; isNew: boolean }[] = [
        ...matches.map((label) => ({ label, isNew: false })),
        ...(term !== '' && !exact ? [{ label: clean(text), isNew: true }] : []),
    ];
    const full = value.length >= max;

    const add = (name: string) => {
        const next = clean(name);

        if (next !== '' && !takenKeys.has(fold(next)) && !full) {
            onChange([...value, next]);
        }

        setText('');
        setHighlight(0);
        inputRef.current?.focus();
    };

    const onKeyDown = (event: KeyboardEvent<HTMLInputElement>) => {
        if (event.key === 'Enter' || event.key === ',') {
            // Enter formu göndermesin; seçili öneri ya da yazılan ad eklenir.
            event.preventDefault();

            if (open && rows[highlight]) {
                add(rows[highlight].label);
            } else if (term !== '') {
                add(text);
            }
        } else if (event.key === 'ArrowDown') {
            event.preventDefault();
            setOpen(true);
            setHighlight((index) => Math.min(index + 1, rows.length - 1));
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            setHighlight((index) => Math.max(index - 1, 0));
        } else if (event.key === 'Escape') {
            setOpen(false);
        } else if (event.key === 'Backspace' && text === '' && value.length) {
            onChange(value.slice(0, -1));
        }
    };

    return (
        <div className="relative">
            <div
                className="flex min-h-9 w-full flex-wrap items-center gap-1.5 rounded-md border border-input bg-transparent px-2 py-1.5 shadow-xs focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50 dark:bg-input/30"
                onClick={() => inputRef.current?.focus()}
            >
                {value.map((item, index) => (
                    <span
                        key={`${item}-${index}`}
                        className="inline-flex items-center gap-1 rounded-md bg-secondary py-0.5 pr-1 pl-2 text-sm text-secondary-foreground"
                    >
                        {item}
                        <button
                            type="button"
                            aria-label={`${item} çıkar`}
                            className="rounded-sm p-0.5 text-muted-foreground hover:bg-background hover:text-foreground"
                            onClick={(event) => {
                                event.stopPropagation();
                                onChange(value.filter((_, i) => i !== index));
                            }}
                        >
                            <X className="size-3.5" />
                        </button>
                    </span>
                ))}
                <input
                    ref={inputRef}
                    value={text}
                    disabled={full}
                    onChange={(event) => {
                        setText(event.target.value);
                        setHighlight(0);
                        setOpen(true);
                    }}
                    onFocus={() => setOpen(true)}
                    // Öneriye tıklama, alan odağı kaybetmeden önce işlensin.
                    onBlur={() => window.setTimeout(() => setOpen(false), 150)}
                    onKeyDown={onKeyDown}
                    placeholder={
                        value.length === 0
                            ? 'Aksesuar yazın (şarj aleti, kablo…)'
                            : full
                              ? ''
                              : 'Başka aksesuar yazın'
                    }
                    role="combobox"
                    aria-expanded={open && rows.length > 0}
                    aria-controls={listId}
                    aria-autocomplete="list"
                    className="h-7 min-w-40 flex-1 bg-transparent px-1 text-base outline-none placeholder:text-muted-foreground md:text-sm"
                />
            </div>

            {open && rows.length > 0 && (
                <ul
                    id={listId}
                    role="listbox"
                    className="absolute inset-x-0 top-full z-50 mt-1 max-h-64 overflow-y-auto rounded-md border bg-popover p-1 text-popover-foreground shadow-md"
                >
                    {rows.map((row, index) => (
                        <li
                            key={`${row.isNew ? 'new' : 'opt'}-${row.label}`}
                            role="option"
                            aria-selected={index === highlight}
                            onMouseDown={(event) => event.preventDefault()}
                            onMouseEnter={() => setHighlight(index)}
                            onClick={() => add(row.label)}
                            className={cn(
                                'flex cursor-pointer items-center gap-2 rounded-sm px-2 py-1.5 text-sm',
                                index === highlight && 'bg-accent',
                            )}
                        >
                            {row.isNew ? (
                                <>
                                    <Plus className="size-4 text-muted-foreground" />
                                    <span>
                                        “{row.label}” ekle
                                        <span className="ml-1 text-xs text-muted-foreground">
                                            (listeye de eklenir)
                                        </span>
                                    </span>
                                </>
                            ) : (
                                row.label
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
