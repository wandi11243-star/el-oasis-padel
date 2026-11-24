<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import CommunityPlaySummary from '@/components/app/communities/CommunityPlaySummary.vue';
import CustomerMembershipTabs from '@/components/app/CustomerMembershipTabs.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import PaginationBar from '@/components/app/PaginationBar.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { usePermission } from '@/composables/usePermission';
import { show } from '@/routes/communities';
import { destroy, store, update } from '@/routes/communities/plays';
import type { Paginated } from '@/types';
import type { CommunityAnalytics } from '@/types/community-analytics';

type Play = {
    id: number;
    played_on: string;
    start_hour: string | null;
    origin: string;
    play_minutes: number;
    court_minutes: number;
    courts_count: number;
    player_count: number | null;
    booker_name: string | null;
    booking_channel: string | null;
    has_promo: boolean | number;
    promo_label: string | null;
    notes: string | null;
    attendees: number[];
};
const props = defineProps<{
    community: { id: number; name: string };
    plays: Paginated<Play>;
    summary: CommunityAnalytics | null;
    members: { id: number; name: string }[];
}>();
const { can } = usePermission();
const today = new Intl.DateTimeFormat('sv-SE', {
    timeZone: 'Asia/Jakarta',
}).format(new Date());
const editId = ref<number | null>(null);
const removeId = ref<number | null>(null);
const form = useForm({
    played_on: today,
    start_hour: '',
    play_minutes: 120,
    court_minutes: 120,
    courts_count: 1,
    player_count: '' as number | string,
    booker_name: '',
    booking_channel: '',
    has_promo: false,
    promo_label: '',
    notes: '',
    attendees: [] as number[],
});

function edit(play?: Play): void {
    form.reset();
    form.clearErrors();
    editId.value = play?.id ?? null;
    if (!play) return;
    Object.assign(form, {
        played_on: play.played_on,
        start_hour: play.start_hour?.slice(0, 5) ?? '',
        play_minutes: play.play_minutes,
        court_minutes: play.court_minutes,
        courts_count: play.courts_count,
        player_count: play.player_count ?? '',
        booker_name: play.booker_name ?? '',
        booking_channel: play.booking_channel ?? '',
        has_promo: Boolean(play.has_promo),
        promo_label: play.promo_label ?? '',
        notes: play.notes ?? '',
        attendees: [...play.attendees],
    });
}

function save(): void {
    const options = { preserveScroll: true, onSuccess: () => edit() };
    if (editId.value === null)
        form.post(store(props.community.id).url, options);
    else
        form.put(
            update({ community: props.community.id, play: editId.value }).url,
            options,
        );
}
function remove(): void {
    if (removeId.value === null) return;
    router.delete(
        destroy({ community: props.community.id, play: removeId.value }).url,
        {
            preserveScroll: true,
            onSuccess: () => edit(),
        },
    );
}
</script>

