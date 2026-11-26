<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    GraduationCap,
    Pencil,
    Plus,
    Trash2,
    TriangleAlert,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import MoneyInput from '@/components/app/MoneyInput.vue';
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
import { Textarea } from '@/components/ui/textarea';
import { useEnums } from '@/composables/useEnums';
import { useInitials } from '@/composables/useInitials';
import { formatDate, formatHour, formatRupiah } from '@/lib/format';
import { destroy, index, store, update } from '@/routes/coaches';

type SessionPreview = {
    id: number;
    date: string;
    start_hour: number;
    status: App.Enums.CoachSessionStatus;
};

type CoachRow = {
    id: number;
    name: string;
    specialization: string | null;
    level: App.Enums.CoachLevel;
    phone: string | null;
    rate_per_hour: number;
    rate_per_participant_session: number | null;
    fee_per_hour: number;
    margin_per_hour: number;
    available_days: string | null;
    available_hours: string | null;
    bio: string | null;
    photo_url: string | null;
    is_active: boolean;
    user_id: number | null;
    user_name: string | null;
    session_details: {
        upcoming: SessionPreview[];
        recent: SessionPreview[];
    } | null;
    month_sessions: number;
    month_hours: number;
};

const props = defineProps<{
    coaches: CoachRow[];
    canManage: boolean;
    users: { id: number; label: string }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Coach', href: index() }] },
});

const { options, label } = useEnums();
const { getInitials } = useInitials();

const selectedId = ref<number | null>(null);
const selected = computed(() =>
    props.coaches.find((coach) => coach.id === selectedId.value),
);
const mostSessions = computed(() =>
    Math.max(1, ...props.coaches.map((coach) => coach.month_sessions)),
);

function detailSections(coach: CoachRow) {
    return [
        {
            title: 'Sesi mendatang',
            sessions: coach.session_details?.upcoming ?? [],
        },
        {
            title: 'Riwayat terbaru',
            sessions: coach.session_details?.recent ?? [],
        },
    ];
}

const open = ref(false);
const editing = ref<CoachRow | null>(null);
const form = useForm({
    name: '',
    specialization: '',
    level: 'beginner' as App.Enums.CoachLevel,
    phone: '',
    rate_per_hour: null as number | null,
    rate_per_participant_session: null as number | null,
    fee_per_hour: null as number | null,
    available_days: '',
    available_hours: '',
    bio: '',
    is_active: true,
    user_id: null as number | null,
    photo: null as File | null,
});

const feeTooHigh = computed(
    () => (form.fee_per_hour ?? 0) > (form.rate_per_hour ?? 0),
);

function openForm(c: CoachRow | null = null): void {
    editing.value = c;
    form.clearErrors();
    Object.assign(form, {
        name: c?.name ?? '',
        specialization: c?.specialization ?? '',
        level: c?.level ?? 'beginner',
        phone: c?.phone ?? '',
        rate_per_hour: c?.rate_per_hour ?? null,
        rate_per_participant_session: c?.rate_per_participant_session ?? null,
        fee_per_hour: c?.fee_per_hour ?? null,
        available_days: c?.available_days ?? '',
        available_hours: c?.available_hours ?? '',
        bio: c?.bio ?? '',
        is_active: c?.is_active ?? true,
        user_id: c?.user_id ?? null,
        photo: null,
    });
    open.value = true;
}

function submit(): void {
    const opts = {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => (open.value = false),
    };
    const payload = form.transform((d) => ({
        ...d,
        rate_per_hour: d.rate_per_hour ?? 0,
        fee_per_hour: d.fee_per_hour ?? 0,
        is_active: d.is_active ? 1 : 0,
        // Upload file + PUT → kirim POST dengan _method (keterbatasan multipart).
        ...(editing.value ? { _method: 'put' } : {}),
    }));

    payload.post(
        editing.value ? update(editing.value.id).url : store().url,
        opts,
    );
}

const deleting = ref<CoachRow | null>(null);
const error = ref<string | null>(null);

