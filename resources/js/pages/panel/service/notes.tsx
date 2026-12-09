import { Head, useForm } from '@inertiajs/react';
import { MessageSquarePlus } from 'lucide-react';
import type { FormEvent } from 'react';
import { Section } from '@/components/panel/page';
import { ServiceRecordShell } from '@/components/service/record-shell';
import type { ServiceRecordPageProps } from '@/components/service/record-shell';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { formatDateTime } from '@/lib/format';
import { index } from '@/routes/panel/service';
import { store as storeNote } from '@/routes/panel/service/notes';

function NoteForm({ recordId }: { recordId: string }) {
    const form = useForm({ text: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(storeNote(recordId).url, {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    return (
        <form onSubmit={submit} className="flex flex-col gap-2">
            <Textarea
                rows={3}
                value={form.data.text}
                onChange={(event) => form.setData('text', event.target.value)}
                placeholder="İç not (müşteri görmez)"
                aria-invalid={Boolean(form.errors.text)}
            />
            {form.errors.text && (
                <p className="text-sm text-destructive">{form.errors.text}</p>
            )}
            <Button
                type="submit"
                variant="secondary"
                size="sm"
                className="self-end"
                disabled={form.processing || form.data.text.trim() === ''}
            >
                {form.processing ? <Spinner /> : <MessageSquarePlus />}
                Not ekle
            </Button>
        </form>
    );
}

/** Servis kaydı · Notlar sekmesi (yalnız panelde görünür). */
export default function ServiceNotes({
    record: { data: record },
    ...shell
}: ServiceRecordPageProps) {
    return (
        <>
            <Head title={`${record.number} · Notlar`} />

            <ServiceRecordShell record={record} {...shell}>
                <Section
                    title="Notlar"
                    description="Yalnız panelde görünür; müşteri görmez."
                >
                    <div className="flex flex-col gap-4">
                        <NoteForm recordId={record.id} />
                        {record.notes.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Henüz not yok.
                            </p>
                        ) : (
                            <ul className="flex flex-col gap-3">
                                {record.notes.map((note) => (
                                    <li
                                        key={note.id}
                                        className="rounded-lg bg-muted/50 p-3 text-sm"
                                    >
                                        <p className="whitespace-pre-line">
                                            {note.note}
                                        </p>
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            {note.user ?? '-'} ·{' '}
                                            {formatDateTime(note.created_at)}
                                        </p>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                </Section>
            </ServiceRecordShell>
        </>
    );
}

ServiceNotes.layout = {
    breadcrumbs: [{ title: 'Servisler', href: index() }],
};