<template>
    <Head :title="'Riwayat main · ' + community.name" />
    <div class="space-y-5 p-4 sm:p-6">
        <CustomerMembershipTabs active="communities" />
        <Link :href="show(community.id).url" class="text-sm underline"
            >Kembali ke profil {{ community.name }}</Link
        >
        <PageHeader
            :title="'Riwayat main · ' + community.name"
            description="Catat satu main per tanggal WIB, meski memakai beberapa lapangan."
        />
        <CommunityPlaySummary v-if="summary" :row="summary" />
        <section class="space-y-3" aria-label="Daftar riwayat main">
            <p
                v-if="!plays.data.length"
                class="rounded-lg border p-4 text-sm text-muted-foreground"
            >
                Belum ada riwayat main.
            </p>
            <ul v-else class="divide-y rounded-lg border bg-card">
                <li
                    v-for="play in plays.data"
                    :key="play.id"
                    class="flex flex-wrap items-start justify-between gap-2 p-4"
                >
                    <div class="min-w-0 break-words">
                        <p class="font-medium">
                            {{ play.played_on
                            }}<span v-if="play.start_hour">
                                · {{ play.start_hour.slice(0, 5) }} WIB</span
                            >
                        </p>
                        <p class="text-sm text-muted-foreground">
                            {{ play.courts_count }} lapangan ·
                            {{ play.play_minutes }} menit main ·
                            {{ play.court_minutes }} menit lapangan<span
                                v-if="play.player_count"
                            >
                                · {{ play.player_count }} pemain</span
                            >
                        </p>
                        <p v-if="play.booker_name" class="text-sm">
                            Pembooking {{ play.booker_name }}
                        </p>
                        <p v-if="play.attendees.length" class="text-sm">
                            Kehadiran tercatat
                            {{ play.attendees.length }} anggota
                        </p>
                        <p
                            v-if="play.notes"
                            class="text-sm whitespace-pre-wrap"
                        >
                            {{ play.notes }}
                        </p>
                    </div>
                    <div v-if="play.origin === 'manual'" class="flex gap-2">
                        <Button
                            v-if="can('community.play')"
                            size="sm"
                            variant="outline"
                            @click="edit(play)"
                            >Ubah</Button
                        >
                        <Button
                            v-if="can('community.delete')"
                            size="sm"
                            variant="ghost"
                            @click="removeId = play.id"
                            >Hapus</Button
                        >
                    </div>
                </li>
            </ul>
            <PaginationBar :paginator="plays" />
        </section>
        <form
            v-if="can('community.play')"
            class="grid gap-3 rounded-lg border bg-card p-4 sm:grid-cols-2"
            @submit.prevent="save"
        >
            <h2 class="font-semibold sm:col-span-2">
                {{ editId === null ? 'Catat main' : 'Ubah catatan main' }}
            </h2>
            <label class="grid gap-1 text-sm"
                >Tanggal main<Input
                    v-model="form.played_on"
                    type="date"
                    :max="today"
                    required
            /></label>
            <label class="grid gap-1 text-sm"
                >Jam mulai (WIB)<Input v-model="form.start_hour" type="time"
            /></label>
            <label class="grid gap-1 text-sm"
                >Durasi main (menit)<Input
                    v-model.number="form.play_minutes"
                    type="number"
                    min="1"
                    max="1440"
                    required
            /></label>
            <label class="grid gap-1 text-sm"
                >Total durasi semua lapangan (menit)<Input
                    v-model.number="form.court_minutes"
                    type="number"
                    :min="form.play_minutes"
                    required
            /></label>
            <label class="grid gap-1 text-sm"
                >Jumlah lapangan<Input
                    v-model.number="form.courts_count"
                    type="number"
                    min="1"
                    max="100"
                    required
            /></label>
            <label class="grid gap-1 text-sm"
                >Jumlah pemain<Input
                    v-model.number="form.player_count"
                    type="number"
                    min="1"
                    max="1000"
            /></label>
            <label class="grid gap-1 text-sm"
                >Nama pembooking dari komunitas<Input
                    v-model="form.booker_name"
            /></label>
            <label class="grid gap-1 text-sm"
                >Channel booking<Input v-model="form.booking_channel"
            /></label>
            <label class="flex items-center gap-2 text-sm"
                ><input v-model="form.has_promo" type="checkbox" /> Memakai
                promo</label
            >
            <label v-if="form.has_promo" class="grid gap-1 text-sm"
                >Nama promo<Input v-model="form.promo_label"
            /></label>
            <fieldset v-if="members.length" class="space-y-2 sm:col-span-2">
                <legend class="text-sm font-medium">Anggota yang hadir</legend>
                <div class="flex flex-wrap gap-3">
                    <label
                        v-for="member in members"
                        :key="member.id"
                        class="flex items-center gap-1.5 text-sm"
                    >
                        <input
                            v-model="form.attendees"
                            type="checkbox"
                            :value="member.id"
                        />{{ member.name }}
                    </label>
                </div>
            </fieldset>
            <label class="grid gap-1 text-sm sm:col-span-2"
                >Catatan<Textarea v-model="form.notes"
            /></label>
            <div class="space-y-2 sm:col-span-2">
                <InputError
                    v-for="(message, key) in form.errors"
                    :key="key"
                    :message="message"
                />
                <Button type="submit" :disabled="form.processing"
                    >Simpan catatan main</Button
                >
                <Button
                    v-if="editId !== null"
                    type="button"
                    class="ml-2"
                    variant="outline"
                    @click="edit()"
                    >Batal</Button
                >
            </div>
        </form>
        <ConfirmDialog
            :open="removeId !== null"
            title="Hapus catatan main?"
            destructive
            @update:open="
                (open) => {
                    if (!open) removeId = null;
                }
            "
            @confirm="remove"
        />
    </div>
</template>
