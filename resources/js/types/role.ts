/** Görevler listesindeki özet satır (RoleResource). */
export type RoleItem = {
    uuid: string;
    name: string;
    is_system: boolean;
    permissions_count: number;
    users_count: number;
    created_at: string;
};

/** Görev detay/düzenleme ekranının modeli. */
export type RoleDetail = {
    uuid: string;
    name: string;
    is_system: boolean;
    permissions: string[];
    users_count?: number;
};

/** Kullanıcıya görev atama select'lerinde kullanılan minimal görev seçeneği. */
export type RoleOption = {
    name: string;
};
