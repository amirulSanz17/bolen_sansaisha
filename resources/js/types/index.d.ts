export interface User {
    id: number;
    name: string;
    email: string;
    role: 'owner' | 'staff';
    is_active: boolean;
    created_at?: string;
    updated_at?: string;
}

export interface Product {
    id: number;
    name: string;
    description: string | null;
    base_hpp?: string | number;
    is_active: boolean;
    sort_order: number;
    configured_prices_count?: number;
    created_at?: string;
    updated_at?: string;
}

export interface ProductPackage {
    id: number;
    name: string;
    quantity: number;
    allow_mix: boolean;
    default_packaging_cost?: string | number;
    default_additional_cost?: string | number;
    mix_target_margin?: string | number;
    mix_selling_price: string | number | null;
    is_mix_manual_price?: boolean;
    is_active: boolean;
    sort_order: number;
    created_at?: string;
    updated_at?: string;
}

export interface ProductPrice {
    id: number;
    product_id: number;
    package_id: number;
    hpp_per_unit?: string | number;
    packaging_cost?: string | number;
    additional_cost?: string | number;
    hpp_total?: string | number;
    target_margin?: string | number;
    recommended_price?: string | number;
    selling_price: string | number;
    is_manual_price?: boolean;
    is_active: boolean;
    created_at?: string;
    updated_at?: string;
}

export interface CustomerAddress {
    id: number;
    customer_id: number;
    label: string | null;
    address: string;
    is_default: boolean;
}

export interface Customer {
    id: number;
    name: string;
    phone: string | null;
    notes?: string | null;
    addresses?: CustomerAddress[];
    orders_count?: number;
}

export interface OrderItemMix {
    id: number;
    order_item_id: number;
    product_id: number | null;
    product_name_snapshot: string;
    quantity: number;
    hpp_per_unit_snapshot?: string | number;
}

export interface OrderItem {
    id: number;
    order_id: number;
    product_id: number | null;
    package_id: number;
    product_name_snapshot: string;
    package_name_snapshot: string;
    package_qty_snapshot: number;
    is_mix: boolean;
    quantity: number;
    unit_price_snapshot: string | number;
    hpp_snapshot?: string | number;
    subtotal: string | number;
    notes: string | null;
    mix_items?: OrderItemMix[];
}

export interface OrderStatusHistory {
    id: number;
    order_id: number;
    user_id: number | null;
    old_status: string | null;
    new_status: string;
    notes: string | null;
    created_at: string;
    user?: {
        id: number;
        name: string;
    } | null;
}

export interface Delivery {
    id: number;
    order_id: number;
    delivery_method: 'pickup' | 'delivery';
    address_id: number | null;
    delivery_address: string | null;
    delivery_status: 'menunggu' | 'siap' | 'selesai';
    delivered_at: string | null;
    notes: string | null;
}

export type OrderStatus =
    | 'pending'
    | 'dikonfirmasi'
    | 'diproses'
    | 'siap'
    | 'diserahkan'
    | 'selesai'
    | 'dibatalkan';

export type PaymentStatus = 'belum_dibayar' | 'dp_sebagian' | 'lunas' | 'refund';

export type PaymentType = 'lunas' | 'dp' | 'pelunasan' | 'refund';
export type PaymentMethod = 'tunai' | 'transfer' | 'qris' | 'lainnya';

export interface Payment {
    id: number;
    order_id: number;
    user_id: number;
    payment_type: PaymentType;
    payment_method: PaymentMethod;
    amount: string | number;
    payment_date: string;
    notes: string | null;
    created_at: string;
    user?: {
        id: number;
        name: string;
    } | null;
    order?: Order;
}

export interface Order {
    id: number;
    order_number: string;
    type: 'pos' | 'po';
    customer_id: number | null;
    user_id: number;
    order_date: string;
    delivery_date: string | null;
    delivery_time: string | null;
    status: OrderStatus;
    payment_status: PaymentStatus;
    notes: string | null;
    subtotal: string | number;
    discount: string | number;
    total_amount: string | number;
    amount_paid: string | number;
    amount_due: string | number;
    customer?: Customer | null;
    user?: { id: number; name: string; role?: string } | null;
    items?: OrderItem[];
    items_count?: number;
    delivery?: Delivery | null;
    payments?: Payment[];
    status_histories?: OrderStatusHistory[];
}

export interface CatalogSummary {
    activeProducts: number;
    activePackages: number;
    configuredPrices: number;
    totalPriceSlots: number;
}

export interface OperationalSummary {
    todayOrders: number;
    tomorrowOrders: number;
    nextSevenDaysOrders: number;
    overdueOrders: number;
    readyOrders: number;
    todayRevenue: string | number;
    todayPaymentsReceived: string | number;
    activePreOrders: number;
    totalReceivable: string | number;
    reminders: DashboardReminder[];
}

export interface DashboardReminder {
    id: number;
    order_number: string;
    customer_name: string;
    delivery_date: string | null;
    delivery_time: string | null;
    kind: 'overdue' | 'ready' | 'tomorrow';
}

export interface CalendarOrder {
    id: number;
    order_number: string;
    type: 'pos' | 'po';
    customer_name: string;
    delivery_time: string | null;
    status: OrderStatus;
    payment_status: PaymentStatus;
    delivery_status: Delivery['delivery_status'] | null;
}

export interface CalendarDay {
    date: string;
    day: number;
    isToday: boolean;
    isCurrentMonth: boolean;
    orders: CalendarOrder[];
}

export interface ExpenseCategory {
    id: number;
    name: string;
    is_active: boolean;
    sort_order: number;
}

export interface ExpenseRecord {
    id: number;
    expense_category_id: number;
    user_id: number;
    amount: string | number;
    description: string;
    expense_date: string;
    notes: string | null;
    category?: Pick<ExpenseCategory, 'id' | 'name'>;
    user?: Pick<User, 'id' | 'name'>;
}

export interface InternalNotification {
    id: number;
    event_type: string;
    title: string;
    summary: string;
    priority: 'normal' | 'high';
    read_at: string | null;
    created_at: string;
    order_number?: string | null;
    order_url: string | null;
}

export interface PageProps {
    auth: {
        user: User | null;
    };
    notificationSummary: {
        unread_count: number;
        recent: InternalNotification[];
    };
    flash: {
        success?: string;
        error?: string;
    };
    [key: string]: unknown;
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: PageProps;
    }
}

declare global {
    interface Window {
        axios: typeof import('axios').default;
    }
}
