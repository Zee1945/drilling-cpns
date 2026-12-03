export interface Account { id: number; name: string; email: string; is_admin: boolean; must_change_password: boolean }
export interface Notice { text: string; password?: string }

declare module '@inertiajs/core' {
    interface InertiaConfig {
        sharedPageProps: { user: Account | null; notice: Notice | null; open_reports: number };
    }
}
