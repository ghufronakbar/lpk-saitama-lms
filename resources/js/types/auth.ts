export type UserRole =
    | 'pimpinan'
    | 'admin'
    | 'guru'
    | 'pembimbing_asrama'
    | 'siswa';

export type User = {
    id: number;
    name: string;
    username: string;
    email: string | null;
    phone: string | null;
    role: UserRole;
    is_active: boolean;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
    roleLabel: string;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
