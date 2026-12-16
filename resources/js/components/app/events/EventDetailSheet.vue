<script setup lang="ts">
import {
    Banknote,
    CalendarDays,
    Contact,
    GraduationCap,
    Link2,
    MapPin,
    Pencil,
    Ticket,
    Trash2,
    Users,
    UsersRound,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import IconBadge from '@/components/app/IconBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { useEnums } from '@/composables/useEnums';
import { communityWhatsApp } from '@/lib/community-links';
import { formatPhone, formatRupiah } from '@/lib/format';
import {
    eventCourts,
    eventDates,
    eventFee,
    eventHours,
    eventParticipants,
    showsRegistration,
    STATUS_LOOK,
    TYPE_LOOK,
    VISIBILITY_LOOK,
} from './event-look';
import type { EventAbilities, EventRow } from './types';

/** Rincian satu event tanpa membuka form ubah; aksi mengikuti izin. */
const props = defineProps<{
    event: EventRow | null;
    open: boolean;
    can: EventAbilities;
    academyUrl: string;
    /** Penolakan server, mis. event berkeuangan tidak boleh dihapus. */
    error: string | null;
}>();
const emit = defineEmits<{
    close: [];
    edit: [event: EventRow];
    operations: [event: EventRow];
    delete: [event: EventRow];
}>();

const { label } = useEnums();
const copied = ref(false);
watch(
    () => props.event?.id,
    () => {
        copied.value = false;
    },
);

const whatsapp = computed(() => communityWhatsApp(props.event?.client_phone));

const money = computed(() => {
    const event = props.event;
    if (!props.can.finance || !event || event.budget === undefined) return [];

    return [
        { label: 'Anggaran biaya', value: event.budget },
        { label: 'Uang diterima', value: event.received_amount ?? 0 },
        { label: 'Biaya aktual', value: event.spent_amount ?? 0 },
        {
            label: 'Saldo aktual',
            value: (event.received_amount ?? 0) - (event.spent_amount ?? 0),
        },
        {
            label: 'Proyeksi (bukan uang masuk)',
            value: event.projected_income ?? 0,
        },
    ];
});

async function copyLink(): Promise<void> {
    try {
        await navigator.clipboard.writeText(window.location.href);
        copied.value = true;
    } catch {
        // Tanpa izin papan klip, tautannya tetap ada di bilah alamat.
        copied.value = false;
    }
}
</script>

<template>
    <Sheet :open="open" @update:open="(value) => !value && emit('close')">
        <SheetContent
            side="right"
            class="w-full gap-0 overflow-y-auto sm:max-w-lg [&>button:last-child]:rounded-full [&>button:last-child]:bg-white [&>button:last-child]:p-1.5 [&>button:last-child]:text-slate-900 [&>button:last-child]:opacity-100 [&>button:last-child]:shadow"
        >
            <template v-if="event">
                <img
                    v-if="event.poster_url"
                    :src="event.poster_url"
                    :alt="`Poster ${event.name}`"
                    class="max-h-[46vh] w-full shrink-0 bg-muted object-contain"
                    data-test="event-detail-poster"
                />
                <SheetHeader
                    class="gap-2 p-5 pr-14 text-white"
                    :class="TYPE_LOOK[event.type].band"
                >
                    <p class="flex items-center gap-2 text-sm font-bold">
                        <component
                            :is="TYPE_LOOK[event.type].icon"
                            class="size-5"
                            aria-hidden="true"
                        />
                        {{ label('eventType', event.type) }}
                    </p>
                    <SheetTitle class="text-2xl break-words text-white">{{
                        event.name
                    }}</SheetTitle>
                    <SheetDescription class="text-white/90">
                        {{ eventDates(event) }}
                    </SheetDescription>
                </SheetHeader>

                <div class="space-y-5 p-5" data-test="event-detail">
                    <div class="flex flex-wrap gap-2">
                        <IconBadge
                            :icon="STATUS_LOOK[event.status].icon"
                            :tone="STATUS_LOOK[event.status].tone"
                            >{{ label('eventStatus', event.status) }}</IconBadge
                        >
                        <IconBadge
                            v-if="event.visibility !== 'public'"
                            :icon="VISIBILITY_LOOK[event.visibility].icon"
                            :tone="VISIBILITY_LOOK[event.visibility].tone"
                            >{{
                                label('eventVisibility', event.visibility)
                            }}</IconBadge
                        >
                        <IconBadge
                            v-if="event.academy_tournament_id"
                            :icon="GraduationCap"
                            tone="info"
                            >Terhubung Academy</IconBadge
                        >
                    </div>

                    <p
                        v-if="error"
                        role="alert"
                        class="rounded-lg border border-destructive/30 p-3 text-sm text-destructive"
                    >
                        {{ error }}
                    </p>

                    <ul class="grid gap-3 text-sm">
                        <li class="flex gap-3">
                            <CalendarDays
                                class="size-5 shrink-0 text-primary"
                                aria-hidden="true"
                            />
                            <span
                                ><b class="block">{{ eventDates(event) }}</b
                                >{{
                                    eventHours(event) ?? 'Jam belum ditentukan'
                                }}</span
                            >
                        </li>
                        <li class="flex gap-3">
                            <MapPin
                                class="size-5 shrink-0 text-primary"
                                aria-hidden="true"
                            />
                            <span>{{ eventCourts(event.court_names) }}</span>
                        </li>
                        <li
                            v-if="event.client_name || event.client_phone"
                            class="flex gap-3"
                            data-test="event-client"
                        >
                            <Contact
                                class="size-5 shrink-0 text-primary"
                                aria-hidden="true"
                            />
                            <span class="min-w-0 break-words"
                                ><b class="block">{{
                                    event.client_name || 'Klien'
                                }}</b
                                ><a
                                    v-if="whatsapp"
                                    :href="whatsapp"
                                    target="_blank"
                                    rel="noopener"
                                    class="underline underline-offset-4"
                                    >WhatsApp
                                    {{ formatPhone(event.client_phone) }}</a
                                ><template v-else>{{
                                    event.client_phone
                                }}</template></span
                            >
                        </li>
                        <li
                            v-if="event.visibility === 'public'"
                            class="flex gap-3"
                        >
                            <UsersRound
                                class="size-5 shrink-0 text-primary"
                                aria-hidden="true"
                            />
                            <span>{{
                                event.audience === 'academy'
                                    ? 'Murid Academy'
                                    : 'Umum / peserta luar'
                            }}</span>
                        </li>
                        <li
                            v-if="event.visibility === 'public'"
                            class="flex gap-3"
                        >
                            <Ticket
                                class="size-5 shrink-0 text-primary"
                                aria-hidden="true"
                            />
                            <span v-if="event.registration_fee === null"
                                >Biaya daftar belum diisi</span
                            >
                            <span v-else
                                >Biaya daftar:
                                <b>{{
                                    eventFee(event.registration_fee)
                                }}</b></span
                            >
                        </li>
                        <li v-if="showsRegistration(event)" class="flex gap-3">
                            <Users
                                class="size-5 shrink-0 text-primary"
                                aria-hidden="true"
                            />
                            <span class="min-w-0 flex-1">
                                {{ eventParticipants(event) }}
                                <span
                                    v-if="
                                        event.target_participants &&
                                        (event.visibility === 'public' ||
                                            event.registered_count)
                                    "
                                    class="mt-1 block h-2 overflow-hidden rounded-full bg-muted"
                                    aria-hidden="true"
                                >
                                    <span
                                        class="block h-full rounded-full bg-success"
                                        :style="{
                                            width: `${Math.min(100, (event.registered_count / event.target_participants) * 100)}%`,
                                        }"
                                    />
                                </span>
                            </span>
                        </li>
                    </ul>

                    <section v-if="event.description" class="space-y-1">
                        <h3 class="text-sm font-bold">Catatan</h3>
                        <p class="text-sm break-words whitespace-pre-line">
                            {{ event.description }}
                        </p>
                    </section>

                    <section
                        v-if="money.length"
                        class="space-y-2 rounded-xl border p-3"
                        data-test="event-detail-finance"
                    >
                        <h3 class="flex items-center gap-2 text-sm font-bold">
                            <Banknote
                                class="size-4 text-success"
                                aria-hidden="true"
                            />
                            Keuangan event
                        </h3>
                        <dl class="grid gap-1 text-sm">
                            <div
                                v-for="line in money"
                                :key="line.label"
                                class="flex justify-between gap-3"
                            >
                                <dt class="text-muted-foreground">
                                    {{ line.label }}
                                </dt>
                                <dd class="font-bold tabular-nums">
                                    {{ formatRupiah(line.value) }}
                                </dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-muted-foreground">Sponsor</dt>
                                <dd class="text-right font-bold break-words">
                                    {{ event.sponsor || '—' }}
                                </dd>
                            </div>
                        </dl>
                        <p
                            v-if="event.posted"
                            class="text-xs text-success-strong"
                        >
                            Sudah tercatat di Keuangan.
                        </p>
                    </section>

                    <div class="flex flex-wrap gap-2 border-t pt-4">
                        <Button
                            v-if="can.manage"
                            type="button"
                            @click="emit('edit', event)"
                            ><Pencil /> Ubah</Button
                        >
                        <Button
                            v-if="can.manage || can.post"
                            type="button"
                            variant="outline"
                            @click="emit('operations', event)"
                            ><Banknote /> Jadwal &amp; keuangan</Button
                        >
                        <Button
                            v-if="can.academy && event.academy_tournament_id"
                            as-child
                            variant="outline"
                        >
                            <a
                                :href="`${academyUrl}?section=tournaments#tournament-${event.academy_tournament_id}`"
                                ><GraduationCap /> Kompetisi Academy</a
                            >
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            @click="copyLink"
                            ><Link2 />
                            {{
                                copied ? 'Tautan disalin' : 'Salin tautan'
                            }}</Button
                        >
                        <Button
                            v-if="can.manage"
                            type="button"
                            variant="outline"
                            class="ml-auto text-destructive"
                            @click="emit('delete', event)"
                            ><Trash2 /> Hapus</Button
                        >
                    </div>
                </div>
            </template>
        </SheetContent>
    </Sheet>
</template>
