<script setup lang="ts">
import AcademyRequestContact from './AcademyRequestContact.vue';
import { router, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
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
import { action, index } from '@/routes/academy';
import type { Workspace, Enrollment, AcademyRequest, Match } from './types';
import { LABELS } from './types';
export type Operation = {
    mode:
        | 'enroll'
        | 'enrollment'
        | 'payment'
        | 'request'
        | 'resolve-request'
        | 'match';
    enrollment?: Enrollment;
    request?: AcademyRequest;
    match?: Match;
    type?: string;
    sessionId?: number;
    packageId?: number;
    studentId?: number;
    classId?: number;
};
const selected = defineModel<Operation | null>('selected', { default: null });
const props = defineProps<{ workspace: Workspace }>();
const form = useForm({
    id: null as number | null,
    student_id: null as number | null,
    package_id: null as number | null,
    program_id: null as number | null,
    class_id: null as number | null,
    start_date: '',
    targetsText: '',
    status: 'active',
    amount: null as number | null,
    date: '',
    method: 'transfer',
    type: 'prospect',
    name: '',
    phone: '',
    experience: '',
    reason: '',
    session_id: null as number | null,
    response: '',
    allow_late: false,
    allow_shared_phone: false,
    team_a: [0, 0],
    team_b: [0, 0],
    score_a: '' as number | '',
    score_b: '' as number | '',
    stats: {} as Match['stats'],
});
const titles = {
    enroll: 'Daftarkan paket',
    enrollment: 'Penempatan kelas dan target',
    payment: 'Catat pembayaran paket',
    request: 'Kirim permintaan',
    'resolve-request': 'Tanggapi permintaan',
    match: 'Skor pertandingan',
};
const chosenPlayers = computed(() =>
    [...form.team_a, ...form.team_b].filter(Boolean),
);
watch(chosenPlayers, (ids) => {
    for (const id of ids) form.stats[id] ??= { w: 0, ue: 0 };
    for (const key of Object.keys(form.stats))
        if (!ids.includes(Number(key))) delete form.stats[key];
});
watch(selected, (value) => {
    if (!value) return;
    form.reset();
    form.clearErrors();
    form.date = form.start_date = props.workspace.today;
    form.student_id =
        value.studentId ?? props.workspace.students[0]?.id ?? null;
    form.package_id =
        value.packageId ?? props.workspace.packages[0]?.id ?? null;
    form.class_id = value.classId ?? null;
    form.session_id = value.sessionId ?? null;
    form.type = value.type ?? 'prospect';
    form.stats = {};
    if (value.enrollment) {
        const e = value.enrollment;
        form.id = e.id;
        form.student_id = e.student_id;
        form.package_id = e.package_id;
        form.class_id = e.class_id;
        form.targetsText = e.targets.join('\n');
        form.amount = e.price_snapshot ?? null;
        form.status = e.status === 'waiting' ? 'active' : e.status;
    }
    if (value.request) {
        form.id = value.request.id;
        form.status = 'approved';
        if (value.request.type === 'prospect') {
            form.student_id = value.request.student_id;
            form.name = value.request.name ?? '';
            form.phone = value.request.phone ?? '';
            form.package_id =
                value.request.package_id ??
                props.workspace.packages.find((p) => p.is_active)?.id ??
                null;
            form.program_id =
                props.workspace.packages.find((p) => p.id === form.package_id)
                    ?.program_id ??
                props.workspace.programs.find((p) => p.is_active)?.id ??
                null;
        }
    }
    if (value.match) {
        const m = value.match;
        form.id = m.id;
        form.date = m.date.slice(0, 10);
        form.team_a = [...m.team_a];
        form.team_b = [...m.team_b];
        form.score_a = m.score_a ?? '';
        form.score_b = m.score_b ?? '';
        form.stats = Object.fromEntries(
            Object.entries(m.stats).map(([key, value]) => [key, { ...value }]),
        );
    }
});
watch(
    () => form.package_id,
    (id) => {
        if (
            selected.value?.mode !== 'resolve-request' ||
            selected.value.request?.type !== 'prospect'
        )
            return;
        const programId = props.workspace.packages.find(
            (p) => p.id === id,
        )?.program_id;
        if (programId) form.program_id = programId;
        form.class_id = null;
    },
);
watch(
    () => form.program_id,
    () => {
        if (selected.value?.request?.type === 'prospect') form.class_id = null;
    },
);
function submit(): void {
    if (!selected.value) return;
    const processingProspect =
        selected.value.mode === 'resolve-request' &&
        selected.value.request?.type === 'prospect' &&
        form.status === 'approved';
    form.transform((data) => ({
        ...data,
        targets: data.targetsText
            .split('\n')
            .map((s) => s.trim())
            .filter(Boolean),
    }));
    form.post(action(selected.value.mode).url, {
        preserveScroll: true,
        onSuccess: () => {
            selected.value = null;
            if (processingProspect)
                router.visit(index({ query: { section: 'students' } }).url);
        },
    });
}
const selectClass = 'h-9 w-full rounded-md border bg-background px-3 text-sm';
</script>
<template>
    <Dialog
        :open="!!selected"
        @update:open="
            (value) => {
                if (!value) selected = null;
            }
        "
        ><DialogContent
            class="max-h-[90dvh] overflow-y-auto max-sm:h-dvh max-sm:max-h-dvh max-sm:w-screen max-sm:max-w-none max-sm:rounded-none sm:max-w-xl"
            ><DialogHeader
                ><DialogTitle>{{
                    selected ? titles[selected.mode] : ''
                }}</DialogTitle
                ><DialogDescription
                    >Permintaan dan perubahan diperiksa oleh
                    server.</DialogDescription
                ></DialogHeader
            >
            <form v-if="selected" class="grid gap-4" @submit.prevent="submit">
                <div
                    v-if="Object.keys(form.errors).length"
                    class="rounded-lg border border-destructive/30 p-3 text-sm text-destructive"
                    role="alert"
                >
                    <p v-for="(message, key) in form.errors" :key="key">
                        {{ message }}
                    </p>
                </div>
                <template
                    v-if="
                        selected.mode === 'enroll' ||
                        selected.mode === 'enrollment'
                    "
                >
                    <template v-if="selected.mode === 'enroll'"
                        ><div class="grid gap-1.5">
                            <Label for="enroll-student">Murid</Label
                            ><select
                                id="enroll-student"
                                v-model.number="form.student_id"
                                :class="selectClass"
                                required
                            >
                                <option
                                    v-for="s in workspace.students.filter(
                                        (s) => s.is_active,
                                    )"
                                    :key="s.id"
                                    :value="s.id"
                                >
                                    {{ s.name }}
                                </option>
                            </select>
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="enroll-package">Paket</Label
                            ><select
                                id="enroll-package"
                                v-model.number="form.package_id"
                                :class="selectClass"
                                required
                            >
                                <option
                                    v-for="p in workspace.packages.filter(
                                        (p) => p.is_active,
                                    )"
                                    :key="p.id"
                                    :value="p.id"
                                >
                                    {{ p.name }}
                                </option>
                            </select>
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="enroll-date">Tanggal mulai</Label
                            ><Input
                                id="enroll-date"
                                v-model="form.start_date"
                                type="date"
                                required
                            /></div
                    ></template>
                    <div class="grid gap-1.5">
                        <Label for="enroll-class">Kelas</Label
                        ><select
                            id="enroll-class"
                            v-model.number="form.class_id"
                            :class="selectClass"
                            :disabled="!!selected.enrollment?.class_id"
                        >
                            <option :value="null">Menunggu penempatan</option>
                            <option
                                v-for="c in workspace.classes.filter(
                                    (c) => c.status === 'active',
                                )"
                                :key="c.id"
                                :value="c.id"
                            >
                                {{ c.name }} · {{ c.cycle }}
                            </option>
                        </select>
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="enroll-targets"
                            >Target siklus (satu per baris)</Label
                        ><Textarea
                            id="enroll-targets"
                            v-model="form.targetsText"
                            rows="3"
                        />
                    </div>
                    <div
                        v-if="selected.mode === 'enrollment'"
                        class="grid gap-1.5"
                    >
                        <Label for="enroll-status">Status paket</Label
                        ><select
                            id="enroll-status"
                            v-model="form.status"
                            :class="selectClass"
                        >
                            <option value="active">
                                Aktif / menunggu kelas
                            </option>
                            <option value="completed">Selesai</option>
                        </select>
                    </div>
                </template>
                <template v-if="selected.mode === 'payment'">
                    <p class="rounded-lg border bg-muted/30 p-3 text-sm">
                        Pembayaran dicatat satu kali untuk paket ini dan
                        otomatis masuk ke Keuangan Team.
                    </p>
                    <div class="grid gap-1.5">
                        <Label for="payment-amount">Nominal (Rupiah)</Label
                        ><MoneyInput
                            id="payment-amount"
                            v-model="form.amount"
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="payment-date">Tanggal pembayaran</Label
                        ><Input
                            id="payment-date"
                            v-model="form.date"
                            type="date"
                            :max="workspace.today"
                            required
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="payment-method">Metode</Label
                        ><select
                            id="payment-method"
                            v-model="form.method"
                            :class="selectClass"
                        >
                            <option value="cash">Tunai</option>
                            <option value="transfer">Transfer</option>
                            <option value="qris">QRIS</option>
                            <option value="card">Kartu</option>
                            <option value="other">Lainnya</option>
                        </select>
                    </div>
                </template>
                <template v-if="selected.mode === 'request'">
                    <p class="text-sm font-semibold">
                        {{ LABELS[form.type] ?? form.type }}
                    </p>
                    <template v-if="form.type === 'prospect'"
                        ><div class="grid gap-1.5">
                            <Label for="request-name">Nama lengkap</Label
                            ><Input
                                id="request-name"
                                v-model="form.name"
                                required
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="request-phone">WhatsApp</Label
                            ><Input
                                id="request-phone"
                                v-model="form.phone"
                                type="tel"
                                required
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="request-exp">Pengalaman bermain</Label
                            ><Input
                                id="request-exp"
                                v-model="form.experience"
                                placeholder="Belum pernah / baru mulai / rutin bermain"
                            /></div
                    ></template>
                    <div
                        v-if="
                            form.type === 'package' || form.type === 'prospect'
                        "
                        class="grid gap-1.5"
                    >
                        <Label for="request-package">Paket yang diminati</Label
                        ><select
                            id="request-package"
                            v-model.number="form.package_id"
                            :class="selectClass"
                        >
                            <option
                                v-for="p in workspace.packages"
                                :key="p.id"
                                :value="p.id"
                            >
                                {{ p.name }}
                            </option>
                        </select>
                    </div>
                    <div
                        v-if="form.type === 'leave' || form.type === 'partner'"
                        class="grid gap-1.5"
                    >
                        <Label for="request-reason">{{
                            form.type === 'leave'
                                ? 'Alasan izin'
                                : 'Kapan Anda bisa bermain?'
                        }}</Label
                        ><Textarea
                            id="request-reason"
                            v-model="form.reason"
                            required
                        />
                    </div>
                    <p
                        v-if="form.type === 'leave'"
                        class="text-xs text-muted-foreground"
                    >
                        Izin paling lambat
                        {{ workspace.settings?.leave_cutoff_hours ?? 12 }} jam
                        sebelum sesi. Admin akan meninjau pengajuan ini.
                    </p>
                </template>
                <template v-if="selected.mode === 'resolve-request'">
                    <div class="rounded-lg border bg-muted/30 p-3 text-sm">
                        <b>{{
                            selected.request?.name ??
                            workspace.students.find(
                                (s) => s.id === selected?.request?.student_id,
                            )?.name
                        }}</b>
                        <p>{{ selected.request?.phone }}</p>
                        <AcademyRequestContact
                            :contact="
                                selected.request?.whatsapp_contact ?? null
                            "
                        />
                        <p>{{ selected.request?.experience }}</p>
                        <p>{{ selected.request?.reason }}</p>
                        <p>{{ LABELS[selected.request?.type ?? ''] }}</p>
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="request-resolution">Keputusan</Label
                        ><select
                            id="request-resolution"
                            v-model="form.status"
                            :class="selectClass"
                        >
                            <option value="approved">Setujui</option>
                            <option value="rejected">Tolak</option>
                        </select>
                    </div>
                    <div
                        v-if="
                            selected.request?.type === 'prospect' &&
                            form.status === 'approved'
                        "
                        class="grid gap-4 rounded-lg border p-4"
                    >
                        <p class="text-sm text-muted-foreground">
                            Menyetujui akan langsung membuat atau menghubungkan
                            profil murid dan mendaftarkan paket. Pembayaran
                            dicatat terpisah.
                        </p>
                        <div class="grid gap-1.5">
                            <Label for="prospect-existing">Profil murid</Label>
                            <select
                                id="prospect-existing"
                                v-model.number="form.student_id"
                                :class="selectClass"
                            >
                                <option :value="null">Buat murid baru</option>
                                <option
                                    v-for="student in workspace.students"
                                    :key="student.id"
                                    :value="student.id"
                                >
                                    {{ student.name }} — {{ student.phone }}
                                </option>
                            </select>
                        </div>
                        <div class="grid gap-1.5">
                            <label
                                v-if="!form.student_id"
                                class="flex items-start gap-2 text-sm"
                                ><input
                                    v-model="form.allow_shared_phone"
                                    type="checkbox"
                                    class="mt-1"
                                />
                                Nomor WhatsApp ini adalah kontak wali bersama
                                untuk murid yang berbeda (misalnya kakak dan
                                adik).</label
                            >
                            <Label for="approve-prospect-name">Nama murid</Label
                            ><Input
                                id="approve-prospect-name"
                                v-model="form.name"
                                required
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="approve-prospect-phone">WhatsApp</Label
                            ><Input
                                id="approve-prospect-phone"
                                v-model="form.phone"
                                type="tel"
                                required
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="approve-prospect-package">Paket</Label>
                            <select
                                id="approve-prospect-package"
                                v-model.number="form.package_id"
                                :class="selectClass"
                                required
                            >
                                <option :value="null" disabled>
                                    Pilih paket
                                </option>
                                <option
                                    v-for="p in workspace.packages.filter(
                                        (p) => p.is_active,
                                    )"
                                    :key="p.id"
                                    :value="p.id"
                                >
                                    {{ p.name }}
                                </option>
                            </select>
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="approve-prospect-program"
                                >Program</Label
                            >
                            <select
                                id="approve-prospect-program"
                                v-model.number="form.program_id"
                                :class="selectClass"
                                required
                                :disabled="
                                    !!workspace.packages.find(
                                        (p) => p.id === form.package_id,
                                    )?.program_id
                                "
                            >
                                <option :value="null" disabled>
                                    Pilih program
                                </option>
                                <option
                                    v-for="p in workspace.programs.filter(
                                        (p) => p.is_active,
                                    )"
                                    :key="p.id"
                                    :value="p.id"
                                >
                                    {{ p.name }}
                                </option>
                            </select>
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="approve-prospect-class"
                                >Penempatan kelas</Label
                            >
                            <select
                                id="approve-prospect-class"
                                v-model.number="form.class_id"
                                :class="selectClass"
                            >
                                <option :value="null">Menunggu kelas</option>
                                <option
                                    v-for="c in workspace.classes.filter(
                                        (c) =>
                                            c.status === 'active' &&
                                            c.program_id === form.program_id,
                                    )"
                                    :key="c.id"
                                    :value="c.id"
                                >
                                    {{ c.name }}
                                </option>
                            </select>
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="approve-prospect-date"
                                >Tanggal mulai</Label
                            ><Input
                                id="approve-prospect-date"
                                v-model="form.start_date"
                                type="date"
                                required
                            />
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Tanpa kelas, profil murid tetap terdaftar dan paket
                            berstatus menunggu kelas. Akun login serta
                            persetujuan video/komunitas tidak dibuat otomatis.
                        </p>
                    </div>
                    <div
                        v-if="selected.request?.type === 'package'"
                        class="grid gap-1.5"
                    >
                        <Label for="request-class">Penempatan kelas</Label
                        ><select
                            id="request-class"
                            v-model.number="form.class_id"
                            :class="selectClass"
                        >
                            <option :value="null">Menunggu kelas</option>
                            <option
                                v-for="c in workspace.classes.filter(
                                    (c) => c.status === 'active',
                                )"
                                :key="c.id"
                                :value="c.id"
                            >
                                {{ c.name }}
                            </option>
                        </select>
                    </div>
                    <p
                        v-if="selected.request?.type === 'prospect'"
                        class="text-xs text-muted-foreground"
                    >
                        Setelah disetujui, buat profil murid dari menu Murid dan
                        hubungkan akun loginnya.
                    </p>
                    <label
                        v-if="selected.request?.type === 'leave'"
                        class="flex gap-2 text-sm"
                        ><input
                            v-model="form.allow_late"
                            type="checkbox"
                        />Persetujuan khusus: tetap beri jatah pengganti bila
                        pengajuan melewati batas izin.</label
                    >
                    <div class="grid gap-1.5">
                        <Label for="request-response">Tanggapan admin</Label
                        ><Textarea
                            id="request-response"
                            v-model="form.response"
                            required
                        />
                    </div>
                </template>
                <template v-if="selected.mode === 'match'">
                    <div class="grid gap-1.5">
                        <Label for="match-date">Tanggal</Label
                        ><Input
                            id="match-date"
                            v-model="form.date"
                            type="date"
                            :max="workspace.today"
                            :disabled="!!selected.match?.tournament_id"
                            required
                        />
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div
                            v-for="team in ['team_a', 'team_b'] as const"
                            :key="team"
                            class="grid gap-2"
                        >
                            <h3 class="text-sm font-bold">
                                Tim {{ team === 'team_a' ? 'A' : 'B' }}
                            </h3>
                            <select
                                v-for="i in [0, 1]"
                                :key="i"
                                v-model.number="form[team][i]"
                                :class="selectClass"
                                :aria-label="`Pemain ${i + 1} ${team}`"
                                :disabled="!!selected.match?.tournament_id"
                                required
                            >
                                <option :value="0">Pilih pemain</option>
                                <option
                                    v-for="p in workspace.players"
                                    :key="p.id"
                                    :value="p.id"
                                >
                                    {{ p.name }}
                                </option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="grid gap-1.5">
                            <Label for="match-score-a">Skor A</Label
                            ><Input
                                id="match-score-a"
                                v-model.number="form.score_a"
                                type="number"
                                min="0"
                                max="1000"
                                required
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="match-score-b">Skor B</Label
                            ><Input
                                id="match-score-b"
                                v-model.number="form.score_b"
                                type="number"
                                min="0"
                                max="1000"
                                required
                            />
                        </div>
                    </div>
                    <fieldset
                        v-for="id in chosenPlayers"
                        :key="id"
                        class="grid grid-cols-2 gap-3 rounded-lg border p-3"
                    >
                        <legend class="px-1 text-sm">
                            {{
                                workspace.players.find((p) => p.id === id)?.name
                            }}
                        </legend>
                        <div class="grid gap-1.5">
                            <Label :for="`winner-${id}`">Winner</Label
                            ><Input
                                :id="`winner-${id}`"
                                v-model.number="form.stats[id].w"
                                type="number"
                                min="0"
                                max="1000"
                            />
                        </div>
                        <div class="grid gap-1.5">
                            <Label :for="`error-${id}`">Unforced error</Label
                            ><Input
                                :id="`error-${id}`"
                                v-model.number="form.stats[id].ue"
                                type="number"
                                min="0"
                                max="1000"
                            />
                        </div>
                    </fieldset>
                </template>
                <Button class="bg-brand-gradient" :disabled="form.processing">{{
                    selected.mode === 'request'
                        ? 'Kirim permintaan'
                        : selected.mode === 'resolve-request' &&
                            selected.request?.type === 'prospect' &&
                            form.status === 'approved'
                          ? 'Setujui & proses murid'
                          : 'Simpan'
                }}</Button>
            </form>
        </DialogContent></Dialog
    >
</template>
