<script setup lang="ts">
import type { SharedEvent } from './calendar';
import { useForm } from '@inertiajs/vue3';
import { watch, toRaw, computed } from 'vue';
import MoneyInput from '@/components/app/MoneyInput.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogDescription,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { store, update } from '@/routes/academy';
import type {
    Workspace,
    CatalogResource,
    CatalogRecord,
    Program,
    Package,
    Student,
    AcademyClass,
    Tournament,
    AcademySettings,
} from './types';
import { DAYS } from './types';

const open = defineModel<boolean>('open', { default: false });
const props = defineProps<{
    workspace: Workspace;
    resource: CatalogResource;
    record: CatalogRecord | null;
    event?: SharedEvent | null;
}>();
const linkingEvent = computed(
    () => props.resource === 'tournaments' && !!props.event && !props.record,
);
const titles = {
    students: 'Murid',
    classes: 'Kelas',
    packages: 'Paket',
    programs: 'Program',
    tournaments: 'Turnamen',
    settings: 'Pengaturan Academy',
};
const form = useForm({
    court_ids: [] as number[],
    start_hour: null as number | null,
    end_hour: null as number | null,
    club_event_id: null as number | null,
    name: '',
    slug: '',
    audience: '',
    focus: '',
    is_active: true,
    curriculum: [] as Program['curriculum'],
    promotion: { minAvg: 3, minEach: 2, nextId: null as string | null },
    program_id: null as number | null,
    kind: 'Reguler',
    sessions: 16,
    makeup_quota: 2,
    price: null as number | null,
    description: '',
    user_id: null as number | null,
    phone: '',
    side: 'both',
    joined_on: '',
    video_consent: false,
    partner_opt_in: false,
    team_candidate: false,
    notes: '',
    coach_user_id: null as number | null,
    court_id: null as number | null,
    cycle: 'Siklus 1',
    start_date: '',
    days: [2, 4],
    start_time: '18:00',
    duration_minutes: 90,
    weeks: 8,
    capacity: 4,
    format: 'americano',
    date: '',
    courts: 1,
    points: 21,
    rounds: 5,
    fee: null as number | null,
    tagline: '',
    address: '',
    instagram: '',
    whatsapp: '',
    leave_cutoff_hours: 12,
    policyText: '',
    rubric: {} as AcademySettings['rubric'],
});
watch(open, (value) => {
    if (!value) return;
    form.reset();
    form.clearErrors();
    form.program_id = props.workspace.programs[0]?.id ?? null;
    form.coach_user_id = props.workspace.teachers[0]?.id ?? null;
    form.court_id = props.workspace.courts[0]?.id ?? null;
    form.joined_on = form.start_date = form.date = props.workspace.today;
    form.curriculum = Array.from({ length: 8 }, () => ({
        theme: '',
        tech: '',
        drill: '',
        game: '',
    }));
    if (props.record) Object.assign(form, structuredClone(toRaw(props.record)));
    if (props.resource === 'programs' && props.record)
        Object.assign(form, structuredClone(toRaw(props.record as Program)));
    if (props.resource === 'packages' && props.record)
        Object.assign(form, structuredClone(toRaw(props.record as Package)));
    if (props.resource === 'students' && props.record)
        Object.assign(form, structuredClone(toRaw(props.record as Student)));
    if (props.resource === 'classes' && props.record)
        Object.assign(
            form,
            structuredClone(toRaw(props.record as AcademyClass)),
        );
    if (props.resource === 'tournaments') {
        if (props.record)
            Object.assign(
                form,
                structuredClone(toRaw(props.record as Tournament)),
            );
        else form.program_id = null;
    }
    if (props.resource === 'settings') {
        const settings = (props.record ??
            props.workspace.settings) as AcademySettings | null;
        if (settings) {
            Object.assign(form, structuredClone(toRaw(settings)));
            form.policyText = settings.policies.join('\n');
        }
    }
    if (props.resource === 'tournaments' && props.event && !props.record) {
        form.club_event_id = props.event.id;
        form.court_ids = [...props.event.court_ids];
        form.start_hour = props.event.start_hour;
        form.end_hour = props.event.end_hour;
        form.name = props.event.name;
        form.date = props.event.start_date;
        form.fee = props.event.registration_fee;
        form.description = props.event.description ?? '';
    }
    form.joined_on = form.joined_on.slice(0, 10);
    form.start_date = form.start_date.slice(0, 10);
    form.date = form.date.slice(0, 10);
});
function save(): void {
    form.transform((data) => ({
        ...data,
        policies: data.policyText
            .split('\n')
            .map((s) => s.trim())
            .filter(Boolean),
    }));
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    };
    if (props.record)
        form.put(
            update({ resource: props.resource, record: props.record.id }).url,
            options,
        );
    else form.post(store(props.resource).url, options);
}
const selectClass =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-sm';
</script>

