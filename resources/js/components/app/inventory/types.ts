export type StockState = 'ok' | 'low' | 'out' | 'inactive';

export type InventoryItem = {
    id: number;
    name: string;
    category: string;
    unit: string;
    location: string | null;
    available_quantity: number;
    damaged_quantity: number;
    minimum_quantity: number;
    notes: string | null;
    is_active: boolean;
    /** Ditentukan server (InventoryItem::stockState, BR-116). */
    stock_state: StockState;
};

export type InventoryMovement = {
    id: number;
    date: string;
    kind: string;
    quantity: number;
    available_after: number;
    damaged_after: number;
    notes: string;
    item: Pick<InventoryItem, 'name' | 'unit'>;
    creator: { name: string } | null;
};
