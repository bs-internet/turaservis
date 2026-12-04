import { DefinitionDeletedList } from '@/components/panel/definition-list';
import {
    deleted,
    forceDelete,
    index,
    restore,
} from '@/routes/panel/tools/definitions/languages';
import type { Language, Paginated } from '@/types';

type Props = {
    languages: Paginated<Language>;
};

export default function LanguageDeleted({ languages }: Props) {
    return (
        <DefinitionDeletedList
            title="Silinen Diller"
            items={languages}
            columns={[
                {
                    label: 'Kod',
                    cell: (language) => language.code,
                    className: 'font-mono',
                },
            ]}
            routes={{
                back: index(),
                restore: (language) => restore(language.id),
                forceDelete: (language) => forceDelete(language.id),
            }}
        />
    );
}

LanguageDeleted.layout = {
    breadcrumbs: [{ title: 'Silinen Diller', href: deleted() }],
};