<template>
    <Dialog v-model:open="open"
        ><DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-2xl"
            ><DialogHeader
                ><DialogTitle
                    >{{ record ? 'Ubah' : 'Tambah' }}
                    {{ titles[resource] }}</DialogTitle
                ><DialogDescription
                    >Data disimpan bersama sistem El Oasis.</DialogDescription
                ></DialogHeader
            >
            <p
                v-if="linkingEvent"
                class="rounded-lg border bg-muted/30 p-3 text-sm"
            >
                Nama, tanggal, biaya daftar, dan deskripsi mengikuti event
                bersama. Gunakan Ubah event untuk mengubah detailnya.
            </p>
            <form class="grid gap-4" @submit.prevent="save">
                <div
                    v-if="Object.keys(form.errors).length"
                    class="rounded-lg border border-destructive/30 bg-destructive/5 p-3 text-sm text-destructive"
                    role="alert"
                >
                    <p v-for="(message, key) in form.errors" :key="key">
                        {{ message }}
                    </p>
                </div>
                <div v-if="resource !== 'settings'" class="grid gap-1.5">
                    <Label for="academy-name"
                        >Nama {{ titles[resource].toLowerCase() }}</Label
                    ><Input
                        id="academy-name"
                        :disabled="linkingEvent"
                        v-model="form.name"
                        required
                        maxlength="150"
                    />
                </div>
                <div
                    v-if="
                        [
                            'students',
                            'classes',
                            'packages',
                            'tournaments',
                        ].includes(resource)
                    "
                    class="grid gap-1.5"
                >
                    <Label for="academy-program">Program</Label
                    ><select
                        id="academy-program"
                        v-model.number="form.program_id"
                        :class="selectClass"
                        :disabled="resource === 'classes' && !!record"
                    >
                        <option
                            v-if="
                                resource === 'packages' ||
                                resource === 'tournaments'
                            "
                            :value="null"
                        >
                            Semua program
                        </option>
                        <option
                            v-for="p in workspace.programs"
                            :key="p.id"
                            :value="p.id"
                        >
                            {{ p.name }}
                        </option>
                    </select>
                </div>
                <template v-if="resource === 'students'">
                    <div class="grid grid-cols-2 gap-3">
                        <div class="grid gap-1.5">
                            <Label for="academy-phone">No. HP / WhatsApp</Label
                            ><Input
                                id="academy-phone"
                                v-model="form.phone"
                                type="tel"
                                required
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="academy-side">Sisi bermain</Label
                            ><select
                                id="academy-side"
                                v-model="form.side"
                                :class="selectClass"
                            >
                                <option value="left">Kiri</option>
                                <option value="right">Kanan</option>
                                <option value="both">Keduanya</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="academy-joined">Tanggal bergabung</Label
                        ><Input
                            id="academy-joined"
                            v-model="form.joined_on"
                            type="date"
                            required
                        />
                    </div>
                    <div v-if="workspace.can.linkAccounts" class="grid gap-1.5">
                        <Label for="academy-account">Akun login murid</Label
                        ><select
                            id="academy-account"
                            v-model.number="form.user_id"
                            :class="selectClass"
                        >
                            <option :value="null">Belum dihubungkan</option>
                            <option
                                v-for="u in workspace.accounts"
                                :key="u.id"
                                :value="u.id"
                            >
                                {{ u.name }} · @{{ u.username }}
                            </option>
                        </select>
                        <p class="text-xs text-muted-foreground">
                            Buat akun dengan izin Portal Murid di Kelola User,
                            lalu hubungkan di sini.
                        </p>
                    </div>
                    <label class="flex gap-2 text-sm"
                        ><input
                            v-model="form.video_consent"
                            type="checkbox"
                        />Sudah memberi persetujuan video latihan</label
                    >
                    <label class="flex gap-2 text-sm"
                        ><input
                            v-model="form.partner_opt_in"
                            type="checkbox"
                        />Tampil di Cari Teman Main</label
                    >
                    <label class="flex gap-2 text-sm"
                        ><input
                            v-model="form.team_candidate"
                            type="checkbox"
                        />Kandidat tim El Oasis</label
                    >
                    <div class="grid gap-1.5">
                        <Label for="academy-notes">Catatan</Label
                        ><Textarea id="academy-notes" v-model="form.notes" />
                    </div>
                </template>
                <template v-if="resource === 'classes'">
                    <div
                        class="rounded-lg border border-primary/25 bg-primary/5 p-3 text-sm"
                    >
                        Seluruh sesi langsung memblokir lapangan di Team. Sesi
                        90 menit memakai blok 2 jam. Jika satu tanggal bentrok,
                        seluruh kelas batal dibuat.
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="academy-cycle">Nama siklus</Label
                        ><Input
                            id="academy-cycle"
                            v-model="form.cycle"
                            required
                        />
                    </div>
                    <fieldset class="grid gap-4" :disabled="!!record">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="grid gap-1.5">
                                <Label for="academy-coach">Coach</Label
                                ><select
                                    id="academy-coach"
                                    v-model.number="form.coach_user_id"
                                    :class="selectClass"
                                    required
                                >
                                    <option
                                        v-for="u in workspace.teachers"
                                        :key="u.id"
                                        :value="u.id"
                                    >
                                        {{ u.name }}
                                    </option>
                                </select>
                            </div>
                            <div class="grid gap-1.5">
                                <Label for="academy-court">Lapangan</Label
                                ><select
                                    id="academy-court"
                                    v-model.number="form.court_id"
                                    :class="selectClass"
                                    required
                                >
                                    <option
                                        v-for="c in workspace.courts"
                                        :key="c.id"
                                        :value="c.id"
                                    >
                                        {{ c.name }}
                                    </option>
                                </select>
                            </div>
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="academy-start"
                                >Tanggal mulai siklus</Label
                            ><Input
                                id="academy-start"
                                v-model="form.start_date"
                                type="date"
                                required
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label>Hari latihan</Label>
                            <div class="flex flex-wrap gap-3">
                                <label
                                    v-for="(day, i) in DAYS"
                                    :key="i"
                                    class="flex items-center gap-1.5 text-sm"
                                    ><input
                                        v-model="form.days"
                                        type="checkbox"
                                        :value="i"
                                    />{{ day }}</label
                                >
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="grid gap-1.5">
                                <Label for="academy-time">Jam mulai (WIB)</Label
                                ><Input
                                    id="academy-time"
                                    v-model="form.start_time"
                                    type="time"
                                    required
                                />
                            </div>
                            <div class="grid gap-1.5">
                                <Label for="academy-duration"
                                    >Durasi (menit)</Label
                                ><Input
                                    id="academy-duration"
                                    v-model.number="form.duration_minutes"
                                    type="number"
                                    min="90"
                                    max="240"
                                    required
                                />
                            </div>
                            <div class="grid gap-1.5">
                                <Label for="academy-weeks"
                                    >Lama siklus (minggu)</Label
                                ><Input
                                    id="academy-weeks"
                                    v-model.number="form.weeks"
                                    type="number"
                                    min="1"
                                    max="12"
                                    required
                                />
                            </div>
                            <div class="grid gap-1.5">
                                <Label for="academy-capacity"
                                    >Kapasitas per sesi</Label
                                ><Input
                                    id="academy-capacity"
                                    v-model.number="form.capacity"
                                    type="number"
                                    min="1"
                                    max="30"
                                    required
                                />
                            </div>
                        </div>
                    </fieldset>
                    <p v-if="record" class="text-xs text-muted-foreground">
                        Jadwal kelas tersimpan sebagai riwayat. Untuk perubahan
                        jadwal, batalkan kelas dan buat siklus baru.
                    </p>
                </template>
                <template v-if="resource === 'packages'">
                    <div class="grid gap-1.5">
                        <Label for="academy-kind">Jenis paket</Label
                        ><Input
                            id="academy-kind"
                            v-model="form.kind"
                            required
                        />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="grid gap-1.5">
                            <Label for="academy-quota">Jumlah sesi</Label
                            ><Input
                                id="academy-quota"
                                v-model.number="form.sessions"
                                type="number"
                                min="1"
                                max="100"
                                required
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="academy-makeup">Jatah pengganti</Label
                            ><Input
                                id="academy-makeup"
                                v-model.number="form.makeup_quota"
                                type="number"
                                min="0"
                                :max="form.sessions"
                                required
                            />
                        </div>
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="academy-price">Harga (Rupiah)</Label
                        ><MoneyInput
                            id="academy-price"
                            v-model="form.price"
                            placeholder="Kosong = tanya admin"
                        />
                    </div>
                </template>
                <template v-if="resource === 'tournaments'">
                    <div class="grid gap-1.5">
                        <Label for="academy-format">Format</Label
                        ><select
                            id="academy-format"
                            v-model="form.format"
                            :class="selectClass"
                        >
                            <option value="americano">Americano</option>
                            <option value="mexicano">Mexicano</option>
                            <option value="teams">
                                Tim tetap (round robin)
                            </option>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="grid gap-1.5">
                            <Label for="tourney-date">Tanggal</Label
                            ><Input
                                id="tourney-date"
                                :disabled="linkingEvent"
                                v-model="form.date"
                                type="date"
                                required
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="tourney-time">Jam mulai</Label
                            ><Input
                                id="tourney-time"
                                v-model="form.start_time"
                                type="time"
                                required
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="tourney-courts">Jumlah lapangan</Label
                            ><Input
                                id="tourney-courts"
                                v-model.number="form.courts"
                                type="number"
                                min="1"
                                max="10"
                                required
                            />
                        </div>
                        <div class="col-span-2 grid gap-2 rounded border p-3">
                            <b class="text-sm">Lapangan fisik yang diblokir</b>
                            <p class="text-xs text-muted-foreground">
                                Pilih lapangan serta rentang jam. Jadwal Team
                                otomatis diblokir pada tanggal turnamen.
                            </p>
                            <label
                                v-for="c in workspace.courts"
                                :key="c.id"
                                class="flex gap-2 text-sm"
                                ><input
                                    v-model="form.court_ids"
                                    type="checkbox"
                                    :value="c.id"
                                />{{ c.name }}</label
                            >
                            <div class="grid grid-cols-2 gap-3">
                                <label class="grid gap-1 text-sm"
                                    >Jam blokir mulai<Input
                                        :model-value="form.start_hour ?? ''"
                                        @update:model-value="
                                            (v) =>
                                                (form.start_hour =
                                                    v === '' ? null : Number(v))
                                        "
                                        type="number"
                                        min="0"
                                        max="23"
                                        :required="
                                            !!form.court_ids.length
                                        " /></label
                                ><label class="grid gap-1 text-sm"
                                    >Jam blokir selesai<Input
                                        :model-value="form.end_hour ?? ''"
                                        @update:model-value="
                                            (v) =>
                                                (form.end_hour =
                                                    v === '' ? null : Number(v))
                                        "
                                        type="number"
                                        min="1"
                                        max="24"
                                        :required="!!form.court_ids.length"
                                /></label>
                            </div>
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="tourney-rounds">Jumlah ronde</Label
                            ><Input
                                id="tourney-rounds"
                                v-model.number="form.rounds"
                                type="number"
                                min="1"
                                max="20"
                                required
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="tourney-points"
                                >Total poin per laga</Label
                            ><Input
                                id="tourney-points"
                                v-model.number="form.points"
                                type="number"
                                min="1"
                                max="100"
                                required
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="tourney-fee"
                                >Biaya daftar (opsional)</Label
                            ><MoneyInput
                                id="tourney-fee"
                                :disabled="linkingEvent"
                                v-model="form.fee"
                            />
                        </div>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Biaya turnamen hanya informasi. Penerimaan uang dicatat
                        melalui Keuangan Team.
                    </p>
                </template>
                <div
                    v-if="resource === 'packages' || resource === 'tournaments'"
                    class="grid gap-1.5"
                >
                    <Label for="academy-description">Deskripsi</Label
                    ><Textarea
                        id="academy-description"
                        :disabled="linkingEvent"
                        v-model="form.description"
                    />
                </div>
                <template v-if="resource === 'programs'">
                    <div class="grid gap-1.5">
                        <Label for="academy-slug">Kode program</Label
                        ><Input
                            id="academy-slug"
                            v-model="form.slug"
                            :disabled="!!record"
                            required
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="academy-audience">Untuk siapa</Label
                        ><Input
                            id="academy-audience"
                            v-model="form.audience"
                            required
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="academy-focus">Fokus program</Label
                        ><Textarea
                            id="academy-focus"
                            v-model="form.focus"
                            required
                        />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="grid gap-1.5">
                            <Label for="promo-avg"
                                >Rata-rata minimal naik level</Label
                            ><Input
                                id="promo-avg"
                                v-model.number="form.promotion.minAvg"
                                type="number"
                                min="1"
                                max="5"
                                step="0.1"
                                required
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="promo-each"
                                >Nilai minimal setiap aspek</Label
                            ><Input
                                id="promo-each"
                                v-model.number="form.promotion.minEach"
                                type="number"
                                min="1"
                                max="5"
                                step="0.5"
                                required
                            />
                        </div>
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="promo-next">Program berikutnya</Label
                        ><select
                            id="promo-next"
                            v-model="form.promotion.nextId"
                            :class="selectClass"
                        >
                            <option :value="null">
                                Tidak ada / seleksi tim
                            </option>
                            <option
                                v-for="p in workspace.programs.filter(
                                    (p) => p.id !== record?.id,
                                )"
                                :key="p.id"
                                :value="p.slug"
                            >
                                {{ p.name }}
                            </option>
                        </select>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="form.curriculum.length >= 12"
                            @click="
                                form.curriculum.push({
                                    theme: '',
                                    tech: '',
                                    drill: '',
                                    game: '',
                                })
                            "
                            >Tambah minggu</Button
                        ><Button
                            v-if="form.curriculum.length"
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="form.curriculum.pop()"
                            >Hapus minggu terakhir</Button
                        >
                    </div>
                    <fieldset
                        v-for="(week, i) in form.curriculum"
                        :key="i"
                        class="grid gap-2 rounded-lg border p-3"
                    >
                        <legend class="px-1 text-sm font-bold">
                            Minggu {{ i + 1 }}
                        </legend>
                        <Input
                            v-model="week.theme"
                            :aria-label="`Tema minggu ${i + 1}`"
                            placeholder="Tema"
                            required
                        /><Input
                            v-model="week.tech"
                            :aria-label="`Teknik minggu ${i + 1}`"
                            placeholder="Teknik"
                            required
                        /><Input
                            v-model="week.drill"
                            :aria-label="`Drill minggu ${i + 1}`"
                            placeholder="Drill"
                            required
                        /><Input
                            v-model="week.game"
                            :aria-label="`Permainan minggu ${i + 1}`"
                            placeholder="Permainan situasi"
                            required
                        />
                    </fieldset>
                </template>
                <template v-if="resource === 'settings'">
                    <div class="grid gap-1.5">
                        <Label for="academy-tagline">Tagline</Label
                        ><Input
                            id="academy-tagline"
                            v-model="form.tagline"
                            required
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="academy-address">Alamat</Label
                        ><Input id="academy-address" v-model="form.address" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="academy-ig">Instagram</Label
                        ><Input id="academy-ig" v-model="form.instagram" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="academy-wa">WhatsApp admin</Label
                        ><Input id="academy-wa" v-model="form.whatsapp" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="academy-cutoff"
                            >Batas izin sebelum sesi (jam)</Label
                        ><Input
                            id="academy-cutoff"
                            v-model.number="form.leave_cutoff_hours"
                            type="number"
                            min="0"
                            max="168"
                            required
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="academy-policy"
                            >Aturan (satu per baris)</Label
                        ><Textarea
                            id="academy-policy"
                            v-model="form.policyText"
                            rows="5"
                            required
                        />
                    </div>
                    <fieldset
                        v-for="(rubric, key) in form.rubric"
                        :key="key"
                        class="grid gap-2 rounded-lg border p-3"
                    >
                        <legend class="px-1 text-sm font-bold">
                            Rubrik {{ workspace.aspects[key] ?? key }}
                        </legend>
                        <Input
                            v-model="rubric.a1"
                            :aria-label="`${key} nilai 1`"
                            placeholder="Deskripsi nilai 1"
                            required
                        /><Input
                            v-model="rubric.a3"
                            :aria-label="`${key} nilai 3`"
                            placeholder="Deskripsi nilai 3"
                            required
                        /><Input
                            v-model="rubric.a5"
                            :aria-label="`${key} nilai 5`"
                            placeholder="Deskripsi nilai 5"
                            required
                        />
                    </fieldset>
                </template>
                <label
                    v-if="
                        ['students', 'packages', 'programs'].includes(resource)
                    "
                    class="flex items-center gap-2 text-sm"
                    ><input
                        v-model="form.is_active"
                        type="checkbox"
                    />Aktif</label
                >
                <Button :disabled="form.processing" class="bg-brand-gradient"
                    >Simpan {{ titles[resource].toLowerCase() }}</Button
                >
            </form>
        </DialogContent></Dialog
    >
</template>
