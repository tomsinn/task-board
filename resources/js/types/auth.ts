import type { AppNotificationsState } from './notifications';

export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export interface Auth {
    user: User | null;
    roles: string[];
    permissions: string[];
}

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

/**
 * A team summary exposed by the HandleInertiaRequests shared props.
 */
export type SharedTeam = {
    id: number;
    name: string;
};

export interface PageProps {
    auth: Auth;
    notifications?: AppNotificationsState;
    teams?: SharedTeam[];
    [key: string]: unknown;
}

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
