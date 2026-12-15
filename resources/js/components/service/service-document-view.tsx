import { Globe, Mail, MapPin, Phone, Truck } from 'lucide-react';
import type { ReactNode } from 'react';
import { StatusDot, StatusPill } from '@/components/panel/status-pill';
import { formatDateTime } from '@/lib/format';
import type { ServiceDocument, ServiceHistoryStep } from '@/types';

function Card({ title, children }: { title: string; children: ReactNode }) {
    return (
        <section className="rounded-xl border bg-card p-4">
            <h2 className="mb-3 text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                {title}
            </h2>
            {children}
        </section>
    );
}

function Row({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="flex justify-between gap-4 py-1 text-sm">
            <span className="text-muted-foreground">{label}</span>
            <span className="text-right font-medium">{children}</span>
        </div>
    );
}

/**
 * Servis kaydının müşteriye gösterilen hâli: takip sayfası ve üye alanı
 * (Servislerim) ortak kullanır. İçerik ServiceDocument'tan gelir; fişte
 * yazandan fazlasını göstermez.
 */
export function ServiceDocumentView({
    doc,
    history,
    showBusiness = true,
}: {
    doc: ServiceDocument;
    history: ServiceHistoryStep[];
    showBusiness?: boolean;
}) {
    const { business } = doc;

    return (
        <div className="flex flex-col gap-4">
            <section className="rounded-xl border bg-card p-5">
                <div className="text-xs text-muted-foreground">Servis no</div>
                <div className="font-mono text-xl font-semibold">
                    {doc.number}
                </div>
                <div className="mt-3 flex flex-wrap items-center gap-3">
                    {doc.status.name && (
                        <StatusPill
                            name={doc.status.name}
                            color={doc.status.color ?? 'slate'}
                        />
                    )}
                </div>
            </section>

            <Card title="Cihaz">
                <Row label="Cihaz">{doc.equipment.label ?? '-'}</Row>
                <Row label="Seri no">
                    <span className="font-mono">
                        {doc.equipment.serial_no ?? '-'}
                    </span>
                </Row>
                <Row label="Müşteri">{doc.customer.name}</Row>
                <Row label="Kayıt">{formatDateTime(doc.received_at)}</Row>
                {doc.arrival && (
                    <Row label="Geliş">
                        {[
                            'Kargoyla',
                            doc.arrival.carrier,
                            doc.arrival.tracking_number,
                        ]
                            .filter(Boolean)
                            .join(' · ')}
                    </Row>
                )}
                {doc.accessories && (
                    <Row label="Aksesuarlar">{doc.accessories}</Row>
                )}
                {doc.damages && (
                    <Row label="Kabuldeki hasar">{doc.damages}</Row>
                )}
                <div className="mt-2 border-t pt-2 text-sm">
                    <div className="text-muted-foreground">Arıza / şikâyet</div>
                    {doc.faults && <p className="font-medium">{doc.faults}</p>}
                    {doc.complaint && (
                        <p className="whitespace-pre-line">{doc.complaint}</p>
                    )}
                </div>
            </Card>

            {doc.delivery?.cargo && (
                <Card title="Kargo">
                    <Row label="Kargo firması">
                        {doc.delivery.cargo.carrier ?? '-'}
                    </Row>
                    <Row label="Takip numarası">
                        <span className="font-mono">
                            {doc.delivery.cargo.tracking_number ?? '-'}
                        </span>
                    </Row>
                    <Row label="Gönderim">
                        {formatDateTime(doc.delivery.delivered_at)}
                    </Row>
                    {doc.delivery.cargo.tracking_url && (
                        <a
                            href={doc.delivery.cargo.tracking_url}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="mt-3 flex h-11 items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                        >
                            <Truck className="size-4" />
                            Kargoyu takip et
                        </a>
                    )}
                </Card>
            )}

            {doc.diagnosis && (
                <Card title="Arıza tespiti">
                    <p className="text-sm whitespace-pre-line">
                        {doc.diagnosis.finding}
                    </p>
                    {doc.diagnosis.work && (
                        <div className="mt-2 border-t pt-2 text-sm">
                            <div className="text-muted-foreground">
                                Yapılacak iş
                            </div>
                            <p className="whitespace-pre-line">
                                {doc.diagnosis.work}
                            </p>
                        </div>
                    )}
                </Card>
            )}

            {doc.items.length > 0 && doc.totals && (
                <Card title="İşlemler ve tutar">
                    <ul className="divide-y text-sm">
                        {doc.items.map((item, index) => (
                            <li
                                key={index}
                                className="flex justify-between gap-4 py-1.5"
                            >
                                <span>
                                    {item.description}
                                    <span className="text-muted-foreground">
                                        {' '}
                                        · {item.type}
                                        {item.quantity !== '1'
                                            ? ` × ${item.quantity}`
                                            : ''}
                                    </span>
                                    {item.note && (
                                        <span className="block text-xs text-muted-foreground">
                                            {item.note}
                                        </span>
                                    )}
                                </span>
                                <span className="tabular-nums">
                                    {item.line_total}
                                </span>
                            </li>
                        ))}
                    </ul>
                    <div className="mt-2 border-t pt-2">
                        {doc.totals.deduction && (
                            <Row label={doc.totals.deduction.label}>
                                {doc.totals.deduction.amount}
                            </Row>
                        )}
                        <Row label="Toplam (KDV dahil)">{doc.totals.total}</Row>
                        <Row label="Ödenen">{doc.totals.paid}</Row>
                        {doc.totals.has_balance && (
                            <Row label="Kalan">{doc.totals.balance}</Row>
                        )}
                    </div>
                </Card>
            )}

            {doc.sections.map((section, index) => (
                <Card key={index} title={section.title}>
                    {section.rows?.map(([label, value]) => (
                        <Row key={label} label={label}>
                            {value}
                        </Row>
                    ))}
                    {section.text && (
                        <p className="text-sm whitespace-pre-line">
                            {section.text}
                        </p>
                    )}
                    {section.image && (
                        <img
                            src={section.image.src}
                            alt={section.image.alt}
                            className="mt-2 max-h-24 max-w-60 rounded border bg-white p-1"
                        />
                    )}
                </Card>
            ))}

            {history.length > 0 && (
                <Card title="Geçmiş">
                    <ol className="flex flex-col gap-2">
                        {[...history].reverse().map((step, index) => (
                            <li
                                key={index}
                                className="flex items-center justify-between gap-4 text-sm"
                            >
                                <span className="flex items-center gap-2">
                                    <StatusDot
                                        color={
                                            index === 0
                                                ? (doc.status.color ?? 'slate')
                                                : 'slate'
                                        }
                                    />
                                    {step.name}
                                </span>
                                <span className="text-muted-foreground tabular-nums">
                                    {formatDateTime(step.at)}
                                </span>
                            </li>
                        ))}
                    </ol>
                </Card>
            )}

            {showBusiness && (
                <Card title={business.name}>
                    <div className="flex flex-col gap-1.5 text-sm">
                        {business.phone && (
                            <a
                                href={`tel:${business.phone.replace(/\s/g, '')}`}
                                className="flex items-center gap-2 hover:underline"
                            >
                                <Phone className="size-4 text-muted-foreground" />
                                {business.phone}
                            </a>
                        )}
                        {business.email && (
                            <a
                                href={`mailto:${business.email}`}
                                className="flex items-center gap-2 hover:underline"
                            >
                                <Mail className="size-4 text-muted-foreground" />
                                {business.email}
                            </a>
                        )}
                        {business.website && (
                            <a
                                href={
                                    /^https?:\/\//i.test(business.website)
                                        ? business.website
                                        : `https://${business.website}`
                                }
                                target="_blank"
                                rel="noopener"
                                className="flex items-center gap-2 hover:underline"
                            >
                                <Globe className="size-4 text-muted-foreground" />
                                {business.website.replace(/^https?:\/\//i, '')}
                            </a>
                        )}
                        {business.address && (
                            <span className="flex items-start gap-2 whitespace-pre-line">
                                <MapPin className="mt-0.5 size-4 shrink-0 text-muted-foreground" />
                                {business.address}
                            </span>
                        )}
                        {business.title && (
                            <span className="pt-1 text-xs text-muted-foreground">
                                {business.title}
                            </span>
                        )}
                    </div>
                </Card>
            )}
        </div>
    );
}
