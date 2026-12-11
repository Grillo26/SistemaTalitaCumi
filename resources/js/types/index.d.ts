export interface User {
    id: number
    name: string
    email: string
    first_name: string | null
    last_name: string | null
    email_verified_at: string | null
    created_at: string
    updated_at: string
}

export interface SharedData {
    appName: string
    auth: {
        user: User | null
    }
    flash: {
        success?: string | null
        error?: string | null
    }
    title?: string
    [key: string]: unknown
}

export type PageProps<T extends Record<string, unknown> = Record<string, unknown>> = SharedData & T
