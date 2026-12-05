export type UserRole = 'owner' | 'agent' | 'customer';
export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    role: UserRole;
    email_verified_at?: string;
};

export type Company = {
    id: number;
    name: string;
    slug: string;
    logo_path?: string;
};

export type Auth = {
    user: User | null;
    company: Company | null;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
