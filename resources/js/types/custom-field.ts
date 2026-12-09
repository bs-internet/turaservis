/**
 * Özel alan tanımı (App\Support\CustomFields\CustomFields::formFields).
 * `category_ids` null: her kayıtta; aksi hâlde yalnız bu kategorilerin
 * cihazlarında / servislerinde.
 */
export type CustomFieldDefinition = {
    id: string;
    label: string;
    type: 'text' | 'textarea' | 'number' | 'date' | 'select' | 'boolean';
    options: string[];
    required: boolean;
    category_ids: string[] | null;
};

/** Formdaki değerler: alan kimliği => değer (evet/hayır '1'/'0', tarih Y-m-d). */
export type CustomFieldValues = Record<string, string>;

/** Görüntülenen dolu alan (CustomFields::display). */
export type CustomFieldDisplay = { label: string; value: string };
