<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import type { ColumnDef } from '@tanstack/vue-table';
import { h, reactive } from 'vue';
import DataTable from '@/components/app/DataTable.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import PaginationBar from '@/components/app/PaginationBar.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDateTime } from '@/lib/format';
import { index } from '@/routes/activity-log';
import type { BadgeColor, Paginated } from '@/types';

type ActivityRow = {
    id: number;
    created_at: string | null;
    log_name: string | null;
    event: string | null;
    description: string;
    causer: { id: number; name: string } | null;
    subject_type: string | null;
    subject_id: number | null;
    changes: {
        attributes?: Record<string, unknown>;
        old?: Record<string, unknown>;
    };
};

const props = defineProps<{
    activities: Paginated<ActivityRow>;
    filters: { user?: number; log?: string; from?: string; to?: string };
    users: { id: number; name: string }[];
    logNames: string[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Log Aktivitas', href: index() }],
    },
});

const form = reactive({
    user: props.filters.user ? String(props.filters.user) : '',
    log: props.filters.log ?? '',
    from: props.filters.from ?? '',
    to: props.filters.to ?? '',
});

function applyFilters(): void {
    const query = Object.fromEntries(
        Object.entries(form).filter(([, v]) => v !== ''),
    );
    router.get(index.url(), query, { preserveState: true, replace: true });
}

function resetFilters(): void {
    Object.assign(form, { user: '', log: '', from: '', to: '' });
    applyFilters();
}

const eventColor: Record<string, BadgeColor> = {
    created: 'success',
    updated: 'info',
    deleted: 'danger',
    login: 'muted',
    logout: 'muted',
};

const eventLabel: Record<string, string> = {
    created: 'Dibuat',
    updated: 'Diubah',
    deleted: 'Dihapus',
    login: 'Masuk',
    logout: 'Keluar',
};

/** Nilai log bisa berupa daftar/objek (mis. coach kompetitor); tampilkan isinya, bukan [object Object]. */
function show(value: unknown): string {
    if (value === null || value === undefined) {
        return '-';
    }

    if (Array.isArray(value)) {
        return value.length ? value.map(show).join(', ') : '-';
    }

    if (typeof value === 'object') {
        return Object.entries(value as Record<string, unknown>)
            .map(([key, item]) => `${key} ${show(item)}`)
            .join(' / ');
    }

    return String(value);
}

function describeChanges(row: ActivityRow): string {
    const attrs = row.changes?.attributes;

    if (!attrs) {
        return '';
    }

    return Object.entries(attrs)
        .map(([key, value]) => {
            const old = row.changes.old?.[key];

            return old !== undefined
                ? `${key}: ${show(old)} → ${show(value)}`
                : `${key}: ${show(value)}`;
        })
        .join(' · ');
}

const columns: ColumnDef<ActivityRow, unknown>[] = [
    {
        header: 'Waktu',
        cell: ({ row }) =>
            h(
                'span',
                { class: 'whitespace-nowrap' },
                formatDateTime(row.original.created_at),
            ),
    },
    {
        header: 'User',
        cell: ({ row }) => row.original.causer?.name ?? 'Sistem',
    },
    {
        header: 'Jenis',
        cell: ({ row }) =>
            row.original.event
                ? h(StatusBadge, {
                      label:
                          eventLabel[row.original.event] ?? row.original.event,
                      color: eventColor[row.original.event] ?? 'muted',
                  })
                : '-',
    },
    {
        header: 'Aktivitas',
        cell: ({ row }) =>
            h('div', [
                h('div', { class: 'font-medium' }, row.original.description),
                row.original.subject_type
                    ? h(
                          'div',
                          { class: 'text-xs text-muted-foreground' },
                          `${row.original.subject_type} #${row.original.subject_id}`,
                      )
                    : null,
            ]),
    },
    {
        header: 'Detail',
        cell: ({ row }) =>
            h(
                'span',
                {
                    class: 'block max-w-md min-w-64 text-xs break-words whitespace-normal text-muted-foreground',
                },
                describeChanges(row.original),
            ),
    },
];
</script>

<template>
    <Head title="Log Aktivitas" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <PageHeader
            title="Log Aktivitas"
            description="Jejak siapa melakukan apa di sistem"
        />

        <div class="rounded-xl bg-card p-4 shadow-sm md:p-5">
            <form
                class="mb-4 flex flex-wrap items-end gap-3"
                @submit.prevent="applyFilters"
            >
                <label
                    class="grid gap-1 text-xs font-bold text-muted-foreground uppercase"
                >
                    User
                    <select
                        v-model="form.user"
                        class="h-9 min-w-40 rounded-md border border-input bg-background px-3 text-sm font-normal text-foreground normal-case"
                    >
                        <option value="">Semua user</option>
                        <option
                            v-for="u in users"
                            :key="u.id"
                            :value="String(u.id)"
                        >
                            {{ u.name }}
                        </option>
                    </select>
                </label>
                <label
                    class="grid gap-1 text-xs font-bold text-muted-foreground uppercase"
                >
                    Modul
                    <select
                        v-model="form.log"
                        class="h-9 min-w-32 rounded-md border border-input bg-background px-3 text-sm font-normal text-foreground normal-case"
                    >
                        <option value="">Semua</option>
                        <option v-for="l in logNames" :key="l" :value="l">
                            {{ l }}
                        </option>
                    </select>
                </label>
                <label
                    class="grid gap-1 text-xs font-bold text-muted-foreground uppercase"
                >
                    Dari
                    <Input v-model="form.from" type="date" class="h-9" />
                </label>
                <label
                    class="grid gap-1 text-xs font-bold text-muted-foreground uppercase"
                >
                    Sampai
                    <Input v-model="form.to" type="date" class="h-9" />
                </label>
                <Button type="submit">Terapkan</Button>
                <Button type="button" variant="outline" @click="resetFilters">
                    Reset
                </Button>
            </form>

            <DataTable
                :columns="columns"
                :data="activities.data"
                empty-text="Belum ada aktivitas."
            />
            <PaginationBar :paginator="activities" />
        </div>
    </div>
</template>
