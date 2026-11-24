export type CategoryShare = {
    category_id: number;
    name: string;
    slug: string;
    amount: number;
    share: number;
};
export type MonthlyFinance = {
    month: string;
    label: string;
    income: number;
    expense: number;
    profit: number;
    cumulative_profit: number;
};
export type FinanceStatement = {
    revenue: number;
    expenses: number;
    profit: number;
    margin: number | null;
    income: CategoryShare[];
    expense: CategoryShare[];
};
export type LedgerRow = {
    id: number;
    date: string;
    type: App.Enums.TransactionType;
    category: string;
    description: string;
    amount: number;
    source_label: string | null;
};
