import { router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Command,
    CommandEmpty,
    CommandGroup,
    CommandInput,
    CommandItem,
    CommandList,
} from '@/components/ui/command';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { resolveNavIcon } from '@/lib/navigation-icons';
import { search as searchRoute } from '@/routes/panel';

type SearchGroup = {
    key: string;
    title: string;
    icon: string;
    items: {
        title: string;
        subtitle: string | null;
        badge: string | null;
        url: string;
    }[];
};

/**
 * Panelin genel araması: üst çubuktaki büyüteç ya da Ctrl+K / ⌘K. Servis
 * kayıtları, müşteriler, cihazlar ve modüllerin eklediği kaynaklar
 * (SearchRegistry) tek kutudan aranır.
 */
export function GlobalSearch() {
    const [open, setOpen] = useState(false);
    const [term, setTerm] = useState('');
    const [groups, setGroups] = useState<SearchGroup[]>([]);
    const [loading, setLoading] = useState(false);
    const controller = useRef<AbortController | null>(null);

    // Ctrl+K / ⌘K her sayfada aramayı açar.
    useEffect(() => {
        const onKey = (event: KeyboardEvent) => {
            if (
                event.key.toLowerCase() === 'k' &&
                (event.metaKey || event.ctrlKey)
            ) {
                event.preventDefault();
                setOpen((value) => !value);
            }
        };

        window.addEventListener('keydown', onKey);

        return () => window.removeEventListener('keydown', onKey);
    }, []);

    // Yazmayı bitirince sunucuya sorulur; önceki istek iptal edilir.
    useEffect(() => {
        const q = term.trim();

        if (q.length < 2) {
            controller.current?.abort();

            return;
        }

        const timer = window.setTimeout(() => {
            controller.current?.abort();
            const current = new AbortController();
            controller.current = current;
            setLoading(true);

            fetch(searchRoute({ query: { q } }).url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                signal: current.signal,
            })
                .then((response) =>
                    response.ok ? response.json() : { groups: [] },
                )
                .then((data: { groups: SearchGroup[] }) =>
                    setGroups(data.groups),
                )
                .catch(() => {})
                .finally(() => {
                    if (controller.current === current) {
                        setLoading(false);
                    }
                });
        }, 200);

        return () => window.clearTimeout(timer);
    }, [term]);

    const changeOpen = (next: boolean) => {
        setOpen(next);

        if (!next) {
            setTerm('');
            setGroups([]);
        }
    };

    const go = (url: string) => {
        changeOpen(false);
        router.visit(url);
    };

    const short = term.trim().length < 2;

    return (
        <>
            <Tooltip>
                <TooltipTrigger asChild>
                    <Button
                        variant="ghost"
                        size="icon"
                        onClick={() => setOpen(true)}
                        className="size-10 text-muted-foreground"
                    >
                        <Search />
                        <span className="sr-only">Ara</span>
                    </Button>
                </TooltipTrigger>
                <TooltipContent>Ara (Ctrl+K)</TooltipContent>
            </Tooltip>

            <Dialog open={open} onOpenChange={changeOpen}>
                <DialogHeader className="sr-only">
                    <DialogTitle>Ara</DialogTitle>
                    <DialogDescription>
                        Servis kaydı, müşteri ve cihaz arayın.
                    </DialogDescription>
                </DialogHeader>
                <DialogContent
                    className="top-[15%] translate-y-0 overflow-hidden p-0 sm:max-w-xl"
                    showCloseButton={false}
                >
                    <Command shouldFilter={false}>
                        <div className="relative">
                            <CommandInput
                                value={term}
                                onValueChange={setTerm}
                                placeholder="Servis no, seri no, müşteri adı, telefon…"
                                className="h-12"
                            />
                            {loading && (
                                <Spinner className="absolute top-1/2 right-3 -translate-y-1/2" />
                            )}
                        </div>
                        <CommandList className="max-h-[60vh]">
                            {short ? (
                                <p className="px-4 py-6 text-center text-sm text-muted-foreground">
                                    Aramak için en az 2 karakter yazın.
                                </p>
                            ) : (
                                !loading && (
                                    <CommandEmpty>
                                        Sonuç bulunamadı.
                                    </CommandEmpty>
                                )
                            )}
                            {!short &&
                                groups.map((group) => {
                                    const Icon =
                                        resolveNavIcon(group.icon) ?? Search;

                                    return (
                                        <CommandGroup
                                            key={group.key}
                                            heading={group.title}
                                        >
                                            {group.items.map((item) => (
                                                <CommandItem
                                                    key={item.url}
                                                    value={`${group.key}:${item.url}`}
                                                    onSelect={() =>
                                                        go(item.url)
                                                    }
                                                    className="gap-3 py-2"
                                                >
                                                    <Icon className="text-muted-foreground" />
                                                    <div className="min-w-0 flex-1">
                                                        <div className="truncate font-medium">
                                                            {item.title}
                                                        </div>
                                                        {item.subtitle && (
                                                            <div className="truncate text-xs text-muted-foreground">
                                                                {item.subtitle}
                                                            </div>
                                                        )}
                                                    </div>
                                                    {item.badge && (
                                                        <Badge variant="secondary">
                                                            {item.badge}
                                                        </Badge>
                                                    )}
                                                </CommandItem>
                                            ))}
                                        </CommandGroup>
                                    );
                                })}
                        </CommandList>
                    </Command>
                </DialogContent>
            </Dialog>
        </>
    );
}
