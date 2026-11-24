<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import CustomerMembershipTabs from '@/components/app/CustomerMembershipTabs.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import PaginationBar from '@/components/app/PaginationBar.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { usePermission } from '@/composables/usePermission';
import { create, index, show } from '@/routes/communities';
import type { Paginated } from '@/types';

type CommunityRow = {
    id: number;
    name: string;
    city: string;
    area: string | null;
    status: string;
    instagram: string | null;
    tiktok: string | null;
    usual_venues: string[] | null;
    member_estimate: number | null;
    last_play: string | null;
    play_count: number;
    leader_name: string | null;
    leader_phone?: string | null;
};
const props = defineProps<{
    communities: Paginated<CommunityRow>;
    filters: { q?: string; status?: string };
    statuses: string[];
}>();
const filters = reactive({
    q: props.filters.q ?? '',
    status: props.filters.status ?? '',
});
const { can } = usePermission();

function filter(): void {
    router.get(index().url, { ...filters }, { preserveState: true });
}
</script>

<template>
    <Head title="Komunitas" />
    <div class="space-y-5 p-4 sm:p-6">
        <PageHeader title="Pelanggan & Member" />
        <CustomerMembershipTabs active="communities" />
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-semibold">Komunitas</h2>
            <Button v-if="can('community.manage')" as-child>
                <Link :href="create().url">Tambah komunitas</Link>
            </Button>
        </div>
        <form class="flex flex-wrap gap-2" @submit.prevent="filter">
            <Input
                v-model="filters.q"
                class="w-full sm:w-64"
                aria-label="Cari nama, kota, pengurus, atau venue"
                placeholder="Cari nama, kota, pengurus, atau venue"
            />
            <select
                v-model="filters.status"
                aria-label="Status komunitas"
                class="h-9 rounded-md border bg-background px-3 text-sm"
            >
                <option value="">Semua status</option>
                <option
                    v-for="status in statuses"
                    :key="status"
                    :value="status"
                >
                    {{ status }}
                </option>
            </select>
            <Button type="submit" variant="outline">Terapkan</Button>
        </form>
        <ul
            v-if="communities.data.length"
            class="divide-y rounded-lg border bg-card"
        >
            <li v-for="item in communities.data" :key="item.id">
                <Link
                    :href="show(item.id).url"
                    class="flex flex-wrap items-center justify-between gap-2 p-4 hover:bg-muted/60"
                >
                    <span class="min-w-0 break-words">
                        <span class="block font-medium">{{ item.name }}</span>
                        <span class="text-sm text-muted-foreground">{{
                            [item.city, item.area]
                                .filter(Boolean)
                                .join(' · ') || 'Lokasi belum diisi'
                        }}</span>
                        <span v-if="item.leader_name" class="block text-sm"
                            >Ketua: {{ item.leader_name
                            }}<span v-if="item.leader_phone">
                                · {{ item.leader_phone }}</span
                            ></span
                        >
                        <span
                            v-if="item.usual_venues?.length"
                            class="block text-sm text-muted-foreground"
                            >Biasa main di
                            {{ item.usual_venues.join(', ') }}</span
                        >
                        <span class="block text-sm text-muted-foreground">{{
                            item.last_play
                                ? 'Terakhir main ' +
                                  item.last_play +
                                  ' · ' +
                                  item.play_count +
                                  ' kali'
                                : 'Belum pernah main'
                        }}</span>
                    </span>
                    <span
                        class="rounded-full bg-muted px-2.5 py-0.5 text-sm capitalize"
                        >{{ item.status }}</span
                    >
                </Link>
            </li>
        </ul>
        <p v-else class="rounded-lg border p-6 text-sm text-muted-foreground">
            Tidak ada komunitas yang ditemukan.
        </p>
        <PaginationBar :paginator="communities" />
    </div>
</template>
