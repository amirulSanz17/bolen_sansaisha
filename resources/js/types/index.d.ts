export interface User {
    id: number;
    name: string;
    email: string;
    role: 'owner' | 'staff';
    is_active: boolean;
    created_at?: string;
    updated_at?: string;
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
