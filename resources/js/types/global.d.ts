declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            flash: { sukses?: string | null };
            [key: string]: unknown;
        };
    }
}

export {};
