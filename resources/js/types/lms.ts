/** siap = built, rencana = Fase 1 (planned), segera = Coming Soon (Fase 2–3). */
export type ModuleStatus = 'siap' | 'rencana' | 'segera';

export type NavModule = {
    key: string;
    title: string;
    href: string;
    icon: string;
    status: ModuleStatus;
    phase: string;
};

export type NavGroup = {
    key: string;
    title: string;
    items: NavModule[];
};

export type Option<T = string | number> = {
    value: T;
    label: string;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    from: number | null;
    to: number | null;
    total: number;
    links: PaginationLink[];
    prev_page_url: string | null;
    next_page_url: string | null;
};

export type LifecycleStatus =
    | 'aktif'
    | 'direkomendasikan'
    | 'seleksi'
    | 'lolos_seleksi'
    | 'pelatihan_pemerintah'
    | 'berangkat'
    | 'di_jepang'
    | 'alumni'
    | 'berhenti';
