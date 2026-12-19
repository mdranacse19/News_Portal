export type User = {
    id: number;
    name: string;
    email: string;
    phone?: string | null;
    is_active?: boolean;
    last_login_at?: string | null;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Impersonation = {
    impersonator: { id: number; name: string; email: string };
    startedAt: string;
    expiresAt: string;
};

export type Auth = {
    user: User;
    roles: string[];
    permissions: string[];
    isDeveloper: boolean;
    impersonation: Impersonation | null;
};

export type ContentSettings = {
    locales: string[];
    defaultLocale: string;
    localeNames: Record<string, string>;
    frontendUrl: string;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
