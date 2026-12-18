export type CatalogCategory = {
    id: number;
    name: string;
    items_count: number;
};

export type CatalogItem = {
    id: number;
    category_id: number;
    category_name: string | null;
    name: string;
    description: string | null;
    price_per_day: number;
    total_stock: number;
    photo_url: string | null;
    is_active: boolean;
};
