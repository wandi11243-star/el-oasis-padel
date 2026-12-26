<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    CalendarClock,
    CalendarDays,
    Check,
    Copy,
    MapPin,
    MessageCircle,
    MessageCircleHeart,
    PencilLine,
    Phone,
    Search,
    Undo2,
    Users,
} from '@lucide/vue';
import { computed, reactive, ref } from 'vue';
import PageHeader from '@/components/app/PageHeader.vue';
import PaginationBar from '@/components/app/PaginationBar.vue';
import { hourRange } from '@/components/app/reservations/floor-state';
import { copyText } from '@/components/app/reservations/trial-message';
import TrialTemplateDialog from '@/components/app/reservations/TrialTemplateDialog.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import ViewToggle from '@/components/app/ViewToggle.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDate, formatDateTime, formatPhone } from '@/lib/format';
import { index, mark } from '@/routes/reservations/trials';
import type { Paginated } from '@/types';

type Tab = 'pending' | 'done' | 'upcoming';
type TrialRow = {
    id: number;
    code: string;
    date: string;
    start_hour: number;
    duration_hours: number;
    court_name: string;
    customer_id: number | null;
    customer_name: string;
    customer_phone: string | null;
    attendance: App.Enums.Attendance | null;
    followed_up_at: string | null;
    followed_up_by: string | null;
    message: string | null;
    whatsapp_url: string | null;
};

const props = defineProps<{
    filters: { tab: Tab; q: string };
    counts: Record<Tab, number>;
    trials: Paginated<TrialRow>;
    numbers: string[];
    template: string;
    defaultTemplate: string;
    clubName: string;
    can: { update: boolean; template: boolean };
}>();

const search = reactive({ q: props.filters.q });
const templateOpen = ref(false);
const copied = ref<string | null>(null);
const busy = ref<number | null>(null);
/** Baris yang WA-nya sudah dibuka di sesi ini: tombol tandai jadi utama. */
const opened = ref(new Set<number>());

const tabs = computed(() => [
    {
        value: 'pending' as Tab,
        label: `Perlu dihubungi (${props.counts.pending})`,
        icon: MessageCircle,
    },
    {
        value: 'done' as Tab,
        label: `Sudah dihubungi (${props.counts.done})`,
        icon: Check,
    },
    {
        value: 'upcoming' as Tab,
        label: `Belum main (${props.counts.upcoming})`,
        icon: CalendarClock,
    },
]);

const emptyText = computed(() => {
    if (props.filters.q) return 'Tidak ada trial yang cocok dengan pencarian.';
    return {
        pending:
            'Semua pemain trial yang sudah main sudah dihubungi. Tandai booking sebagai Trial di form booking agar muncul di sini.',
        done: 'Belum ada pemain trial yang ditandai sudah dihubungi.',
        upcoming: 'Tidak ada booking trial yang akan datang.',
    }[props.filters.tab];
});

function visit(tab: Tab, q = search.q): void {
    router.get(
        index.url({ query: { tab, q: q || undefined } }),
        {},
        { preserveScroll: true, preserveState: true },
    );
}

async function copy(key: string, text: string): Promise<void> {
    if (await copyText(text)) {
        copied.value = key;
        setTimeout(() => {
            if (copied.value === key) copied.value = null;
        }, 2000);
    }
}

function setDone(row: TrialRow, done: boolean): void {
    busy.value = row.id;
    router.post(
        mark(row.id).url,
        { done },
        { preserveScroll: true, onFinish: () => (busy.value = null) },
    );
}

function remember(row: TrialRow): void {
    opened.value = new Set(opened.value).add(row.id);
}
</script>

