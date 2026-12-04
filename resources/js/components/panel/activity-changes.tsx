import { cn } from '@/lib/utils';
import type { Activity, ActivityChange } from '@/types';

type Props = {
    activity: Pick<Activity, 'changes' | 'changed_fields'>;
    className?: string;
};

function display(value: ActivityChange['from']): string {
    if (value === null || value === '') {
        return '—';
    }

    if (typeof value === 'boolean') {
        return value ? 'Evet' : 'Hayır';
    }

    return String(value);
}

/**
 * Bir güncelleme satırının neyi değiştirdiği: kişisel veri taşımayan kayıtta
 * alan başına eski → yeni değer, kişisel veri taşıyan kayıtta (müşteri,
 * yetkili, profil) yalnız değişen alanların adları. Hangisinin yazılacağına
 * sunucu karar verir; bileşen yalnız gelen şeyi çizer.
 */
export function ActivityChanges({ activity, className }: Props) {
    const changes = activity.changes ?? [];
    const fields = activity.changed_fields ?? [];

    if (changes.length === 0 && fields.length === 0) {
        return null;
    }

    return (
        <ul
            className={cn(
                'flex flex-col gap-0.5 text-xs text-muted-foreground',
                className,
            )}
        >
            {changes.map((change) => (
                <li key={change.field} className="break-words">
                    <span className="font-medium text-foreground">
                        {change.label}:
                    </span>{' '}
                    {display(change.from)} → {display(change.to)}
                </li>
            ))}
            {fields.length > 0 ? (
                <li className="break-words">
                    Değişen alanlar: {fields.join(', ')}
                </li>
            ) : null}
        </ul>
    );
}
