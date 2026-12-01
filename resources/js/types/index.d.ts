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
    base_hpp: string | number;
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
    default_packaging_cost: string | number;
    default_additional_cost: string | number;
    mix_target_margin: string | number;
    mix_selling_price: string | number | null;
    is_mix_manual_price: boolean;
    is_active: boolean;
    sort_order: number;
    created_at?: string;
    updated_at?: string;
}

export interface ProductPrice {
    id: number;
    product_id: number;
    package_id: number;
    hpp_per_unit: string | number;
    packaging_cost: string | number;
    additional_cost: string | number;
    hpp_total: string | number;
    target_margin: string | number;
    recommended_price: string | number;
    selling_price: string | number;
    is_manual_price: boolean;
    is_active: boolean;
    created_at?: string;
    updated_at?: string;
}

export interface CatalogSummary {
    activeProducts: number;
    activePackages: number;
    configuredPrices: number;
    totalPriceSlots: number;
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
