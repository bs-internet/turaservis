import type { Option } from './option';

/**
 * Modüllerin çekirdek ekranlara eklediği parçalar
 * (App\Support\Registry\ExtensionRegistry).
 */

/** Servis kaydına ayrı sayfa olarak açılan modül sekmesi. */
export type ExtensionTab = {
    key: string;
    title: string;
    href: string;
    /** navigation-icons anahtarı. */
    icon: string | null;
    order: number;
    count: number | null;
};

/** Liste ekranının modül sütunları, filtreleri ve eylem varlığı. */
export type ListExtensions = {
    columns: { key: string; title: string }[];
    filters: {
        key: string;
        label: string;
        options: Option<string>[];
        value: string;
    }[];
    hasActions: boolean;
};

export type RowExtensionAction = {
    key: string;
    label: string;
    href: string;
    icon: string | null;
};

/** Kayıt kimliğine göre satırın modül sütun değerleri ve eylemleri. */
export type RowExtensions = Record<
    string,
    {
        columns: Record<string, unknown>;
        actions: RowExtensionAction[];
    }
>;

/** Detay sayfasına modüllerin verdiği veri, modül anahtarına göre. */
export type DetailExtensions = Record<string, unknown>;