<template>
    <Head title="Follow-up Trial" />

    <div class="space-y-4 p-4 sm:p-6">
        <PageHeader
            title="Follow-up Trial"
            description="Pemain baru yang mencoba main. Setelah selesai main, kirim pesan WhatsApp untuk mengajak main lagi."
        >
            <Button
                v-if="can.template"
                variant="outline"
                data-test="trial-template-open"
                @click="templateOpen = true"
                ><PencilLine /> Atur template pesan</Button
            >
        </PageHeader>

        <section
            class="space-y-4 rounded-xl border bg-card p-4 shadow-sm sm:p-5"
        >
            <div class="flex flex-wrap items-center gap-2">
                <ViewToggle
                    label="Kelompok trial"
                    :options="tabs"
                    :model-value="filters.tab"
                    @update:model-value="(tab) => visit(tab)"
                />
                <form
                    class="flex min-w-0 flex-1 basis-64 gap-2"
                    @submit.prevent="visit(filters.tab)"
                >
                    <Input
                        v-model="search.q"
                        placeholder="Cari nama / kode…"
                        aria-label="Cari nama atau kode booking trial"
                        class="h-10 min-w-0"
                    />
                    <Button type="submit" variant="outline" class="h-10"
                        ><Search /> Cari</Button
                    >
                </form>
            </div>

            <div
                v-if="filters.tab === 'pending' && numbers.length > 1"
                class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-950 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-50"
                data-test="trial-broadcast"
            >
                <div class="flex min-w-0 flex-1 basis-72 items-start gap-2">
                    <Users class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                    <p>
                        <span class="font-semibold"
                            >Broadcast ke {{ numbers.length }} nomor.</span
                        >
                        Salin nomornya untuk daftar siaran WhatsApp Business.
                        Pesan di bawah sudah berisi nama dan jadwal
                        masing-masing, jadi bisa dikirim satu per satu.
                    </p>
                </div>
                <Button
                    size="sm"
                    variant="outline"
                    class="bg-white dark:bg-transparent"
                    @click="copy('numbers', numbers.join('\n'))"
                    ><Check v-if="copied === 'numbers'" /><Copy v-else />
                    {{
                        copied === 'numbers'
                            ? 'Nomor tersalin'
                            : 'Salin semua nomor'
                    }}</Button
                >
            </div>

            <p
                v-if="trials.data.length === 0"
                class="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground"
            >
                {{ emptyText }}
            </p>

            <ul v-else class="grid gap-3 lg:grid-cols-2" data-test="trial-list">
                <li
                    v-for="row in trials.data"
                    :key="row.id"
                    class="flex flex-col gap-3 rounded-xl border p-4"
                    :data-test="`trial-${row.id}`"
                >
                    <div
                        class="flex flex-wrap items-start justify-between gap-2"
                    >
                        <div class="min-w-0">
                            <p class="font-semibold">{{ row.customer_name }}</p>
                            <p class="font-mono text-xs text-muted-foreground">
                                {{ row.code }}
                            </p>
                        </div>
                        <StatusBadge
                            v-if="row.attendance"
                            enum-key="attendance"
                            :value="row.attendance"
                        />
                    </div>

                    <ul class="grid gap-1 text-sm">
                        <li class="flex items-start gap-2">
                            <CalendarDays
                                class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                                aria-hidden="true"
                            />
                            {{ formatDate(row.date) }} ·
                            {{
                                hourRange(
                                    row.start_hour,
                                    row.start_hour + row.duration_hours,
                                )
                            }}
                        </li>
                        <li class="flex items-start gap-2">
                            <MapPin
                                class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                                aria-hidden="true"
                            />
                            {{ row.court_name }}
                        </li>
                        <li class="flex items-start gap-2">
                            <Phone
                                class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <span
                                v-if="row.customer_phone"
                                :class="
                                    row.whatsapp_url || !row.message
                                        ? ''
                                        : 'text-amber-700 dark:text-amber-400'
                                "
                                >{{ formatPhone(row.customer_phone)
                                }}<template
                                    v-if="!row.whatsapp_url && row.message"
                                >
                                    · bukan nomor WA yang valid</template
                                ></span
                            >
                            <span
                                v-else
                                class="text-amber-700 dark:text-amber-400"
                                >Nomor WA belum diisi di booking</span
                            >
                        </li>
                    </ul>

                    <p
                        v-if="row.message"
                        class="line-clamp-4 rounded-lg bg-muted/60 p-3 text-sm whitespace-pre-line"
                        :title="row.message"
                    >
                        {{ row.message }}
                    </p>
                    <p
                        v-else
                        class="rounded-lg bg-muted/60 p-3 text-sm text-muted-foreground"
                    >
                        Pesan follow-up siap setelah selesai main.
                    </p>

                    <p
                        v-if="row.followed_up_at"
                        class="text-xs text-muted-foreground"
                    >
                        Dihubungi {{ formatDateTime(row.followed_up_at) }}
                        <template v-if="row.followed_up_by">
                            oleh {{ row.followed_up_by }}</template
                        >
                    </p>

                    <div
                        v-if="row.message"
                        class="mt-auto flex flex-wrap gap-2"
                    >
                        <Button
                            v-if="row.whatsapp_url"
                            as="a"
                            size="sm"
                            class="bg-emerald-600 text-white hover:bg-emerald-700"
                            :href="row.whatsapp_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            @click="remember(row)"
                            ><MessageCircleHeart /> Kirim WA</Button
                        >
                        <Button
                            size="sm"
                            variant="outline"
                            @click="copy(`msg-${row.id}`, row.message)"
                            ><Check v-if="copied === `msg-${row.id}`" /><Copy
                                v-else
                            />
                            {{
                                copied === `msg-${row.id}`
                                    ? 'Pesan tersalin'
                                    : 'Salin pesan'
                            }}</Button
                        >
                        <template v-if="can.update">
                            <Button
                                v-if="!row.followed_up_at"
                                size="sm"
                                :variant="
                                    opened.has(row.id) ? 'default' : 'ghost'
                                "
                                :disabled="busy === row.id"
                                @click="setDone(row, true)"
                                ><Check /> Tandai sudah dihubungi</Button
                            >
                            <Button
                                v-else
                                size="sm"
                                variant="ghost"
                                :disabled="busy === row.id"
                                @click="setDone(row, false)"
                                ><Undo2 /> Batalkan tanda</Button
                            >
                        </template>
                    </div>
                </li>
            </ul>

            <PaginationBar :paginator="trials" />
        </section>

        <TrialTemplateDialog
            v-if="can.template"
            v-model:open="templateOpen"
            :template="template"
            :default-template="defaultTemplate"
            :club-name="clubName"
        />
    </div>
</template>
