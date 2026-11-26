<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    Ban,
    CalendarDays,
    CircleCheck,
    CircleDot,
    Pencil,
    Trash2,
} from '@lucide/vue';
import { computed, reactive } from 'vue';
import PageHeader from '@/components/app/PageHeader.vue';
import PaginationBar from '@/components/app/PaginationBar.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDate, formatDateTime } from '@/lib/format';
import { index } from '@/routes/activity-log';
import type { BadgeColor, Paginated } from '@/types';

type ActivityRow = {
    id: number;
    created_at: string | null;
    day: string | null;
    module_label: string;
    event_display: { label: string; color: BadgeColor };
    event: string | null;
    description: string;
    causer: { id: number; name: string } | null;
    subject_label: string | null;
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
    logLabels: Record<string, string>;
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

const dayGroups = computed(() => {
    const groups = new Map<string | null, ActivityRow[]>();
    for (const row of props.activities.data) {
        const day = groups.get(row.day) ?? [];
        day.push(row);
        groups.set(row.day, day);
    }
    return [...groups];
});
const icons = {
    success: CircleCheck,
    info: Pencil,
    danger: Trash2,
    warning: Ban,
    muted: CircleDot,
};

function changes(row: ActivityRow) {
    const after = row.changes.attributes ?? {};
    const before = row.changes.old ?? {};
    return [...new Set([...Object.keys(after), ...Object.keys(before)])].map(
        (field) => ({
            field,
            before: before[field],
            after: after[field],
        }),
    );
}

function displayValue(value: unknown): string {
    if (value === undefined || value === null || value === '') return '—';
    if (typeof value === 'boolean') return value ? 'Ya' : 'Tidak';
    return typeof value === 'object' ? JSON.stringify(value) : String(value);
}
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
                            {{ logLabels[l] ?? l }}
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

            <p
                v-if="!activities.data.length"
                class="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground"
            >
                Belum ada aktivitas.
            </p>
            <div v-else class="space-y-5">
                <section
                    v-for="[date, day] in dayGroups"
                    :key="date ?? 'unknown'"
                    class="space-y-2"
                >
                    <h2 class="flex items-center gap-2 text-sm font-semibold">
                        <CalendarDays class="size-4 text-info" />{{
                            date ? formatDate(date) : 'Tanggal tidak tercatat'
                        }}
                    </h2>
                    <ul class="divide-y rounded-lg border">
                        <li
                            v-for="row in day"
                            :key="row.id"
                            class="flex items-start gap-3 p-3"
                        >
                            <span
                                class="grid size-9 shrink-0 place-items-center rounded-lg bg-muted text-muted-foreground"
                                ><component
                                    :is="icons[row.event_display.color]"
                                    class="size-4"
                                    aria-hidden="true"
                            /></span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p
                                        class="text-sm font-semibold break-words"
                                    >
                                        {{
                                            row.subject_label ??
                                            row.module_label
                                        }}
                                    </p>
                                    <StatusBadge v-bind="row.event_display" />
                                </div>
                                <p
                                    v-if="row.description !== row.event"
                                    class="mt-1 text-sm break-words"
                                >
                                    {{ row.description }}
                                </p>
                                <p
                                    class="mt-1 text-xs break-words text-muted-foreground"
                                >
                                    {{ row.causer?.name ?? 'Sistem' }} ·
                                    {{ formatDateTime(row.created_at) }}
                                </p>
                                <details
                                    v-if="changes(row).length"
                                    class="mt-2"
                                >
                                    <summary
                                        class="w-fit cursor-pointer text-sm font-medium text-info"
                                    >
                                        Rincian perubahan
                                    </summary>
                                    <dl
                                        class="mt-2 space-y-1 rounded-lg bg-muted/60 p-2 text-sm"
                                    >
                                        <div
                                            v-for="change in changes(row)"
                                            :key="change.field"
                                            class="grid gap-x-3 sm:grid-cols-[minmax(0,1fr)_2fr]"
                                        >
                                            <dt
                                                class="break-words text-muted-foreground"
                                            >
                                                {{
                                                    change.field.replaceAll(
                                                        '_',
                                                        ' ',
                                                    )
                                                }}
                                            </dt>
                                            <dd class="break-words">
                                                {{
                                                    displayValue(change.before)
                                                }}
                                                →
                                                {{ displayValue(change.after) }}
                                            </dd>
                                        </div>
                                    </dl>
                                </details>
                            </div>
                        </li>
                    </ul>
                </section>
            </div>
            <PaginationBar :paginator="activities" />
        </div>
    </div>
</template>
