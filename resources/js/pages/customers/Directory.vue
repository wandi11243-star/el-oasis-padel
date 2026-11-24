<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { UserRound, UsersRound } from '@lucide/vue';
import { ref } from 'vue';
import CustomerMembershipTabs from '@/components/app/CustomerMembershipTabs.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import PaginationBar from '@/components/app/PaginationBar.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { usePermission } from '@/composables/usePermission';
import {
    create,
    index as communities,
    show as community,
} from '@/routes/communities';
import { index as customers, show as customer } from '@/routes/customers';
import { index } from '@/routes/customer-directory';
import type { Paginated } from '@/types';

type Entry = {
    id: number;
    name: string;
    kind: 'personal' | 'community';
    city: string | null;
    status: string | null;
};
const props = defineProps<{
    entries: Paginated<Entry>;
    filters: { q: string; kind: string };
    available: Entry['kind'][];
}>();
const { can } = usePermission();
const q = ref(props.filters.q);
const labels = { all: 'Semua', personal: 'Personal', community: 'Komunitas' };

function search(kind = props.filters.kind): void {
    router.get(
        index().url,
        { kind, q: q.value || undefined },
        { preserveScroll: true, preserveState: true },
    );
}
</script>

<template>
    <Head title="Pelanggan & Member" />
    <div class="space-y-5 p-4 sm:p-6">
        <PageHeader title="Pelanggan & Member" />
        <CustomerMembershipTabs active="directory" />
        <section
            class="space-y-4 rounded-xl border bg-card p-4 shadow-sm sm:p-5"
        >
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-semibold">Direktori</h2>
                <div class="flex flex-wrap gap-2">
                    <Button
                        v-if="can('customer.view')"
                        as-child
                        variant="outline"
                        size="sm"
                        ><Link :href="customers().url"
                            >Kelola personal</Link
                        ></Button
                    >
                    <Button
                        v-if="can('community.view')"
                        as-child
                        variant="outline"
                        size="sm"
                        ><Link :href="communities().url"
                            >Kelola komunitas</Link
                        ></Button
                    >
                    <Button v-if="can('community.manage')" as-child size="sm"
                        ><Link :href="create().url"
                            >Tambah komunitas</Link
                        ></Button
                    >
                </div>
            </div>
            <form class="flex flex-wrap gap-2" @submit.prevent="search()">
                <Input
                    v-model="q"
                    aria-label="Cari nama atau kota komunitas"
                    placeholder="Cari nama atau kota komunitas"
                    class="w-full sm:w-72"
                />
                <Button type="submit" variant="outline">Cari</Button>
            </form>
            <div
                v-if="available.length > 1"
                class="flex flex-wrap gap-2"
                aria-label="Jenis profil"
            >
                <Button
                    v-for="kind in ['all', ...available] as const"
                    :key="kind"
                    :variant="filters.kind === kind ? 'default' : 'outline'"
                    size="sm"
                    :aria-pressed="filters.kind === kind"
                    @click="search(kind)"
                    >{{ labels[kind] }}</Button
                >
            </div>
            <p
                v-if="!entries.data.length"
                class="rounded-md border p-4 text-sm text-muted-foreground"
            >
                Belum ada hasil untuk pencarian ini.
            </p>
            <ul v-else class="divide-y rounded-lg border">
                <li
                    v-for="entry in entries.data"
                    :key="entry.kind + ':' + entry.id"
                >
                    <Link
                        :href="
                            entry.kind === 'personal'
                                ? customer(entry.id).url
                                : community(entry.id).url
                        "
                        class="flex flex-wrap items-center gap-3 p-3 hover:bg-muted/60"
                    >
                        <span
                            class="grid size-9 shrink-0 place-items-center rounded-lg bg-primary/10 text-primary"
                            ><component
                                :is="
                                    entry.kind === 'personal'
                                        ? UserRound
                                        : UsersRound
                                "
                                class="size-4"
                                aria-hidden="true"
                        /></span>
                        <span class="min-w-0 flex-1 break-words"
                            ><span class="block font-medium">{{
                                entry.name
                            }}</span
                            ><span
                                v-if="entry.city"
                                class="text-sm text-muted-foreground"
                                >{{ entry.city }}</span
                            ></span
                        >
                        <span class="rounded-full bg-muted px-2 py-1 text-xs">{{
                            labels[entry.kind]
                        }}</span>
                        <span
                            v-if="entry.status"
                            class="text-xs text-muted-foreground capitalize"
                            >{{ entry.status }}</span
                        >
                    </Link>
                </li>
            </ul>
            <PaginationBar :paginator="entries" />
        </section>
    </div>
</template>
