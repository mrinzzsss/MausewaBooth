export type User = {
    id: number;
    name: string;
    email: string;
    phone?: string | null;
    role: 'tenant' | 'admin';
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type AuthPermissions = {
    accessAdmin: boolean;
    accessTenant: boolean;
};

export type Auth = {
    user: User;
    can?: AuthPermissions;
};