function confirmDelete(): void {
    if (!deleting.value) {
        return;
    }

    router.delete(destroy(deleting.value.id).url, {
        preserveScroll: true,
        onError: (e) => (error.value = e.coach ?? null),
        onFinish: () => (deleting.value = null),
    });
}

const selectClass =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-sm';
</script>

<template>
    <Head title="Coach" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <PageHeader
            title="Coach"
            description="Profil coach, ketersediaan, tarif ke customer & fee coach."
        >
            <Button
                v-if="canManage"
                class="bg-brand-gradient"
                @click="openForm()"
            >
                <Plus /> Tambah coach
            </Button>
        </PageHeader>

        <p v-if="error" class="text-sm text-destructive">{{ error }}</p>

        <div
            v-if="coaches.length"
            class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3"
        >
            <article
                v-for="c in coaches"
                :key="c.id"
                class="flex min-w-0 flex-col gap-4 rounded-xl border bg-card p-4 shadow-sm lg:p-5"
            >
                <button
                    type="button"
                    class="flex w-full items-center gap-3 rounded-lg text-left focus-visible:outline-2 focus-visible:outline-ring"
                    :aria-label="`Lihat rincian ${c.name}`"
                    @click="selectedId = c.id"
                >
                    <img
                        v-if="c.photo_url"
                        :src="c.photo_url"
                        alt=""
                        class="size-16 shrink-0 rounded-full object-cover"
                    />
                    <span
                        v-else
                        class="grid size-16 shrink-0 place-items-center rounded-full bg-brand-gradient text-xl font-extrabold text-white"
                    >
                        {{ getInitials(c.name) }}
                    </span>
                    <span class="min-w-0">
                        <span class="block text-lg font-bold break-words">{{
                            c.name
                        }}</span>
                        <span
                            v-if="c.specialization"
                            class="block text-sm break-words text-muted-foreground"
                            >{{ c.specialization }}</span
                        >
                        <span class="mt-1.5 flex flex-wrap gap-1.5">
                            <StatusBadge
                                :label="label('coachLevel', c.level)"
                                color="info"
                            />
                            <StatusBadge
                                v-if="!c.is_active"
                                label="Nonaktif"
                                color="danger"
                            />
                        </span>
                    </span>
                </button>
                <dl class="grid grid-cols-3 gap-2">
                    <div
                        v-for="metric in [
                            { label: 'Tarif', value: c.rate_per_hour },
                            { label: 'Fee', value: c.fee_per_hour },
                            { label: 'Margin', value: c.margin_per_hour },
                        ]"
                        :key="metric.label"
                        class="min-w-0 rounded-lg bg-muted/60 p-2"
                    >
                        <dt class="text-xs text-muted-foreground">
                            {{ metric.label }}/jam
                        </dt>
                        <dd
                            class="text-sm font-semibold break-words tabular-nums"
                            :class="metric.value < 0 && 'text-destructive'"
                        >
                            {{ formatRupiah(metric.value) }}
                        </dd>
                    </div>
                </dl>
                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                    <span class="mr-1 text-muted-foreground">Tersedia</span>
                    <span
                        v-for="(day, index) in c.available_days
                            ?.split(/[,;]+/)
                            .map((value) => value.trim())
                            .filter(Boolean)"
                        :key="index"
                        class="rounded-full bg-muted px-2 py-1 font-medium"
                    >
                        {{ day }}
                    </span>
                    <span>{{
                        c.available_hours ||
                        (!c.available_days ? 'Belum diatur' : '')
                    }}</span>
                </div>
                <div class="mt-auto space-y-2">
                    <div class="flex flex-wrap justify-between gap-x-2 text-xs">
                        <span class="text-muted-foreground">Bulan ini</span>
                        <span class="font-semibold"
                            >{{ c.month_sessions }} sesi ·
                            {{ c.month_hours }} jam</span
                        >
                    </div>
                    <div
                        class="h-1.5 overflow-hidden rounded-full bg-muted"
                        aria-hidden="true"
                    >
                        <div
                            class="h-full rounded-full bg-info"
                            :style="{
                                width: `${(c.month_sessions / mostSessions) * 100}%`,
                            }"
                        />
                    </div>
                </div>
                <div class="flex flex-wrap gap-2 border-t pt-3">
                    <Button size="sm" variant="ghost" @click="selectedId = c.id"
                        >Rincian</Button
                    >
                    <template v-if="canManage">
                        <Button size="sm" variant="outline" @click="openForm(c)"
                            ><Pencil /> Ubah</Button
                        >
                        <Button
                            size="sm"
                            variant="outline"
                            class="text-destructive"
                            @click="deleting = c"
                            ><Trash2 /> Hapus</Button
                        >
                    </template>
                </div>
            </article>
        </div>
        <div v-else class="rounded-xl bg-card shadow-sm">
            <EmptyState
                :icon="GraduationCap"
                title="Belum ada coach"
                description="Tambahkan coach untuk mulai mencatat sesi latihan."
            />
        </div>

        <Dialog
            :open="!!selected"
            @update:open="!$event && (selectedId = null)"
        >
            <DialogContent
                v-if="selected"
                class="max-h-[90dvh] overflow-y-auto sm:max-w-lg"
            >
                <DialogHeader>
                    <DialogTitle>{{ selected.name }}</DialogTitle>
                    <DialogDescription
                        >{{ label('coachLevel', selected.level)
                        }}<template v-if="selected.specialization">
                            · {{ selected.specialization }}</template
                        ></DialogDescription
                    >
                </DialogHeader>
                <p v-if="selected.bio" class="text-sm whitespace-pre-wrap">
                    {{ selected.bio }}
                </p>
                <dl class="grid gap-2 rounded-lg bg-muted/60 p-3 text-sm">
                    <div class="flex flex-wrap justify-between gap-x-3">
                        <dt>Akun login</dt>
                        <dd class="font-medium">
                            {{ selected.user_name ?? 'Belum terhubung' }}
                        </dd>
                    </div>
                    <div
                        v-if="selected.phone"
                        class="flex flex-wrap justify-between gap-x-3"
                    >
                        <dt>Nomor telepon</dt>
                        <dd class="font-medium">{{ selected.phone }}</dd>
                    </div>
                    <div class="flex flex-wrap justify-between gap-x-3">
                        <dt>Tarif booking/peserta/sesi</dt>
                        <dd class="font-medium">
                            {{
                                selected.rate_per_participant_session === null
                                    ? 'Belum diatur'
                                    : formatRupiah(
                                          selected.rate_per_participant_session,
                                      )
                            }}
                        </dd>
                    </div>
                </dl>
                <section
                    v-for="section in selected.session_details
                        ? detailSections(selected)
                        : []"
                    :key="section.title"
                    class="space-y-2"
                >
                    <h3 class="text-sm font-semibold">{{ section.title }}</h3>
                    <ul
                        v-if="section.sessions.length"
                        class="divide-y rounded-lg border px-3"
                    >
                        <li
                            v-for="session in section.sessions"
                            :key="session.id"
                            class="flex flex-wrap items-center justify-between gap-2 py-2 text-sm"
                        >
                            <span
                                >{{ formatDate(session.date) }} ·
                                {{ formatHour(session.start_hour) }}</span
                            >
                            <StatusBadge
                                enum-key="coachSessionStatus"
                                :value="session.status"
                            />
                        </li>
                    </ul>
                    <p v-else class="text-sm text-muted-foreground">
                        Belum ada sesi.
                    </p>
                </section>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="open">
            <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>{{
                        editing ? `Ubah ${editing.name}` : 'Tambah coach'
                    }}</DialogTitle>
                </DialogHeader>
                <form
                    id="coach-form"
                    class="grid gap-3 sm:grid-cols-2"
                    @submit.prevent="submit"
                >
                    <div class="grid gap-1.5">
                        <Label for="c_name">Nama coach</Label>
                        <Input id="c_name" v-model="form.name" />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="c_spec">Spesialisasi</Label>
                        <Input
                            id="c_spec"
                            v-model="form.specialization"
                            placeholder="cth: Teknik dasar, match play"
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="c_level">Level coaching</Label>
                        <select
                            id="c_level"
                            v-model="form.level"
                            :class="selectClass"
                        >
                            <option
                                v-for="o in options('coachLevel')"
                                :key="o.value"
                                :value="o.value"
                            >
                                {{ o.label }}
                            </option>
                        </select>
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="c_phone">No. HP / WA</Label>
                        <Input
                            id="c_phone"
                            v-model="form.phone"
                            inputmode="tel"
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="c_rate">Tarif ke customer / jam</Label>
                        <MoneyInput id="c_rate" v-model="form.rate_per_hour" />
                        <InputError :message="form.errors.rate_per_hour" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="c_participant_rate"
                            >Tarif coaching booking / peserta / sesi</Label
                        ><MoneyInput
                            id="c_participant_rate"
                            v-model="form.rate_per_participant_session"
                        /><InputError
                            :message="form.errors.rate_per_participant_session"
                        />
                        <p class="text-xs text-muted-foreground">
                            Kosongkan jika belum tersedia. Berlaku untuk booking
                            coaching baru; tarif booking lama tetap tersimpan.
                        </p>
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="c_fee">Fee coach / jam</Label>
                        <MoneyInput id="c_fee" v-model="form.fee_per_hour" />
                        <InputError :message="form.errors.fee_per_hour" />
                    </div>
                    <p
                        v-if="feeTooHigh"
                        class="flex items-center gap-2 text-sm text-warning-strong sm:col-span-2"
                    >
                        <TriangleAlert class="size-4" />
                        Fee coach lebih besar dari tarif customer (klub rugi per
                        sesi).
                    </p>
                    <div class="grid gap-1.5">
                        <Label for="c_days">Hari tersedia</Label>
                        <Input
                            id="c_days"
                            v-model="form.available_days"
                            placeholder="cth: Senin–Jumat"
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="c_hours">Jam tersedia</Label>
                        <Input
                            id="c_hours"
                            v-model="form.available_hours"
                            placeholder="cth: 16:00–21:00"
                        />
                    </div>
                    <div class="grid gap-1.5 sm:col-span-2">
                        <Label for="c_bio">Bio / prestasi</Label>
                        <Textarea id="c_bio" v-model="form.bio" rows="2" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="c_user">Akun login coach (opsional)</Label>
                        <select
                            id="c_user"
                            v-model="form.user_id"
                            :class="selectClass"
                        >
                            <option :value="null">— tidak ada —</option>
                            <option
                                v-for="u in users"
                                :key="u.id"
                                :value="u.id"
                            >
                                {{ u.label }}
                            </option>
                        </select>
                        <InputError :message="form.errors.user_id" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="c_photo"
                            >Foto (JPG/PNG/WebP, maks 2 MB)</Label
                        >
                        <Input
                            id="c_photo"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            @change="
                                (e: Event) =>
                                    (form.photo =
                                        (e.target as HTMLInputElement)
                                            .files?.[0] ?? null)
                            "
                        />
                        <InputError :message="form.errors.photo" />
                    </div>
                    <label
                        class="flex items-center gap-2 text-sm sm:col-span-2"
                    >
                        <input
                            v-model="form.is_active"
                            type="checkbox"
                            class="accent-primary"
                        />
                        Coach aktif (bisa dipilih untuk sesi baru)
                    </label>
                </form>
                <DialogFooter>
                    <Button variant="outline" @click="open = false"
                        >Batal</Button
                    >
                    <Button
                        type="submit"
                        form="coach-form"
                        :disabled="form.processing"
                        >Simpan coach</Button
                    >
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <ConfirmDialog
            :open="deleting !== null"
            :title="`Hapus ${deleting?.name}?`"
            description="Coach yang punya riwayat sesi tidak bisa dihapus — nonaktifkan saja."
            confirm-text="Hapus"
            destructive
            @update:open="(v) => !v && (deleting = null)"
            @confirm="confirmDelete"
        />
    </div>
</template>
