import { useForm } from '@inertiajs/react';
import { ChevronDown, Lock, Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { FormField } from '@/components/panel/form';
import { FormSheet } from '@/components/panel/form-sheet';
import { Section } from '@/components/panel/page';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import { formatDateTime } from '@/lib/format';
import { store } from '@/routes/panel/service/diagnosis';
import type { ServiceDiagnosis } from '@/types';

function DiagnosisSheet({
    recordId,
    current,
    onClose,
}: {
    recordId: string;
    current: ServiceDiagnosis | undefined;
    onClose: () => void;
}) {
    const form = useForm({
        finding: current?.finding ?? '',
        work: current?.work ?? '',
        internal_note: current?.internal_note ?? '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(store(recordId).url, {
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    return (
        <FormSheet
            title={current ? 'Arıza tespitini güncelle' : 'Arıza tespiti'}
            description={
                current
                    ? 'Kaydedince yeni sürüm olur; önceki tespit geçmişte kalır.'
                    : 'Bulgu ve yapılacak iş müşteriye görünür; iç not görünmez.'
            }
            onSubmit={submit}
            onClose={onClose}
            processing={form.processing}
        >
            <FormField
                label="Bulgu"
                htmlFor="finding"
                error={form.errors.finding}
                hint="Cihazda ne bulundu. Fişte, takip sayfasında ve e-postada görünür."
                required
            >
                <Textarea
                    id="finding"
                    rows={4}
                    value={form.data.finding}
                    onChange={(event) =>
                        form.setData('finding', event.target.value)
                    }
                />
            </FormField>
            <FormField
                label="Yapılacak iş"
                htmlFor="work"
                error={form.errors.work}
                hint="Müşteriye görünür."
            >
                <Textarea
                    id="work"
                    rows={3}
                    value={form.data.work}
                    onChange={(event) =>
                        form.setData('work', event.target.value)
                    }
                />
            </FormField>
            <FormField
                label="İç teknik not"
                htmlFor="internal_note"
                error={form.errors.internal_note}
                hint="Yalnız panelde görünür; müşteriye gösterilmez."
            >
                <Textarea
                    id="internal_note"
                    rows={3}
                    value={form.data.internal_note}
                    onChange={(event) =>
                        form.setData('internal_note', event.target.value)
                    }
                />
            </FormField>
        </FormSheet>
    );
}

function DiagnosisBody({ diagnosis }: { diagnosis: ServiceDiagnosis }) {
    return (
        <div className="flex flex-col gap-3 text-sm">
            <div>
                <div className="text-xs text-muted-foreground">Bulgu</div>
                <p className="whitespace-pre-line">{diagnosis.finding}</p>
            </div>
            {diagnosis.work && (
                <div>
                    <div className="text-xs text-muted-foreground">
                        Yapılacak iş
                    </div>
                    <p className="whitespace-pre-line">{diagnosis.work}</p>
                </div>
            )}
            {diagnosis.internal_note && (
                <div className="rounded-lg bg-muted/50 p-3">
                    <div className="flex items-center gap-1.5 text-xs text-muted-foreground">
                        <Lock className="size-3" />
                        İç not · müşteri görmez
                    </div>
                    <p className="mt-1 whitespace-pre-line text-muted-foreground">
                        {diagnosis.internal_note}
                    </p>
                </div>
            )}
            <div className="text-xs text-muted-foreground">
                {[diagnosis.user, formatDateTime(diagnosis.created_at)]
                    .filter(Boolean)
                    .join(' · ')}
            </div>
        </div>
    );
}

/**
 * Servis kaydı · Arıza tespiti: geçerli tespit, önceki sürümler ve giriş
 * paneli. Tespit işleme alınmış açık kayıtta girilir (`blocker` nedeni söyler).
 */
export function DiagnosisSection({
    recordId,
    diagnoses,
    blocker,
}: {
    recordId: string;
    diagnoses: ServiceDiagnosis[];
    blocker: string | null;
}) {
    const [editing, setEditing] = useState(false);
    const [showHistory, setShowHistory] = useState(false);
    const [current, ...previous] = diagnoses;

    return (
        <>
            <Section
                title="Arıza tespiti"
                actions={
                    blocker === null && (
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => setEditing(true)}
                        >
                            {current ? <Pencil /> : <Plus />}
                            {current ? 'Güncelle' : 'Tespit gir'}
                        </Button>
                    )
                }
            >
                {current ? (
                    <DiagnosisBody diagnosis={current} />
                ) : (
                    <p className="text-sm text-muted-foreground">
                        {blocker ?? 'Henüz tespit girilmedi.'}
                    </p>
                )}

                {previous.length > 0 && (
                    <div className="mt-4 border-t pt-3">
                        <button
                            type="button"
                            onClick={() => setShowHistory((open) => !open)}
                            className="flex cursor-pointer items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                        >
                            <ChevronDown
                                className={
                                    showHistory
                                        ? 'size-4 rotate-180 transition-transform'
                                        : 'size-4 transition-transform'
                                }
                            />
                            Önceki tespitler ({previous.length})
                        </button>
                        {showHistory && (
                            <ol className="mt-3 flex flex-col divide-y">
                                {previous.map((diagnosis) => (
                                    <li
                                        key={diagnosis.id}
                                        className="py-3 first:pt-0"
                                    >
                                        <DiagnosisBody diagnosis={diagnosis} />
                                    </li>
                                ))}
                            </ol>
                        )}
                    </div>
                )}
            </Section>

            {editing && (
                <DiagnosisSheet
                    recordId={recordId}
                    current={current}
                    onClose={() => setEditing(false)}
                />
            )}
        </>
    );
}
