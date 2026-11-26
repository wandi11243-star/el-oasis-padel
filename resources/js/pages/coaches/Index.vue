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
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useEnums } from '@/composables/useEnums';
import { useInitials } from '@/composables/useInitials';
import { formatRupiah } from '@/lib/format';
import { destroy, index, store, update } from '@/routes/coaches';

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
    month_sessions: number;
    month_hours: number;
};

defineProps<{
    coaches: CoachRow[];
    canManage: boolean;
    users: { id: number; label: string }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Coach', href: index() }] },
});

const { options, label } = useEnums();
const { getInitials } = useInitials();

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
                class="relative rounded-xl bg-card p-5 shadow-sm"
                :class="!c.is_active && 'opacity-60'"
            >
                <div v-if="canManage" class="absolute top-3 right-3 flex gap-1">
                    <Button
                        size="icon-sm"
                        variant="outline"
                        aria-label="Ubah"
                        @click="openForm(c)"
                    >
                        <Pencil />
                    </Button>
                    <Button
                        size="icon-sm"
                        variant="outline"
                        aria-label="Hapus"
                        @click="deleting = c"
                    >
                        <Trash2 class="text-destructive" />
                    </Button>
                </div>
                <div class="mb-3 flex items-center gap-3">
                    <img
                        v-if="c.photo_url"
                        :src="c.photo_url"
                        :alt="c.name"
                        class="size-12 rounded-full object-cover"
                    />
                    <div
                        v-else
                        class="flex size-12 items-center justify-center rounded-full bg-brand-gradient text-lg font-extrabold text-white"
                    >
                        {{ getInitials(c.name) }}
                    </div>
                    <div>
                        <h2 class="flex items-center gap-2 font-bold">
                            {{ c.name }}
                            <StatusBadge
                                v-if="!c.is_active"
                                label="Nonaktif"
                                color="danger"
                            />
                        </h2>
                        <p class="text-xs font-semibold text-info">
                            {{ c.specialization ?? '-' }} ·
                            {{ label('coachLevel', c.level) }}
                        </p>
                    </div>
                </div>
                <dl class="grid gap-1 text-sm">
                    <div class="flex justify-between gap-2">
                        <dt class="text-muted-foreground">
                            Coaching booking / peserta / sesi
                        </dt>
                        <dd class="font-semibold">
                            {{
                                c.rate_per_participant_session === null
                                    ? 'Belum diatur'
                                    : formatRupiah(
                                          c.rate_per_participant_session,
                                      )
                            }}
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Tarif customer</dt>
                        <dd class="font-semibold">
                            {{ formatRupiah(c.rate_per_hour) }}/jam
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Fee coach</dt>
                        <dd class="font-semibold">
                            {{ formatRupiah(c.fee_per_hour) }}/jam
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Margin klub</dt>
                        <dd
                            class="font-semibold"
                            :class="
                                c.margin_per_hour >= 0
                                    ? 'text-success-strong'
                                    : 'text-destructive'
                            "
                        >
                            {{ formatRupiah(c.margin_per_hour) }}/jam
                        </dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-muted-foreground">Tersedia</dt>
                        <dd class="text-right font-semibold">
                            {{ c.available_days ?? '-' }}
                            {{ c.available_hours ?? '' }}
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted-foreground">Bulan ini</dt>
                        <dd class="font-semibold">
                            {{ c.month_sessions }} sesi ·
                            {{ c.month_hours }} jam
                        </dd>
                    </div>
                    <div v-if="c.user_name" class="flex justify-between">
                        <dt class="text-muted-foreground">Akun login</dt>
                        <dd class="font-semibold">{{ c.user_name }}</dd>
                    </div>
                </dl>
                <p v-if="c.bio" class="mt-3 text-xs text-muted-foreground">
                    {{ c.bio }}
                </p>
            </article>
        </div>
        <div v-else class="rounded-xl bg-card shadow-sm">
            <EmptyState
                :icon="GraduationCap"
                title="Belum ada coach"
                description="Tambahkan coach untuk mulai mencatat sesi latihan."
            />
        </div>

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
