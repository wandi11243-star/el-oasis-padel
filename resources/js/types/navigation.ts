import type { InertiaLinkProps } from '@inertiajs/vue3';
import type { LucideIcon } from '@lucide/vue';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon;
    isActive?: boolean;
    /** Tampil jika user punya SALAH SATU permission ini (kosong = semua user). */
    permissions?: string[];
    hiddenWhen?: string[];
    /** Modul belum dibangun: label fase (mis. "Fase 1") → tampil non-aktif. */
    soon?: string;
};

export type NavGroup = {
    label: string;
    items: NavItem[];
};
