import { Coins } from 'lucide-react';
import { DefinitionList } from '@/components/panel/definition-list';
import {
    deleted,
    destroy,
    index,
    status,
    store,
    update,
} from '@/routes/panel/tools/definitions/currencies';
import type { Currency, Paginated } from '@/types';

type Props = {
    currencies: Paginated<Currency>;
    defaults: { default_currency_id: string | null };
};

const SEPARATORS = [
    { value: ',', label: 'Virgül (,)' },
    { value: '.', label: 'Nokta (.)' },
    { value: ' ', label: 'Boşluk ( )' },
];

const separator = (value: string) =>
    SEPARATORS.find((option) => option.value === value)?.label ?? value;

export default function CurrencyIndex({ currencies, defaults }: Props) {
    return (
        <DefinitionList
            title="Para Birimleri"
            description="Tutarların yazımı (sembol, basamak, ayraçlar) buradan gelir."
            singular="para birimi"
            icon={Coins}
            items={currencies}
            isDefault={(currency) =>
                currency.id === defaults.default_currency_id
            }
            columns={[
                {
                    label: 'Kod',
                    cell: (currency) => currency.code,
                    className: 'font-mono',
                },
                { label: 'Sembol', cell: (currency) => currency.symbol },
                {
                    label: 'Basamak',
                    cell: (currency) => currency.decimal_places,
                    className: 'tabular-nums',
                },
                {
                    label: 'Binlik',
                    cell: (currency) => separator(currency.thousands_separator),
                },
                {
                    label: 'Ondalık',
                    cell: (currency) => separator(currency.decimal_separator),
                },
            ]}
            fields={[
                { name: 'name', label: 'Ad', wide: true },
                { name: 'code', label: 'Kod', maxLength: 3, hint: 'Ör. TRY' },
                { name: 'symbol', label: 'Sembol', hint: 'Ör. ₺' },
                {
                    name: 'decimal_places',
                    label: 'Ondalık basamak',
                    type: 'number',
                    min: 0,
                    initial: '2',
                },
                {
                    name: 'thousands_separator',
                    label: 'Binlik ayracı',
                    type: 'select',
                    options: SEPARATORS,
                    initial: '.',
                },
                {
                    name: 'decimal_separator',
                    label: 'Ondalık ayracı',
                    type: 'select',
                    options: SEPARATORS,
                    initial: ',',
                },
            ]}
            routes={{
                store: store(),
                update: (currency) => update(currency.id),
                destroy: (currency) => destroy(currency.id),
                status: (currency) => status(currency.id),
                deleted: deleted(),
            }}
        />
    );
}

CurrencyIndex.layout = {
    breadcrumbs: [{ title: 'Para Birimleri', href: index() }],
};
