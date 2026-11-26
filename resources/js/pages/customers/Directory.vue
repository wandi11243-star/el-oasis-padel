<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { UserRound, UsersRound } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import AddMemberDialog from '@/components/app/customers/AddMemberDialog.vue';
import CustomerMembershipTabs from '@/components/app/CustomerMembershipTabs.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import PaginationBar from '@/components/app/PaginationBar.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { usePermission } from '@/composables/usePermission';
import { index as communities } from '@/routes/communities';
import { index as customers } from '@/routes/customers';
import { community, index, personal } from '@/routes/customer-directory';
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
    monthlyFee: number | null;
}>();
const { can } = usePermission();
const q = ref(props.filters.q);
watch(
    () => props.filters.q,
    (value) => {
        q.value = value;
    },
);
const addKinds = computed(() =>
    props.available.filter((kind) =>
        can(kind === 'personal' ? 'member.manage' : 'community.manage'),
    ),
);
const labels = { all: 'Semua', personal: 'Personal', community: 'Komunitas' };

function detailUrl(entry: Entry): string {
    const query = {
        kind: props.filters.kind,
        q: props.filters.q || undefined,
        list_page: props.entries.current_page,
    };
    return entry.kind === 'personal'
        ? personal(entry.id, { query }).url
        : community(entry.id, { query }).url;
}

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
        <PageHeader title="Pelanggan & Member">
            <AddMemberDialog
                :kinds="addKinds"
                :preferred="filters.kind"
                :monthly-fee="monthlyFee"
            />
        </PageHeader>
        <CustomerMembershipTabs active="directory" />
        <section
            class="space-y-4 rounded-xl border bg-card p-4 shadow-sm sm:p-5"
        >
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
                aria-label="Filter kategori"
            >
                <span class="self-center text-sm text-muted-foreground"
                    >Kategori</span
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
                        :href="detailUrl(entry)"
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
            <details class="text-sm text-muted-foreground">
                <summary class="disclosure-button">
                    Pengelolaan lanjutan
                </summary>
                <div class="mt-2 flex flex-wrap gap-2">
                    <Button
                        v-if="can('customer.view')"
                        as-child
                        variant="outline"
                        size="sm"
                    >
                        <Link :href="customers().url"
                            >Data pelanggan personal</Link
                        >
                    </Button>
                    <Button
                        v-if="can('community.view')"
                        as-child
                        variant="outline"
                        size="sm"
                    >
                        <Link :href="communities().url"
                            >Pengaturan komunitas</Link
                        >
                    </Button>
                </div>
            </details>
        </section>
    </div>
</template>
