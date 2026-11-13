<script setup lang="ts">
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import PaginationBar from '@/components/app/PaginationBar.vue';
import AcademyRequestContact from './AcademyRequestContact.vue';
import { LABELS } from './types';
import type { AcademyRequest, Workspace } from './types';
import { index } from '@/routes/academy';
import { formatDate } from '@/lib/format';
const props = defineProps<{ workspace: Workspace }>();
defineEmits<{ reply: [request: AcademyRequest] }>();
const search = ref(props.workspace.requestFilters.request_q);
const status = ref(props.workspace.requestFilters.request_status);
function filter() {
    router.get(
        index().url,
        {
            section: 'requests',
            request_q: search.value,
            request_status: status.value,
        },
        { preserveState: true, replace: true },
    );
}
</script>
<template>
    <form class="flex flex-wrap gap-3" @submit.prevent="filter">
        <Input
            v-model="search"
            class="max-w-sm"
            placeholder="Cari nama atau WhatsApp"
            aria-label="Cari permintaan"
        /><select
            v-model="status"
            class="rounded-md border bg-background px-3 text-sm"
            aria-label="Status permintaan"
        >
            <option value="all">Semua status</option>
            <option value="pending">Menunggu</option>
            <option value="approved">Disetujui</option>
            <option value="rejected">Ditolak</option></select
        ><Button type="submit" variant="outline">Terapkan</Button>
    </form>
    <div class="mt-4 divide-y rounded-xl border bg-card p-4">
        <article
            v-for="r in workspace.requestsPage?.data"
            :key="r.id"
            class="flex flex-col justify-between gap-3 py-4 sm:flex-row"
        >
            <div>
                <b
                    >{{
                        r.name ??
                        workspace.students.find((s) => s.id === r.student_id)
                            ?.name ??
                        'Murid'
                    }}
                    · {{ LABELS[r.type] }}</b
                >
                <p class="text-sm text-muted-foreground">
                    {{ r.phone }} · {{ formatDate(r.created_at) }}
                </p>
                <p class="text-sm">{{ r.reason ?? r.experience }}</p>
                <p v-if="r.response" class="mt-2 text-sm">
                    Tanggapan: {{ r.response }}
                </p>
                <span class="text-xs font-semibold">{{
                    LABELS[r.status]
                }}</span>
            </div>
            <div class="flex flex-wrap items-start gap-2">
                <AcademyRequestContact :contact="r.whatsapp_contact" /><Button
                    v-if="workspace.can.manage && r.status === 'pending'"
                    size="sm"
                    @click="$emit('reply', r)"
                    >Tanggapi</Button
                ><Button
                    v-if="
                        r.student_id &&
                        r.type === 'prospect' &&
                        r.status === 'approved'
                    "
                    as-child
                    size="sm"
                    variant="outline"
                    ><a :href="index({ query: { section: 'students' } }).url"
                        >Lihat murid</a
                    ></Button
                >
            </div>
        </article>
        <p
            v-if="!workspace.requestsPage?.data.length"
            class="py-8 text-center text-sm text-muted-foreground"
        >
            Tidak ada permintaan sesuai filter.
        </p>
    </div>
    <PaginationBar
        v-if="workspace.requestsPage"
        :paginator="workspace.requestsPage"
    />
</template>
