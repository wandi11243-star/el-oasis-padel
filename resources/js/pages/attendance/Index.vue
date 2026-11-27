<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { LocateFixed, MapPin, ScanFace, UserPlus } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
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
import EmptyState from '@/components/app/EmptyState.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/attendance';
import * as accountRoutes from '@/routes/attendance/accounts';
import {
    photo as facePhoto,
    reset as resetFace,
} from '@/routes/attendance/faces';
import { formatDateTime } from '@/lib/format';
import { update as updateSettings } from '@/routes/attendance/settings';

type Account = {
    id: number;
    name: string;
    email: string;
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
    accounts: { id: number; label: string }[];
    settings: Settings;
    canManage: boolean;
    tab:
        | 'today'
        | 'approvals'
        | 'recap'
        | 'accounts'
        | 'schedule'
        | 'shifts'
        | 'settings';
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
    { value: 'accounts', label: 'Akun karyawan' },
    { value: 'schedule', label: 'Jadwal shift' },
    { value: 'shifts', label: 'Master shift' },
    { value: 'settings', label: 'Pengaturan' },
] as const;
const linkedCount = computed(
    () => props.employees.filter((e) => e.account).length,
);

// ---------- Tautkan / buat akun ----------
const dialog = ref<{ employee: EmployeeRow; mode: 'link' | 'create' } | null>(
    null,
);
const linkForm = useForm({ user_id: null as number | null });
const createForm = useForm({ email: '', phone: '', password: '' });

function openDialog(employee: EmployeeRow, mode: 'link' | 'create'): void {
    linkForm.reset();
    linkForm.clearErrors();
    createForm.reset();
    createForm.clearErrors();
    dialog.value = { employee, mode };
}

function submitDialog(): void {
    const current = dialog.value;

    if (!current) {
        return;
    }

    const options = {
        preserveScroll: true,
        onSuccess: () => (dialog.value = null),
    };

    if (current.mode === 'link') {
        linkForm.put(accountRoutes.link(current.employee.id).url, options);
    } else {
        createForm.post(accountRoutes.create(current.employee.id).url, options);
    }
}

const unlinking = ref<EmployeeRow | null>(null);
const resetting = ref<EmployeeRow | null>(null);

function confirmResetFace(): void {
    if (!resetting.value) {
        return;
    }

    busy.value = true;
    router.delete(resetFace(resetting.value.id).url, {
        preserveScroll: true,
        onFinish: () => {
            busy.value = false;
            resetting.value = null;
        },
    });
}
const busy = ref(false);

