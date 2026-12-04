import { Languages } from 'lucide-react';
import { DefinitionList } from '@/components/panel/definition-list';
import {
    deleted,
    destroy,
    index,
    status,
    store,
    update,
} from '@/routes/panel/tools/definitions/languages';
import type { Language, Paginated } from '@/types';

type Props = {
    languages: Paginated<Language>;
    defaults: { default_language_code: string | null };
};

export default function LanguageIndex({ languages, defaults }: Props) {
    return (
        <DefinitionList
            title="Diller"
            description="Panelde ve belgelerde seçilebilen diller."
            singular="dil"
            icon={Languages}
            items={languages}
            isDefault={(language) =>
                language.code === defaults.default_language_code
            }
            columns={[
                { label: 'Yerel ad', cell: (language) => language.native_name },
                {
                    label: 'Kod',
                    cell: (language) => language.code,
                    className: 'font-mono',
                },
            ]}
            fields={[
                { name: 'name', label: 'Ad' },
                { name: 'native_name', label: 'Yerel ad' },
                { name: 'code', label: 'Kod', hint: 'Ör. tr, en' },
            ]}
            routes={{
                store: store(),
                update: (language) => update(language.id),
                destroy: (language) => destroy(language.id),
                status: (language) => status(language.id),
                deleted: deleted(),
            }}
        />
    );
}

LanguageIndex.layout = {
    breadcrumbs: [{ title: 'Diller', href: index() }],
};
