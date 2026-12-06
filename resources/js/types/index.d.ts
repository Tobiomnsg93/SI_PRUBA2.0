export interface User {
    id: number;
    name: string;
    email: string;
    email_verified_at?: string;
    nim?: string;
    aktif?: boolean;
    role?: 'mahasiswa' | 'tu' | 'admin';
}

export type PageProps<
    T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
    auth: {
        user: User;
    };
};