function confirmUnlink(): void {
    if (!unlinking.value) {
        return;
    }

    busy.value = true;
    router.delete(accountRoutes.unlink(unlinking.value.id).url, {
        preserveScroll: true,
        onFinish: () => {
            busy.value = false;
            unlinking.value = null;
        },
    });
}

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

        <!-- Akun karyawan -->
        <section
            v-if="tab === 'accounts'"
            class="rounded-xl bg-card p-4 shadow-sm md:p-5"
        >
            <p class="mb-4 text-sm text-muted-foreground">
                {{ linkedCount }} dari {{ employees.length }} karyawan sudah
                punya akun absen. Karyawan masuk dengan email dan password akun
                ini.
            </p>
            <EmptyState
                v-if="!employees.length"
                title="Belum ada karyawan"
                description="Tambahkan karyawan di menu Karyawan, lalu buat akun absennya di sini."
            />
            <ul v-else class="divide-y">
                <li
                    v-for="e in employees"
                    :key="e.id"
                    class="flex flex-wrap items-center gap-3 py-3"
                >
                    <div class="min-w-48 flex-1">
                        <p class="font-semibold">
                            {{ e.name }}
                            <StatusBadge
                                v-if="!e.is_active"
                                label="Nonaktif"
                                color="muted"
                                class="ml-1"
                            />
                        </p>
                        <p class="text-sm text-muted-foreground">
                            {{ e.position }}
                        </p>
                        <p v-if="e.account" class="mt-1 text-sm break-all">
                            {{ e.account.email }} ·
                            {{ e.account.role ?? 'tanpa peran' }}
                            <StatusBadge
                                v-if="!e.account.is_active"
                                label="Akun nonaktif"
                                color="danger"
                                class="ml-1"
                            />
                            <StatusBadge
                                v-else-if="!e.account.can_attend"
                                label="Peran tanpa izin absen"
                                color="warning"
                                class="ml-1"
                            />
                        </p>
                        <p v-else class="mt-1 text-sm text-muted-foreground">
                            Belum punya akun absen
                        </p>
                        <p
                            v-if="e.account"
                            class="mt-1 flex items-center gap-1.5 text-sm"
                            :class="
                                e.face
                                    ? 'text-success-strong'
                                    : 'text-muted-foreground'
                            "
                        >
                            <ScanFace class="size-4" />
                            <template v-if="e.face"
                                >Wajah terdaftar
                                {{ formatDateTime(e.face.enrolled_at) }}
                                <a
                                    v-if="e.face.has_photo"
                                    :href="facePhoto(e.id).url"
                                    target="_blank"
                                    rel="noopener"
                                    class="ml-1 text-primary hover:underline"
                                    >Lihat foto</a
                                ></template
                            >
                            <template v-else
                                >Belum mendaftarkan wajah di HRIS</template
                            >
                        </p>
                    </div>
                    <div
                        v-if="canManage"
                        class="flex w-full flex-wrap gap-2 sm:w-auto"
                    >
                        <template v-if="e.account">
                            <Button
                                variant="outline"
                                size="sm"
                                @click="unlinking = e"
                                >Lepas akun</Button
                            >
                            <Button
                                v-if="e.face"
                                variant="outline"
                                size="sm"
                                @click="resetting = e"
                                >Reset wajah</Button
                            >
                        </template>
                        <template v-else>
                            <Button
                                size="sm"
                                class="bg-brand-gradient"
                                @click="openDialog(e, 'create')"
                                ><UserPlus /> Buat akun</Button
                            >
                            <Button
                                v-if="accounts.length"
                                variant="outline"
                                size="sm"
                                @click="openDialog(e, 'link')"
                                >Pakai akun yang ada</Button
                            >
                        </template>
                    </div>
                </li>
            </ul>
        </section>

        <TodayTab
            v-else-if="tab === 'today'"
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

        <Dialog
            :open="dialog !== null"
            @update:open="(v) => !v && (dialog = null)"
        >
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{{
                        dialog?.mode === 'create'
                            ? `Buat akun absen · ${dialog?.employee.name}`
                            : `Pakai akun yang ada · ${dialog?.employee.name}`
                    }}</DialogTitle>
                    <DialogDescription>
                        {{
                            dialog?.mode === 'create'
                                ? 'Akun baru berperan Karyawan: hanya bisa absen, tidak bisa membuka Team.'
                                : 'Peran akun tidak diubah. Pastikan perannya punya izin absen.'
                        }}
                    </DialogDescription>
                </DialogHeader>
                <form
                    id="account-form"
                    class="grid gap-3"
                    @submit.prevent="submitDialog"
                >
                    <template v-if="dialog?.mode === 'create'">
                        <div class="grid gap-1.5">
                            <Label for="acc_email">Email login</Label>
                            <Input
                                id="acc_email"
                                v-model="createForm.email"
                                type="email"
                                autocomplete="off"
                            />
                            <InputError :message="createForm.errors.email" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="acc_phone">No. HP (opsional)</Label>
                            <Input
                                id="acc_phone"
                                v-model="createForm.phone"
                                inputmode="tel"
                            />
                            <InputError :message="createForm.errors.phone" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="acc_password">Password awal</Label>
                            <Input
                                id="acc_password"
                                v-model="createForm.password"
                                type="password"
                                autocomplete="new-password"
                            />
                            <p class="text-xs text-muted-foreground">
                                Berikan ke karyawan. Ia bisa menggantinya di
                                pengaturan akun.
                            </p>
                            <InputError :message="createForm.errors.password" />
                        </div>
                    </template>
                    <div v-else class="grid gap-1.5">
                        <Label for="acc_user">Akun</Label>
                        <select
                            id="acc_user"
                            v-model.number="linkForm.user_id"
                            :class="selectClass"
                        >
                            <option :value="null" disabled>Pilih akun</option>
                            <option
                                v-for="a in accounts"
                                :key="a.id"
                                :value="a.id"
                            >
                                {{ a.label }}
                            </option>
                        </select>
                        <InputError :message="linkForm.errors.user_id" />
                    </div>
                </form>
                <DialogFooter>
                    <Button variant="outline" @click="dialog = null"
                        >Batal</Button
                    >
                    <Button
                        type="submit"
                        form="account-form"
                        :disabled="
                            createForm.processing ||
                            linkForm.processing ||
                            (dialog?.mode === 'link' && !linkForm.user_id)
                        "
                        >Simpan</Button
                    >
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <ConfirmDialog
            :open="resetting !== null"
            :title="`Reset wajah ${resetting?.name}?`"
            description="Sidik dan foto wajahnya dihapus. Ia harus mendaftar ulang di HRIS sebelum bisa absen."
            confirm-text="Reset wajah"
            destructive
            :processing="busy"
            @update:open="(v) => !v && !busy && (resetting = null)"
            @confirm="confirmResetFace"
        />

        <ConfirmDialog
            :open="unlinking !== null"
            :title="`Lepas akun dari ${unlinking?.name}?`"
            description="Karyawan tidak bisa absen sampai ditautkan lagi. Akunnya tetap ada di Kelola User."
            confirm-text="Lepas akun"
            destructive
            :processing="busy"
            @update:open="(v) => !v && !busy && (unlinking = null)"
            @confirm="confirmUnlink"
        />
    </div>
</template>
