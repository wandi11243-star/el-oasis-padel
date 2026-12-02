export type User = {
    id: number;
    name: string;
    username: string;
    email: string | null;
    phone?: string | null;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_confirmed_at?: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type AuthRole = {
    name: string;
    label: string;
};

export type Auth = {
    user: User;
    role: AuthRole | null;
    /** Nama permission efektif — hanya untuk menyembunyikan UI (otorisasi tetap di server). */
    permissions: string[];
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
