import type { Role } from './domain';

export type User = {
    id: number;
    username: string;
    full_name: string | null;
    email: string | null;
    phone: string | null;
    avatar_path: string | null;
    avatar_url: string | null;
    role: Role;
    notifications_enabled: boolean;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
};

export type Auth = {
    user: User | null;
};
