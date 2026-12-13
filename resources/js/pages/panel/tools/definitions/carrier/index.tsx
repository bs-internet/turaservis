import { Truck } from 'lucide-react';
import { DefinitionList } from '@/components/panel/definition-list';
import {
    deleted,
    destroy,
    index,
    status,
    store,
    update,
} from '@/routes/panel/tools/definitions/carriers';
import type { Carrier, Paginated } from '@/types';

type Props = {
    carriers: Paginated<Carrier>;
};

export default function CarrierIndex({ carriers }: Props) {
    return (
        <DefinitionList
            title="Kargo Firmaları"
            description="Kargoyla gelen ve kargoyla gönderilen cihazlarda seçilen firmalar. Takip bağlantısı müşteriye gönderilir."
            singular="kargo firması"
            icon={Truck}
            items={carriers}
            columns={[
                {
                    label: 'Takip bağlantısı',
                    cell: (carrier) =>
                        carrier.tracking_url ? (
                            <span className="block max-w-80 truncate text-muted-foreground">
                                {carrier.tracking_url}
                            </span>
                        ) : (
                            <span className="text-muted-foreground">-</span>
                        ),
                },
            ]}
            fields={[
                { name: 'name', label: 'Firma adı', wide: true },
                {
                    name: 'tracking_url',
                    label: 'Takip bağlantısı',
                    required: false,
                    wide: true,
                    maxLength: 500,
                    hint: 'Takip numarasının geleceği yere {code} yazın. Ör. https://firma.com/takip?no={code}',
                },
            ]}
            routes={{
                store: store(),
                update: (carrier) => update(carrier.id),
                destroy: (carrier) => destroy(carrier.id),
                status: (carrier) => status(carrier.id),
                deleted: deleted(),
            }}
        />
    );
}

CarrierIndex.layout = {
    breadcrumbs: [{ title: 'Kargo Firmaları', href: index() }],
};
