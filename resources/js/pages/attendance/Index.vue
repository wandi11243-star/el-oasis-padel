<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { LocateFixed, MapPin } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import ApprovalsTab from '@/components/app/attendance/ApprovalsTab.vue';
import PhotoRetentionCard from '@/components/app/attendance/PhotoRetentionCard.vue';
import RecapTab from '@/components/app/attendance/RecapTab.vue';
import ScheduleTab from '@/components/app/attendance/ScheduleTab.vue';
import TodayTab from '@/components/app/attendance/TodayTab.vue';
import ShiftsTab from '@/components/app/attendance/ShiftsTab.vue';
import type {
    ApprovalRow,
    RecapData,
    ScheduleData,
    ShiftRow,
    TodayData,
} from '@/components/app/attendance/types';
import SettingsCard from '@/components/app/club-settings/SettingsCard.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/attendance';
import { update as updateSettings } from '@/routes/attendance/settings';

type Account = {
    id: number;
    name: string;
    email: string | null;
    username: string;
    is_active: boolean;
    role: string | null;
    can_attend: boolean;
};
type EmployeeRow = {
    id: number;
    name: string;
    position: string;
    is_active: boolean;
    account: Account | null;
    face: { enrolled_at: string | null; has_photo: boolean } | null;
};
type Settings = {
    venue_lat: number | null;
    venue_lng: number | null;
    radius_m: number;
    max_accuracy_m: number;
    early_window_minutes: number;
    late_tolerance_minutes: number;
    late_clock_out_minutes: number;
    face_threshold: number;
};

const props = defineProps<{
    employees: EmployeeRow[];
    settings: Settings;
    canManage: boolean;
    tab: 'today' | 'approvals' | 'recap' | 'schedule' | 'shifts' | 'settings';
    pendingCount: number;
    today?: TodayData;
    approvals?: ApprovalRow[];
    recap?: RecapData;
    photoRetention?: Record<string, number>;
    shifts: ShiftRow[];
    schedule: ScheduleData;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Absensi', href: index() }] },
});

const tab = ref(props.tab);
watch(tab, (value) => {
    const url = new URL(window.location.href);
    url.searchParams.set('tab', value);
    const lazyProp = (
        {
            today: 'today',
            approvals: 'approvals',
            recap: 'recap',
            settings: 'photoRetention',
        } as Record<string, string>
    )[value];

    if (
        lazyProp &&
        (props as Record<string, unknown>)[lazyProp] === undefined
    ) {
        router.reload({ only: [lazyProp], data: { tab: value } });
    }
    window.history.replaceState(window.history.state, '', url);
});
const tabs = [
    { value: 'today', label: 'Hari ini' },
    { value: 'approvals', label: 'Persetujuan' },
    { value: 'recap', label: 'Rekap bulanan' },
    { value: 'schedule', label: 'Jadwal shift' },
    { value: 'shifts', label: 'Master shift' },
    { value: 'settings', label: 'Pengaturan' },
] as const;
// ---------- Pengaturan ----------
const settingsForm = useForm({ ...props.settings });
const locating = ref(false);
const locateMessage = ref('');

function useMyLocation(): void {
    if (!navigator.geolocation) {
        locateMessage.value = 'Browser ini tidak mendukung lokasi.';

        return;
    }

    locating.value = true;
    locateMessage.value = '';
    navigator.geolocation.getCurrentPosition(
        (pos) => {
            settingsForm.venue_lat = Number(pos.coords.latitude.toFixed(7));
            settingsForm.venue_lng = Number(pos.coords.longitude.toFixed(7));
            locateMessage.value = `Lokasi terbaca dengan akurasi ±${Math.round(pos.coords.accuracy)} m. Simpan untuk memakainya.`;
            locating.value = false;
        },
        (err) => {
            locateMessage.value =
                err.code === err.PERMISSION_DENIED
                    ? 'Izin lokasi ditolak browser.'
                    : 'Lokasi tidak didapat. Coba di luar ruangan.';
            locating.value = false;
        },
        { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 },
    );
}

