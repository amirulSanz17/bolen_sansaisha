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
    mix_selling_price: string | number | null;
    is_active: boolean;
    sort_order: number;
    created_at?: string;
    updated_at?: string;
}

export interface ProductPrice {
    id: number;
    product_id: number;
    package_id: number;
    selling_price: string | number;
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

export interface PageProps {
    auth: {
        user: User | null;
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
