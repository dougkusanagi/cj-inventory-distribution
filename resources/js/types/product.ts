export type ProductImage = {
    id: number;
    url: string;
    thumb_url: string | null;
    name: string;
};

export type StockOfferType = 'replenishment' | 'new_grade' | 'broken_grade';

export type StockOfferVolumeItem = {
    id: number;
    size: string;
    sort_order: number;
    is_active: boolean;
    quantity: number | null;
};

export type StockOfferVolume = {
    id: number;
    sort_order: number;
    total_quantity: number;
    is_locked?: boolean;
    code?: string;
    stock_version?: number;
    can_recount?: boolean;
    status?: string;
    offer_type?: string;
    items: StockOfferVolumeItem[];
};

export type Product = {
    id: number;
    code: string;
    model: string | null;
    name: string;
    wash_type_id?: number | null;
    wash_type?: WashType | null;
    category_id: number | null;
    category: Category | null;
    product_model_id?: number | null;
    product_color_id?: number | null;
    variants?: ProductVariant[];
    line: ProductLine | null;
    is_active: boolean;
    images: ProductImage[];
    notes: string | null;
    available_for_distribution?: boolean;
    distribution_status?: string;
    stock_offer_type?: StockOfferType | null;
    total_quantity?: number | null;
    physical_quantity?: number;
    available_quantity?: number;
    reserved_quantity?: number;
    consumed_quantity?: number;
    stock_volume_count: number;
    physical_stock_volume_count?: number;
    available_stock_volume_count?: number;
    stock_volumes: StockOfferVolume[];
    created_at: string | null;
    updated_at: string | null;
};

export type ProductLine = 'slim' | 'plus';

export type ProductVariant = {
    id: number;
    size: string;
    sku: string;
};

export type ProductSkuOptions = {
    models: {
        id: number;
        code: string;
        name: string;
        is_active: boolean;
        category_ids: number[];
    }[];
    colors: { id: number; name: string; is_active: boolean }[];
    appearances: {
        product_color_id: number;
        wash_type_id: number;
        code: string;
    }[];
    sizes: { size: string; code: string }[];
};

export type Category = {
    sku_code?: string | null;
    id: number;
    name: string;
    is_active: boolean;
    slug?: string;
    products_count?: number;
};

export type WashType = {
    product_appearances_count?: number;
    id: number;
    name: string;
    is_active: boolean;
    slug?: string;
    products_count?: number;
};

export type OrderStatus = 'pending' | 'completed' | 'canceled';

export type OrderItem = {
    id: number;
    product_code: string;
    product_name: string;
    product_model: string | null;
    image: string | null;
    category: string | null;
    line: ProductLine | null;
    offer_type: StockOfferType;
    volume_code: string;
    total_quantity: number;
    sizes: Array<{ size: string; quantity: number | null }>;
    separated_at: string | null;
    checked_at: string | null;
    divergence_note: string | null;
    divergence_resolved_at: string | null;
    missing_at_receipt?: boolean;
};

export type OrderEvent = {
    id: number;
    event: string;
    event_label: string;
    reason: string | null;
    actor: string | null;
    created_at: string;
};

export type Order = {
    id: number;
    code: string;
    store_name: string;
    requester_name: string;
    whatsapp?: string | null;
    notes?: string | null;
    cancellation_reason?: string | null;
    status: OrderStatus;
    status_label: string;
    items_count: number;
    total_quantity: number;
    progress?: {
        separated: number;
        checked: number;
        divergences: number;
    };
    submitted_at: string;
    completed_at?: string | null;
    received_at?: string | null;
    receipt_note?: string | null;
    canceled_at?: string | null;
    items?: OrderItem[];
    events?: OrderEvent[];
};

export type AvailableOrderVolume = {
    id: number;
    code: string;
    total_quantity: number;
    product: {
        code: string;
        name: string;
        model: string | null;
        category: string | null;
    };
    sizes: Array<{ size: string; quantity: number | null }>;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginated<T> = {
    data: T[];
    links: PaginationLink[];
    meta: {
        current_page: number;
        last_page: number;
        total: number;
    };
};

export type DashboardStats = {
    total: number;
    withPhotos: number;
    withSizes: number;
    activeOffers: number;
    stockUnits: number;
    reservedStockUnits: number;
    pendingOrders: number;
    ordersWithDivergences: number;
};
