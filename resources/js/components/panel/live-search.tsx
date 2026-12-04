import { Search, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';

/**
 * Liste başlığındaki canlı arama (Servisler, Müşteriler): yazdıkça liste
 * süzülür, "Ara" düğmesi yok. Yazma bitince (300 ms) `onSearch` çağrılır;
 * Esc ya da çarpı kutuyu temizler. Barkod okuyucunun Enter'ı hemen arar.
 */
export function LiveSearch({
    value,
    onSearch,
    placeholder,
    className,
}: {
    /** Uygulanmış arama (sunucudan gelen süzgeç). */
    value: string;
    onSearch: (term: string, done: () => void) => void;
    placeholder: string;
    className?: string;
}) {
    const [term, setTerm] = useState(value);
    const [busy, setBusy] = useState(false);
    const applied = useRef(value);

    const run = (next: string) => {
        if (next.trim() === applied.current.trim()) {
            return;
        }

        applied.current = next;
        setBusy(true);
        onSearch(next.trim(), () => setBusy(false));
    };

    useEffect(() => {
        const timer = window.setTimeout(() => run(term), 300);

        return () => window.clearTimeout(timer);
        // run her çizimde yeniden oluşur; yalnız yazılan metin tetikler.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [term]);

    return (
        <div
            className={cn(
                'relative min-w-0 flex-1 md:w-80 md:flex-none',
                className,
            )}
        >
            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
            <input
                type="search"
                value={term}
                onChange={(event) => setTerm(event.target.value)}
                onKeyDown={(event) => {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        run(term);
                    }

                    if (event.key === 'Escape' && term !== '') {
                        event.preventDefault();
                        setTerm('');
                    }
                }}
                placeholder={placeholder}
                aria-label={placeholder}
                autoComplete="off"
                spellCheck={false}
                data-slot="input"
                className="h-10 w-full min-w-0 rounded-md border border-input bg-background pr-9 pl-9 text-sm shadow-xs outline-none placeholder:text-muted-foreground [&::-webkit-search-cancel-button]:hidden"
            />
            <span className="absolute top-1/2 right-2 flex -translate-y-1/2 items-center">
                {busy ? (
                    <Spinner className="size-4 text-muted-foreground" />
                ) : (
                    term !== '' && (
                        <button
                            type="button"
                            onClick={() => setTerm('')}
                            aria-label="Aramayı temizle"
                            className="rounded-sm p-1 text-muted-foreground hover:text-foreground"
                        >
                            <X className="size-4" />
                        </button>
                    )
                )}
            </span>
        </div>
    );
}
