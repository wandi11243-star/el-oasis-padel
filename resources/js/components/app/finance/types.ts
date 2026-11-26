export type FinanceKind = 'income' | 'expenses';

export type TransactionSource = {
    module: string;
    module_label: string;
    /** Keterangan sumber; null bila data sumbernya sudah dihapus. */
    label: string | null;
    /** Hanya terisi bila akun ini boleh membuka halaman sumbernya. */
    url: string | null;
};

export type TransactionRow = {
    id: number;
    date: string;
    category_id: number;
    category: string;
    category_slug: string;
    description: string;
    amount: number;
    automatic: boolean;
    source: TransactionSource | null;
    can_edit: boolean;
};

export type CategoryOption = { id: number; name: string };

export type CategoryTotal = {
    id: number;
    name: string;
    slug: string;
    total: number;
    count: number;
};

export type FinanceOverview = {
    total: number;
    count: number;
    automatic_total: number;
    automatic_count: number;
    manual_total: number;
    manual_count: number;
    categories: CategoryTotal[];
};
