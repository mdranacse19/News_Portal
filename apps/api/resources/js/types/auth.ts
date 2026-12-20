export type User = {
    id: number;
    name: string;
    email: string;
    phone?: string | null;
    is_active?: boolean;
    email_notifications?: boolean;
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

export type ContentLanguage = {
    code: string;
    /** Native name, e.g. "বাংলা". */
    name: string;
    english_name: string;
    /** BCP 47 tag, e.g. "bn-BD". */
    language: string;
    dir: 'ltr' | 'rtl';
    script: string | null;
    font_stack: string | null;
    number_system: string | null;
    /** Languages tried, in order, when a text is missing. */
    fallbacks: string[];
    status: 'active' | 'editorial' | 'archived';
    is_default: boolean;
};

export type ContentSettings = {
    locales: string[];
    defaultLocale: string;
    localeNames: Record<string, string>;
    languages: ContentLanguage[];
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