function saveSettings(): void {
    settingsForm.put(updateSettings().url, { preserveScroll: true });
}

const mapUrl = computed(() =>
    props.settings.venue_lat !== null && props.settings.venue_lng !== null
        ? `https://www.google.com/maps?q=${props.settings.venue_lat},${props.settings.venue_lng}`
        : null,
);
const selectClass =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-sm';
const numberFields = [
    { key: 'radius_m', label: 'Radius dari klub (m)', hint: '30–2.000 m' },
    {
        key: 'max_accuracy_m',
        label: 'Batas akurasi GPS (m)',
        hint: 'Lebih buruk dari ini dianggap di luar area',
    },
    {
        key: 'early_window_minutes',
        label: 'Absen masuk paling awal (menit sebelum shift)',
        hint: 'Bawaan 180',
    },
    {
        key: 'late_tolerance_minutes',
        label: 'Toleransi terlambat (menit)',
        hint: 'Bawaan 5',
    },
    {
        key: 'late_clock_out_minutes',
        label: 'Batas pulang terlambat (menit setelah shift)',
        hint: 'Lewat dari ini menunggu persetujuan',
    },
] as const;
</script>

<template>
    <Head title="Absensi" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <PageHeader
            title="Absensi"
            description="Akun absen karyawan dan aturan absen lewat hris.eloasispadel.com."
        />

        <div
            class="flex w-fit max-w-full overflow-x-auto rounded-full bg-card p-1 shadow-sm"
            role="tablist"
            aria-label="Bagian absensi"
        >
            <button
                v-for="t in tabs"
                :key="t.value"
                type="button"
                role="tab"
                :aria-selected="tab === t.value"
                class="flex shrink-0 items-center gap-1.5 rounded-full px-4 py-1.5 text-sm font-semibold whitespace-nowrap transition"
                :class="
                    tab === t.value
                        ? 'bg-brand-gradient text-white'
                        : 'text-muted-foreground hover:text-foreground'
                "
                @click="tab = t.value"
            >
                {{ t.label }}
                <span
                    v-if="t.value === 'approvals' && pendingCount"
                    class="rounded-full bg-warning px-1.5 text-xs text-white"
                    >{{ pendingCount }}</span
                >
            </button>
        </div>

        <TodayTab
            v-if="tab === 'today'"
            :data="today"
            :employees="employees"
            :can-manage="canManage"
        />

        <ApprovalsTab
            v-else-if="tab === 'approvals'"
            :rows="approvals"
            :can-manage="canManage"
        />

        <RecapTab v-else-if="tab === 'recap'" :data="recap" />

        <ScheduleTab
            v-else-if="tab === 'schedule'"
            :schedule="schedule"
            :shifts="shifts"
            :can-manage="canManage"
            @manage-shifts="tab = 'shifts'"
        />

        <ShiftsTab
            v-else-if="tab === 'shifts'"
            :shifts="shifts"
            :can-manage="canManage"
        />

        <!-- Pengaturan -->
        <form
            v-else
            class="grid gap-4"
            @submit.prevent="canManage && saveSettings()"
        >
            <SettingsCard
                title="Lokasi klub"
                description="Titik pusat untuk mengukur jarak absen. Selama belum diatur, pemeriksaan radius dilewati."
            >
                <div
                    v-if="settings.venue_lat === null"
                    class="mb-4 flex items-center gap-2 rounded-lg bg-warning-soft px-3 py-2 text-sm text-warning-strong"
                    role="alert"
                >
                    <MapPin class="size-4 shrink-0" /> Lokasi klub belum diatur.
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="venue_lat">Garis lintang (latitude)</Label>
                        <Input
                            id="venue_lat"
                            :model-value="settingsForm.venue_lat ?? undefined"
                            @update:model-value="
                                (v) =>
                                    (settingsForm.venue_lat =
                                        v === '' || v === undefined
                                            ? null
                                            : Number(v))
                            "
                            type="number"
                            step="0.0000001"
                            inputmode="decimal"
                            placeholder="mis. 0.5070677"
                            :disabled="!canManage"
                        />
                        <InputError :message="settingsForm.errors.venue_lat" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="venue_lng">Garis bujur (longitude)</Label>
                        <Input
                            id="venue_lng"
                            :model-value="settingsForm.venue_lng ?? undefined"
                            @update:model-value="
                                (v) =>
                                    (settingsForm.venue_lng =
                                        v === '' || v === undefined
                                            ? null
                                            : Number(v))
                            "
                            type="number"
                            step="0.0000001"
                            inputmode="decimal"
                            placeholder="mis. 101.4477793"
                            :disabled="!canManage"
                        />
                        <InputError :message="settingsForm.errors.venue_lng" />
                    </div>
                </div>
                <div class="mt-3 flex flex-wrap items-center gap-3">
                    <Button
                        v-if="canManage"
                        type="button"
                        variant="outline"
                        :disabled="locating"
                        @click="useMyLocation"
                        ><LocateFixed />
                        {{
                            locating
                                ? 'Membaca lokasi…'
                                : 'Pakai lokasi saya sekarang'
                        }}</Button
                    >
                    <a
                        v-if="mapUrl"
                        :href="mapUrl"
                        target="_blank"
                        rel="noopener"
                        class="text-sm text-primary hover:underline"
                        >Lihat titik tersimpan di peta</a
                    >
                </div>
                <p
                    v-if="locateMessage"
                    class="mt-2 text-sm text-muted-foreground"
                >
                    {{ locateMessage }}
                </p>
                <p class="mt-2 text-xs text-muted-foreground">
                    Tekan "Pakai lokasi saya sekarang" saat berdiri di tengah
                    area klub. GPS di dalam ruangan bisa meleset puluhan meter.
                </p>
            </SettingsCard>

            <SettingsCard
                title="Aturan absen"
                description="Absen yang melanggar aturan tetap tercatat dan masuk antrean persetujuan."
            >
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="f in numberFields"
                        :key="f.key"
                        class="grid gap-1.5"
                    >
                        <Label :for="f.key">{{ f.label }}</Label>
                        <Input
                            :id="f.key"
                            v-model.number="settingsForm[f.key]"
                            type="number"
                            min="0"
                            inputmode="numeric"
                            :disabled="!canManage"
                        />
                        <p class="text-xs text-muted-foreground">
                            {{ f.hint }}
                        </p>
                        <InputError :message="settingsForm.errors[f.key]" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="face_threshold"
                            >Ambang kecocokan wajah</Label
                        >
                        <select
                            id="face_threshold"
                            v-model.number="settingsForm.face_threshold"
                            :class="selectClass"
                            :disabled="!canManage"
                        >
                            <option :value="0.5">0,500 (lebih ketat)</option>
                            <option :value="0.637">
                                0,637 (bawaan, sesuai uji H0)
                            </option>
                            <option
                                v-if="
                                    ![0.5, 0.637].includes(
                                        settings.face_threshold,
                                    )
                                "
                                :value="settings.face_threshold"
                            >
                                {{ settings.face_threshold }} (tersimpan)
                            </option>
                        </select>
                        <p class="text-xs text-muted-foreground">
                            Uji H0: wajah sama ≤ 0,35, wajah lain ≥ 0,91.
                        </p>
                        <InputError
                            :message="settingsForm.errors.face_threshold"
                        />
                    </div>
                </div>
            </SettingsCard>

            <div v-if="canManage" class="flex justify-end">
                <Button
                    type="submit"
                    class="bg-brand-gradient"
                    :disabled="settingsForm.processing"
                    >Simpan pengaturan</Button
                >
            </div>
        </form>

        <PhotoRetentionCard
            v-if="tab === 'settings' && canManage"
            :counts="photoRetention"
        />
    </div>
</template>
