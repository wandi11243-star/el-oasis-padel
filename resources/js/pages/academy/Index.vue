<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import {
    BookOpen,
    CalendarDays,
    GraduationCap,
    Plus,
    Users,
    Trophy,
} from '@lucide/vue';
import AcademyCalendar from '@/components/app/academy/AcademyCalendar.vue';
import AcademyRequestList from '@/components/app/academy/AcademyRequestList.vue';
import AcademyRequestContact from '@/components/app/academy/AcademyRequestContact.vue';
import SharedEventDialog from '@/components/app/academy/SharedEventDialog.vue';
import type {
    CalendarEntry,
    SharedEvent,
} from '@/components/app/academy/calendar';
import AcademyCatalogDialog from '@/components/app/academy/AcademyCatalogDialog.vue';
import AcademyLessonDialog from '@/components/app/academy/AcademyLessonDialog.vue';
import AcademyAssessmentDialog from '@/components/app/academy/AcademyAssessmentDialog.vue';
import AcademyOperationDialog from '@/components/app/academy/AcademyOperationDialog.vue';
import type { Operation } from '@/components/app/academy/AcademyOperationDialog.vue';
import StudentHomeCard from '@/components/app/academy/StudentHomeCard.vue';
import AcademyStudentProfile from '@/components/app/academy/AcademyStudentProfile.vue';
import type {
    Workspace,
    CatalogResource,
    CatalogRecord,
    Student,
    Lesson,
    Assessment,
} from '@/components/app/academy/types';
import { DAYS, LABELS } from '@/components/app/academy/types';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import KpiCard from '@/components/app/KpiCard.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import PaginationBar from '@/components/app/PaginationBar.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { isAreaClick } from '@/lib/row-click';
import { index, action } from '@/routes/academy';
import { formatDate, formatRupiah } from '@/lib/format';
const props = defineProps<Workspace>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'Academy', href: index() }] },
});
const page = usePage();
const section = computed(
    () =>
        new URL(page.url, 'http://localhost').searchParams.get('section') ??
        'overview',
);
const titles: Record<string, string> = {
    overview: props.staff ? 'Dashboard Academy' : 'Academy kamu',
    schedule: 'Jadwal latihan',
    classes: 'Kelas & siklus',
    students: 'Murid Academy',
    requests: 'Permintaan masuk & riwayat',
    assessments: 'Evaluasi perkembangan',
    performance: 'Performa & rating',
    tournaments: 'Event & Turnamen',
    packages: 'Paket & pembayaran',
    programs: 'Program & kurikulum',
    settings: 'Pengaturan Academy',
    progress: 'Progres kamu',
    play: 'Main & cari pasangan',
};
const search = ref(props.studentFilters.q);
const catalogOpen = ref(false);
const resource = ref<CatalogResource>('students');
const record = ref<CatalogRecord | null>(null);
const lesson = ref<Lesson | null>(null);
const operation = ref<Operation | null>(null);
const evaluationOpen = ref(false);
const evaluation = ref<Assessment | null>(null);
const profile = ref<Student | null>(null);
const cancelledClass = ref<number | null>(null);
const calendarEvent = ref<SharedEvent | null>(null);
const editingEvent = ref<SharedEvent | null>(null);
const eventFormOpen = ref(false);
const setupEvent = ref<SharedEvent | null>(null);
const command = useForm({
    id: 0,
    student_id: null as number | null,
    join: true,
    assessment_id: 0,
    partner_opt_in: false,
    video_consent: false,
});
const ownStudent = computed(() =>
    props.students.find((s) => s.id === props.ownStudentId),
);
const upcoming = computed(() =>
    props.sessions.filter(
        (s) => s.date.slice(0, 10) >= props.today && s.status === 'scheduled',
    ),
);
// Staf menerima murid per halaman dari server; murid (portal) memakai daftarnya sendiri.
const filteredStudents = computed(
    () =>
        props.studentsPage?.data ??
        props.students.filter((s) =>
            `${s.name} ${s.phone}`
                .toLocaleLowerCase('id')
                .includes(search.value.toLocaleLowerCase('id')),
        ),
);
const classList = computed(() => props.classesPage?.data ?? props.classes);
const assessmentList = computed(
    () => props.assessmentsPage?.data ?? [...props.assessments].reverse(),
);
const friendlyMatches = computed(
    () =>
        props.friendlyMatchesPage?.data ??
        props.matches.filter((m) => !m.tournament_id).reverse(),
);
const enrollmentList = computed(
    () => props.enrollmentsPage?.data ?? props.enrollments,
);
function searchStudents(): void {
    router.get(
        index().url,
        { section: 'students', ...(search.value ? { q: search.value } : {}) },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}
const leaderboard = computed(() =>
    [...props.players].sort((a, b) => b.rating - a.rating),
);
function go(value: string): void {
    router.get(
        index().url,
        { section: value },
        { preserveState: true, preserveScroll: false },
    );
}
function edit(
    value: CatalogResource,
    selected: CatalogRecord | null = null,
): void {
    setupEvent.value = null;
    resource.value = value;
    record.value = selected;
    catalogOpen.value = true;
}
function assess(selected: Assessment | null = null): void {
    evaluation.value = selected;
    evaluationOpen.value = true;
}
function run(
    name: string,
    data: Record<string, string | number | boolean | null>,
): void {
    command.clearErrors();
    command
        .transform(() => data)
        .post(action(name).url, {
            preserveScroll: true,
            onSuccess: () => {
                cancelledClass.value = null;
            },
        });
}
function studentName(id: number | null): string {
    return (
        props.students.find((s) => s.id === id)?.name ??
        props.players.find((p) => p.id === id)?.name ??
        'Murid'
    );
}
function className(id: number | null): string {
    return props.classes.find((c) => c.id === id)?.name ?? 'Menunggu kelas';
}
function playerNames(ids: number[]): string {
    return ids.map(studentName).join(' / ');
}
function dateLabel(value: string): string {
    return formatDate(value.slice(0, 10));
}
function selectCalendar(entry: CalendarEntry): void {
    if (entry.session_id)
        lesson.value =
            props.sessions.find((s) => s.id === entry.session_id) ?? null;
    else
        calendarEvent.value =
            props.events.find((e) => e.id === entry.event_id) ?? null;
}
function editEvent(event: SharedEvent | null = null): void {
    editingEvent.value = event;
    calendarEvent.value = null;
    eventFormOpen.value = true;
}
function setupCompetition(event: SharedEvent): void {
    setupEvent.value = event;
    record.value = null;
    resource.value = 'tournaments';
    calendarEvent.value = null;
    catalogOpen.value = true;
}
function requestLeave(id: number): void {
    lesson.value = null;
    operation.value = { mode: 'request', type: 'leave', sessionId: id };
}
function showCompetition(id: number): void {
    calendarEvent.value = null;
    router.visit(
        index({ query: { section: 'tournaments' } }).url + '#tournament-' + id,
        { preserveScroll: false },
    );
}
function showPreferences(
    field: 'partner_opt_in' | 'video_consent',
    checked: boolean,
): void {
    if (!ownStudent.value) return;
    run('preferences', {
        partner_opt_in:
            field === 'partner_opt_in'
                ? checked
                : ownStudent.value.partner_opt_in,
        video_consent:
            field === 'video_consent'
                ? checked
                : ownStudent.value.video_consent,
    });
}

function showProfile(studentId: number): void {
    const student =
        props.studentsPage?.data.find((s) => s.id === studentId) ??
        props.students.find((s) => s.id === studentId) ??
        null;
    if (!student || !props.staff || props.profileStudentId === studentId) {
        profile.value = student;

        return;
    }
    // Riwayat evaluasi & paket murid dimuat saat profil dibuka, bukan untuk semua murid.
    router.reload({
        data: { profile: studentId },
        only: ['assessments', 'enrollments', 'profileStudentId'],
        onSuccess: () => {
            profile.value = student;
        },
    });
}

function openProfile(event: MouseEvent, studentId: number): void {
    if (isAreaClick(event)) showProfile(studentId);
}
</script>

<template>
    <Head :title="`${titles[section] ?? 'Academy'} · El Oasis`" />
    <div class="flex flex-col gap-6 p-4 lg:p-6">
        <PageHeader
            :title="titles[section] ?? 'Academy'"
            :description="
                settings?.tagline ??
                'Latihan terarah, progres terlihat, punya teman bermain.'
            "
        >
            <Button
                v-if="canManageEvents && section === 'tournaments'"
                variant="outline"
                @click="editEvent()"
                ><Plus />Buat event</Button
            >
            <Button
                v-if="can.manage && section === 'students'"
                class="bg-brand-gradient"
                @click="edit('students')"
                ><Plus />Tambah murid</Button
            >
            <Button
                v-if="can.manage && section === 'classes'"
                class="bg-brand-gradient"
                @click="edit('classes')"
                ><Plus />Buat kelas</Button
            >
            <Button
                v-if="can.manage && section === 'tournaments'"
                class="bg-brand-gradient"
                @click="edit('tournaments')"
                ><Plus />Buat turnamen</Button
            >
            <Button
                v-if="can.manage && section === 'packages'"
                class="bg-brand-gradient"
                @click="edit('packages')"
                ><Plus />Tambah paket</Button
            >
            <Button
                v-if="can.manage && section === 'programs'"
                class="bg-brand-gradient"
                @click="edit('programs')"
                ><Plus />Tambah program</Button
            >
            <Button
                v-if="(can.manage || can.teach) && section === 'assessments'"
                class="bg-brand-gradient"
                @click="assess()"
                >Isi evaluasi</Button
            >
            <Button
                v-if="can.manage && section === 'performance'"
                class="bg-brand-gradient"
                @click="operation = { mode: 'match' }"
                >Catat laga persahabatan</Button
            >
        </PageHeader>
        <div
            v-if="Object.keys(command.errors).length"
            role="alert"
            class="rounded-lg border border-destructive/30 bg-destructive/5 p-3 text-sm text-destructive"
        >
            <p v-for="(message, key) in command.errors" :key="key">
                {{ message }}
            </p>
        </div>

        <template v-if="section === 'overview'">
            <div v-if="staff" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <KpiCard
                    label="Murid aktif"
                    :value="students.filter((s) => s.is_active).length"
                /><KpiCard
                    label="Kelas aktif"
                    :value="classes.filter((c) => c.status === 'active').length"
                /><KpiCard
                    label="Sesi berikutnya"
                    :value="upcoming.length"
                /><KpiCard
                    label="Permintaan menunggu"
                    :value="requestSummary.pending ?? 0"
                />
            </div>
            <template v-else-if="ownStudent">
                <StudentHomeCard v-if="studentHome" :home="studentHome" />
                <AcademyStudentProfile
                    :student="ownStudent"
                    :workspace="$props"
                />
            </template>
            <section
                v-else
                class="grid gap-5 rounded-2xl border bg-card p-6 sm:p-8"
            >
                <div
                    class="flex size-12 items-center justify-center rounded-xl bg-primary/10 text-primary"
                >
                    <GraduationCap class="size-7" />
                </div>
                <div>
                    <p
                        class="text-xs font-bold tracking-widest text-primary uppercase"
                    >
                        El Oasis Academy
                    </p>
                    <h2 class="mt-2 text-2xl font-extrabold">
                        Mulai dari kelas yang tepat untukmu.
                    </h2>
                    <p
                        class="mt-3 max-w-xl text-sm leading-relaxed text-muted-foreground"
                    >
                        Program bertahap, latihan terstruktur, evaluasi yang
                        terlihat. Ajukan penilaian awal agar coach dapat
                        menentukan program yang sesuai.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Button
                        class="bg-brand-gradient"
                        @click="
                            operation = { mode: 'request', type: 'prospect' }
                        "
                        >Ajukan penilaian awal</Button
                    ><Button variant="outline" @click="go('programs')"
                        >Lihat program</Button
                    ><Button variant="outline" @click="go('packages')"
                        >Lihat paket</Button
                    >
                </div>
            </section>
            <div class="grid items-start gap-6 xl:grid-cols-2">
                <section class="rounded-xl border bg-card p-4">
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="flex items-center gap-2 font-bold">
                            <CalendarDays class="size-4 text-primary" />Latihan
                            berikutnya
                        </h2>
                        <Button
                            variant="outline"
                            size="sm"
                            @click="go('schedule')"
                            >Lihat jadwal</Button
                        >
                    </div>
                    <button
                        v-for="s in upcoming.slice(0, 6)"
                        :key="s.id"
                        class="flex w-full items-center justify-between gap-3 border-b px-2 py-3 text-left last:border-0 hover:bg-muted/60"
                        @click="lesson = s"
                    >
                        <div class="min-w-0 flex-1">
                            <b class="text-sm">{{ s.theme }}</b>
                            <p class="text-xs text-muted-foreground">
                                {{ className(s.class_id) }} · Minggu
                                {{ s.week }}
                            </p>
                        </div>
                        <span
                            class="shrink-0 text-right text-xs whitespace-nowrap text-muted-foreground"
                            >{{ dateLabel(s.date) }}<br />{{
                                s.start_time
                            }}
                            WIB</span
                        >
                    </button>
                    <p
                        v-if="!upcoming.length"
                        class="py-8 text-center text-sm text-muted-foreground"
                    >
                        Belum ada sesi mendatang.
                    </p>
                </section>
                <section class="rounded-xl border bg-card p-4">
                    <h2 class="mb-3 font-bold">
                        {{ staff ? 'Permintaan masuk' : 'Permintaan kamu' }}
                    </h2>
                    <Button
                        as-child
                        variant="outline"
                        size="sm"
                        class="mb-3 h-auto min-h-8 py-1 whitespace-normal"
                    >
                        <a :href="index({ query: { section: 'requests' } }).url"
                            >Lihat semua permintaan & riwayat</a
                        >
                    </Button>
                    <div
                        v-for="r in requests.slice(0, 8)"
                        :key="r.id"
                        class="flex flex-col items-start justify-between gap-3 border-b py-3 last:border-0 sm:flex-row"
                    >
                        <div>
                            <b class="text-sm"
                                >{{ r.name ?? studentName(r.student_id) }} ·
                                {{ LABELS[r.type] }}</b
                            >
                            <p class="text-xs text-muted-foreground">
                                {{ r.reason ?? r.experience }} {{ r.response }}
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <AcademyRequestContact
                                :contact="r.whatsapp_contact"
                            />
                            <Button
                                v-if="
                                    r.type === 'prospect' &&
                                    r.status === 'approved' &&
                                    r.student_id &&
                                    can.view
                                "
                                as-child
                                size="sm"
                                variant="outline"
                                ><a
                                    :href="
                                        index({
                                            query: { section: 'students' },
                                        }).url
                                    "
                                    >Lihat murid</a
                                ></Button
                            >
                            <Button
                                v-if="can.manage && r.status === 'pending'"
                                size="sm"
                                variant="outline"
                                @click="
                                    operation = {
                                        mode: 'resolve-request',
                                        request: r,
                                    }
                                "
                                >Tanggapi</Button
                            ><span
                                v-else
                                class="rounded-full bg-muted px-2 py-1 text-xs"
                                >{{ LABELS[r.status] }}</span
                            >
                        </div>
                    </div>
                    <p
                        v-if="!requests.length"
                        class="py-8 text-center text-sm text-muted-foreground"
                    >
                        Belum ada permintaan.
                    </p>
                </section>
            </div>
            <div v-if="can.manage" class="grid gap-3 sm:grid-cols-3">
                <Button
                    variant="outline"
                    class="h-auto justify-start gap-3 p-4"
                    @click="edit('classes')"
                    ><CalendarDays />Buat kelas & jadwal</Button
                ><Button
                    variant="outline"
                    class="h-auto justify-start gap-3 p-4"
                    @click="edit('students')"
                    ><Users />Daftarkan murid</Button
                ><Button
                    variant="outline"
                    class="h-auto justify-start gap-3 p-4"
                    @click="operation = { mode: 'enroll' }"
                    ><BookOpen />Aktifkan paket</Button
                >
            </div>
        </template>

        <template v-else-if="section === 'requests'"
            ><AcademyRequestList
                :workspace="$props"
                @reply="
                    operation = { mode: 'resolve-request', request: $event }
                "
        /></template>
        <template v-else-if="section === 'schedule'">
            <AcademyCalendar
                v-if="calendar"
                :calendar="calendar"
                @select="selectCalendar"
            />
        </template>

        <template v-else-if="section === 'classes'">
            <div class="grid gap-4 lg:grid-cols-2">
                <article
                    v-for="c in classList"
                    :key="c.id"
                    class="grid content-start gap-4 rounded-xl border bg-card p-5"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p
                                class="text-xs font-bold tracking-wide text-primary uppercase"
                            >
                                {{
                                    programs.find((p) => p.id === c.program_id)
                                        ?.name
                                }}
                            </p>
                            <h2 class="mt-1 text-lg font-bold">{{ c.name }}</h2>
                            <p class="text-sm text-muted-foreground">
                                {{ c.cycle }} · {{ LABELS[c.status] }}
                            </p>
                        </div>
                        <GraduationCap class="size-6 text-primary/60" />
                    </div>
                    <p class="text-sm">
                        {{ c.days.map((d) => DAYS[d]).join(', ') }} ·
                        {{ c.start_time }} WIB ·
                        {{ c.duration_minutes }} menit<br /><span
                            class="text-muted-foreground"
                            >{{
                                teachers.find((t) => t.id === c.coach_user_id)
                                    ?.name
                            }}
                            ·
                            {{ courts.find((t) => t.id === c.court_id)?.name }}
                            · {{ c.weeks }} minggu</span
                        >
                    </p>
                    <div class="rounded-lg bg-muted/30 p-3">
                        <b class="text-sm"
                            >Peserta ·
                            {{
                                enrollments.filter(
                                    (e) =>
                                        e.class_id === c.id &&
                                        e.status === 'active',
                                ).length
                            }}/{{ c.capacity }}</b
                        >
                        <div
                            v-for="e in enrollments.filter(
                                (e) =>
                                    e.class_id === c.id &&
                                    e.status === 'active',
                            )"
                            :key="e.id"
                            class="mt-2 flex justify-between gap-3 text-sm"
                        >
                            <span>{{ studentName(e.student_id) }}</span
                            ><span class="text-xs text-muted-foreground"
                                >{{ e.usage.left }} sesi tersisa</span
                            >
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <Button
                            v-if="can.manage && c.status === 'active'"
                            size="sm"
                            variant="outline"
                            @click="
                                operation = { mode: 'enroll', classId: c.id }
                            "
                            >Tambah peserta</Button
                        ><Button
                            v-if="can.manage"
                            size="sm"
                            variant="outline"
                            @click="edit('classes', c)"
                            >Ubah nama</Button
                        ><Button
                            v-if="can.manage && c.status === 'active'"
                            size="sm"
                            variant="outline"
                            class="text-destructive"
                            @click="cancelledClass = c.id"
                            >Batalkan kelas</Button
                        >
                    </div>
                </article>
            </div>
            <PaginationBar v-if="classesPage" :paginator="classesPage" />
            <p
                v-if="!classList.length"
                class="rounded-xl border bg-card p-10 text-center text-muted-foreground"
            >
                Belum ada kelas. Buat kelas untuk menghasilkan rencana latihan
                dan memblokir lapangan di Team.
            </p>
        </template>

        <template v-else-if="section === 'students'">
            <form
                class="flex max-w-md flex-wrap items-center gap-2"
                @submit.prevent="studentsPage && searchStudents()"
            >
                <Input
                    v-model="search"
                    placeholder="Cari nama atau nomor HP…"
                    aria-label="Cari murid"
                    class="min-w-0 flex-1"
                />
                <Button v-if="studentsPage" type="submit" variant="outline"
                    >Cari</Button
                >
            </form>
            <div class="overflow-x-auto rounded-xl border bg-card">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b text-xs text-muted-foreground">
                            <th class="p-4">Murid</th>
                            <th class="p-4">Program</th>
                            <th class="p-4">Paket / sisa sesi</th>
                            <th class="p-4">Status</th>
                            <th class="p-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="s in filteredStudents"
                            :key="s.id"
                            class="border-b last:border-0"
                        >
                            <td class="p-4">
                                <b>{{ s.name }}</b>
                                <p class="text-xs text-muted-foreground">
                                    OA-{{ String(s.id).padStart(4, '0') }} ·
                                    {{ s.phone }}
                                </p>
                            </td>
                            <td class="p-4">
                                {{
                                    programs.find((p) => p.id === s.program_id)
                                        ?.name
                                }}
                                <p
                                    v-if="s.team_candidate"
                                    class="text-xs text-primary"
                                >
                                    Kandidat tim
                                </p>
                            </td>
                            <td class="p-4">
                                {{
                                    enrollments.find(
                                        (e) =>
                                            e.student_id === s.id &&
                                            e.status === 'active',
                                    )?.usage.left ?? '—'
                                }}
                                sesi
                            </td>
                            <td class="p-4">
                                {{ s.is_active ? 'Aktif' : 'Nonaktif' }}
                            </td>
                            <td class="p-4">
                                <div class="flex justify-end gap-1">
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        @click="showProfile(s.id)"
                                        >Progres</Button
                                    ><Button
                                        v-if="can.manage"
                                        size="sm"
                                        variant="outline"
                                        @click="edit('students', s)"
                                        >Ubah</Button
                                    ><Button
                                        v-if="can.manage"
                                        size="sm"
                                        variant="outline"
                                        @click="
                                            operation = {
                                                mode: 'enroll',
                                                studentId: s.id,
                                            }
                                        "
                                        >Paket</Button
                                    >
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!filteredStudents.length">
                            <td
                                colspan="5"
                                class="p-10 text-center text-muted-foreground"
                            >
                                Belum ada murid yang sesuai.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <PaginationBar v-if="studentsPage" :paginator="studentsPage" />
        </template>

        <template v-else-if="section === 'assessments'">
            <p class="text-sm text-muted-foreground">
                Penilaian awal minggu 1, evaluasi tengah minggu 4, evaluasi
                akhir minggu 8. Hasil tersimpan sebagai riwayat per kelas dan
                tahap.
            </p>
            <div class="grid gap-3">
                <article
                    v-for="a in assessmentList"
                    :key="a.id"
                    class="flex flex-wrap items-center justify-between gap-4 rounded-xl border bg-card p-4"
                >
                    <div>
                        <b
                            >{{ studentName(a.student_id) }} ·
                            {{ LABELS[a.stage] }}</b
                        >
                        <p class="text-xs text-muted-foreground">
                            {{ className(a.class_id) }} ·
                            {{ dateLabel(a.date) }} · Rata-rata
                            {{ a.promotion.average }}/5
                        </p>
                        <p class="mt-2 max-w-2xl text-sm">{{ a.report }}</p>
                    </div>
                    <div class="flex gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            @click="showProfile(a.student_id)"
                            >Lihat progres</Button
                        ><Button
                            v-if="
                                classes.find((c) => c.id === a.class_id)
                                    ?.can_teach
                            "
                            variant="outline"
                            size="sm"
                            @click="assess(a)"
                            >Ubah evaluasi</Button
                        >
                    </div>
                </article>
                <PaginationBar
                    v-if="assessmentsPage"
                    :paginator="assessmentsPage"
                />
                <p
                    v-if="!assessmentList.length"
                    class="rounded-xl border bg-card p-10 text-center text-muted-foreground"
                >
                    Belum ada evaluasi. Pilih Isi evaluasi untuk mencatat
                    perkembangan murid.
                </p>
            </div>
        </template>

        <template v-else-if="section === 'performance'">
            <div class="overflow-x-auto rounded-xl border bg-card">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b text-xs text-muted-foreground">
                            <th class="p-4">Peringkat</th>
                            <th class="p-4">Pemain</th>
                            <th class="p-4">Rating</th>
                            <th class="p-4">Laga / menang</th>
                            <th class="p-4">Winner / error</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="(p, i) in leaderboard"
                            :key="p.id"
                            class="cursor-pointer border-b last:border-0 hover:bg-muted/60"
                            @click="openProfile($event, p.id)"
                        >
                            <td class="p-4">{{ i + 1 }}</td>
                            <td class="p-4">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    class="h-auto min-h-8 py-1 font-semibold whitespace-normal"
                                    @click="showProfile(p.id)"
                                >
                                    {{ p.name }}
                                </Button>
                                <p class="text-xs text-muted-foreground">
                                    {{
                                        programs.find(
                                            (l) => l.id === p.program_id,
                                        )?.name
                                    }}
                                </p>
                            </td>
                            <td class="p-4 font-bold text-primary">
                                {{ p.rating }}
                            </td>
                            <td class="p-4">
                                {{ ratings[p.id]?.played ?? 0 }} /
                                {{ ratings[p.id]?.won ?? 0 }}
                            </td>
                            <td class="p-4">
                                {{ ratings[p.id]?.winners ?? 0 }} /
                                {{ ratings[p.id]?.errors ?? 0 }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <section class="rounded-xl border bg-card p-4">
                <h2 class="mb-3 font-bold">Laga persahabatan</h2>
                <div
                    v-for="m in friendlyMatches"
                    :key="m.id"
                    class="flex flex-wrap justify-between gap-3 border-b py-3 last:border-0"
                >
                    <div>
                        <b class="text-sm"
                            >{{ playerNames(m.team_a) }} vs
                            {{ playerNames(m.team_b) }}</b
                        >
                        <p class="text-xs text-muted-foreground">
                            {{ dateLabel(m.date) }} · {{ m.score_a }} –
                            {{ m.score_b }}
                        </p>
                    </div>
                    <Button
                        v-if="can.manage"
                        size="sm"
                        variant="outline"
                        @click="operation = { mode: 'match', match: m }"
                        >Ubah skor</Button
                    >
                </div>
                <PaginationBar
                    v-if="friendlyMatchesPage"
                    :paginator="friendlyMatchesPage"
                />
                <p
                    v-if="!friendlyMatches.length"
                    class="py-6 text-sm text-muted-foreground"
                >
                    Belum ada laga persahabatan.
                </p>
            </section>
        </template>

        <template v-else-if="section === 'tournaments' || section === 'play'">
            <section
                v-if="events.some((e) => !e.academy_tournament_id)"
                class="grid gap-3 rounded-xl border bg-card p-5"
            >
                <h2 class="font-bold">Agenda bersama Team</h2>
                <p class="text-sm text-muted-foreground">
                    Event yang sama tampil di Team dan Academy. Kompetisi yang
                    sudah diatur di Academy tersedia pada daftar turnamen di
                    bawah.
                </p>
                <article
                    v-for="event in events.filter(
                        (e) => !e.academy_tournament_id,
                    )"
                    :key="event.id"
                    class="flex flex-wrap items-center justify-between gap-3 border-t py-3"
                >
                    <div>
                        <h3 class="font-semibold">{{ event.name }}</h3>
                        <p class="text-xs text-muted-foreground">
                            {{ event.type_label }} ·
                            {{ dateLabel(event.start_date)
                            }}<template
                                v-if="event.end_date !== event.start_date"
                            >
                                – {{ dateLabel(event.end_date) }}</template
                            >
                            · {{ event.status_label }}
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <Button
                            size="sm"
                            variant="outline"
                            @click="calendarEvent = event"
                            >Detail</Button
                        ><Button
                            v-if="event.can_manage"
                            size="sm"
                            variant="outline"
                            @click="editEvent(event)"
                            >Ubah event</Button
                        ><Button
                            v-if="
                                can.manage &&
                                event.can_manage &&
                                ['tournament', 'competition'].includes(
                                    event.type,
                                ) &&
                                ['planned', 'registration_open'].includes(
                                    event.status,
                                )
                            "
                            size="sm"
                            variant="outline"
                            @click="setupCompetition(event)"
                            >Atur kompetisi</Button
                        >
                    </div>
                </article>
            </section>
            <section
                v-if="section === 'play' && ownStudent"
                class="grid gap-4 rounded-xl border bg-card p-5"
            >
                <h2 class="font-bold">Teman main yang seimbang</h2>
                <label class="flex gap-2 text-sm"
                    ><input
                        :checked="ownStudent.partner_opt_in"
                        type="checkbox"
                        :disabled="command.processing"
                        @change="
                            showPreferences(
                                'partner_opt_in',
                                ($event.target as HTMLInputElement).checked,
                            )
                        "
                    />Tampilkan saya di Cari Teman Main</label
                >
                <p class="text-xs text-muted-foreground">
                    Hanya pemain yang memilih tampil. Diurutkan oleh server
                    berdasarkan rating terdekat.
                </p>
                <div class="grid gap-2 sm:grid-cols-2">
                    <div
                        v-for="p in partners"
                        :key="p.id"
                        class="flex justify-between rounded-lg border p-3 text-sm"
                    >
                        <span>{{ p.name }} · {{ LABELS[p.side] }}</span
                        ><b>{{ p.rating }}</b>
                    </div>
                </div>
                <Button
                    variant="outline"
                    @click="operation = { mode: 'request', type: 'partner' }"
                    >Minta admin carikan pasangan</Button
                >
            </section>
            <div class="grid gap-4">
                <article
                    v-for="t in tournaments"
                    :key="t.id"
                    :id="`tournament-${t.id}`"
                    class="grid gap-4 rounded-xl border bg-card p-5"
                >
                    <div
                        class="flex flex-wrap items-start justify-between gap-3"
                    >
                        <div>
                            <p class="text-xs font-bold text-primary uppercase">
                                {{ LABELS[t.format] }} · {{ LABELS[t.status] }}
                            </p>
                            <h2 class="mt-1 text-lg font-bold">{{ t.name }}</h2>
                            <p class="text-sm text-muted-foreground">
                                {{ dateLabel(t.date) }} {{ t.start_time }} ·
                                {{ t.registrations.length }} peserta ·
                                {{ t.courts }} lapangan · {{ t.points }} poin
                            </p>
                        </div>
                        <Trophy class="size-6 text-primary/60" />
                    </div>
                    <p v-if="t.description" class="text-sm">
                        {{ t.description }}
                    </p>
                    <p v-if="t.fee !== null" class="text-sm">
                        Biaya daftar {{ formatRupiah(t.fee) }}
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <Button
                            v-if="ownStudent && t.status === 'registration'"
                            variant="outline"
                            size="sm"
                            :disabled="command.processing"
                            @click="
                                run('join-tournament', {
                                    id: t.id,
                                    join: !t.registrations.includes(
                                        ownStudent.id,
                                    ),
                                })
                            "
                            >{{
                                t.registrations.includes(ownStudent.id)
                                    ? 'Batalkan pendaftaran'
                                    : 'Daftar turnamen'
                            }}</Button
                        ><Button
                            v-if="can.manage && t.status === 'registration'"
                            variant="outline"
                            size="sm"
                            @click="edit('tournaments', t)"
                            >Ubah</Button
                        ><Button
                            v-if="can.manage && t.status === 'registration'"
                            class="bg-brand-gradient"
                            size="sm"
                            :disabled="command.processing"
                            @click="run('start-tournament', { id: t.id })"
                            >Mulai & buat jadwal</Button
                        ><Button
                            v-if="
                                can.manage &&
                                t.status === 'running' &&
                                t.format === 'mexicano'
                            "
                            variant="outline"
                            size="sm"
                            :disabled="command.processing"
                            @click="run('next-round', { id: t.id })"
                            >Buat ronde berikutnya</Button
                        ><Button
                            v-if="can.manage && t.status === 'running'"
                            variant="outline"
                            size="sm"
                            :disabled="command.processing"
                            @click="run('finish-tournament', { id: t.id })"
                            >Selesaikan turnamen</Button
                        >
                    </div>
                    <details class="rounded-lg border p-3">
                        <summary class="disclosure-button text-sm font-bold">
                            Peserta terdaftar
                        </summary>
                        <div class="mt-3 grid gap-2">
                            <div
                                v-for="id in t.registrations"
                                :key="id"
                                class="flex items-center justify-between text-sm"
                            >
                                <span>{{ studentName(id) }}</span
                                ><Button
                                    v-if="
                                        can.manage &&
                                        t.status === 'registration'
                                    "
                                    size="sm"
                                    variant="outline"
                                    :disabled="command.processing"
                                    @click="
                                        run('join-tournament', {
                                            id: t.id,
                                            student_id: id,
                                            join: false,
                                        })
                                    "
                                    >Keluarkan</Button
                                >
                            </div>
                            <select
                                v-if="can.manage && t.status === 'registration'"
                                aria-label="Tambah peserta turnamen"
                                class="h-9 rounded-md border bg-background px-3 text-sm"
                                value=""
                                @change="
                                    run('join-tournament', {
                                        id: t.id,
                                        student_id: Number(
                                            ($event.target as HTMLSelectElement)
                                                .value,
                                        ),
                                        join: true,
                                    })
                                "
                            >
                                <option value="" disabled>
                                    Tambah peserta
                                </option>
                                <option
                                    v-for="s in students.filter(
                                        (s) =>
                                            s.is_active &&
                                            !t.registrations.includes(s.id),
                                    )"
                                    :key="s.id"
                                    :value="s.id"
                                >
                                    {{ s.name }}
                                </option>
                            </select>
                        </div>
                    </details>
                    <details
                        v-if="t.status !== 'registration'"
                        open
                        class="rounded-lg border p-3"
                    >
                        <summary class="disclosure-button text-sm font-bold">
                            Jadwal & skor
                        </summary>
                        <div class="mt-3 grid gap-2">
                            <div
                                v-for="m in matches.filter(
                                    (m) => m.tournament_id === t.id,
                                )"
                                :key="m.id"
                                class="flex flex-wrap items-center justify-between gap-3 border-b py-3 last:border-0"
                            >
                                <div>
                                    <p class="text-xs text-muted-foreground">
                                        Ronde {{ m.round }} · Lapangan
                                        {{ m.court }}
                                    </p>
                                    <p class="text-sm">
                                        {{ playerNames(m.team_a) }}
                                        <b
                                            >{{ m.score_a ?? '—' }} :
                                            {{ m.score_b ?? '—' }}</b
                                        >
                                        {{ playerNames(m.team_b) }}
                                    </p>
                                </div>
                                <Button
                                    v-if="can.manage"
                                    size="sm"
                                    variant="outline"
                                    @click="
                                        operation = { mode: 'match', match: m }
                                    "
                                    >Isi skor</Button
                                >
                            </div>
                        </div>
                    </details>
                    <details
                        v-if="t.standings.length"
                        class="rounded-lg border p-3"
                    >
                        <summary class="disclosure-button text-sm font-bold">
                            Klasemen
                        </summary>
                        <div class="overflow-x-auto">
                            <table class="mt-3 w-full text-left text-sm">
                                <thead>
                                    <tr
                                        class="border-b text-xs text-muted-foreground"
                                    >
                                        <th class="p-2">Peringkat / pemain</th>
                                        <th class="p-2">Main</th>
                                        <th class="p-2">Menang</th>
                                        <th class="p-2">Poin</th>
                                        <th class="p-2">Selisih</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="(row, i) in t.standings"
                                        :key="row.id"
                                        class="border-b last:border-0"
                                    >
                                        <td class="p-2">
                                            {{ i + 1 }}.
                                            {{ playerNames(row.players) }}
                                        </td>
                                        <td class="p-2">{{ row.played }}</td>
                                        <td class="p-2">{{ row.won }}</td>
                                        <td class="p-2 font-bold">
                                            {{ row.points }}
                                        </td>
                                        <td class="p-2">
                                            {{
                                                row.points_for -
                                                row.points_against
                                            }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </details>
                </article>
                <p
                    v-if="!tournaments.length"
                    class="rounded-xl border bg-card p-10 text-center text-muted-foreground"
                >
                    Belum ada turnamen Academy.
                </p>
            </div>
        </template>

        <template v-else-if="section === 'packages'">
            <section
                v-if="staff || ownStudent"
                class="grid gap-4 rounded-xl border bg-card p-4"
            >
                <div class="flex items-center justify-between gap-3">
                    <h2 class="font-bold">Paket murid</h2>
                    <Button
                        v-if="can.manage"
                        variant="outline"
                        @click="operation = { mode: 'enroll' }"
                        >Daftarkan paket</Button
                    >
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b text-xs text-muted-foreground">
                                <th class="p-3">Murid / paket</th>
                                <th class="p-3">Kelas</th>
                                <th class="p-3">Sisa sesi / pengganti</th>
                                <th class="p-3">Pembayaran</th>
                                <th class="p-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="e in enrollmentList"
                                :key="e.id"
                                class="border-b last:border-0"
                            >
                                <td class="p-3">
                                    <b>{{ studentName(e.student_id) }}</b>
                                    <p class="text-xs text-muted-foreground">
                                        {{
                                            packages.find(
                                                (p) => p.id === e.package_id,
                                            )?.name
                                        }}
                                        · {{ LABELS[e.status] }}
                                    </p>
                                </td>
                                <td class="p-3">{{ className(e.class_id) }}</td>
                                <td class="p-3">
                                    {{ e.usage.left }} /
                                    {{ e.usage.makeup_left }}
                                </td>
                                <td class="p-3">
                                    <span
                                        :class="
                                            e.is_paid
                                                ? 'text-success-strong'
                                                : 'text-muted-foreground'
                                        "
                                        >{{
                                            e.is_paid
                                                ? 'Lunas'
                                                : 'Belum dibayar'
                                        }}</span
                                    >
                                    <p
                                        v-if="e.price_snapshot !== undefined"
                                        class="text-xs text-muted-foreground"
                                    >
                                        {{
                                            e.price_snapshot === null
                                                ? 'Nominal belum ditetapkan'
                                                : formatRupiah(e.price_snapshot)
                                        }}
                                    </p>
                                </td>
                                <td class="p-3">
                                    <div class="flex justify-end gap-1">
                                        <Button
                                            v-if="can.manage"
                                            size="sm"
                                            variant="outline"
                                            @click="
                                                operation = {
                                                    mode: 'enrollment',
                                                    enrollment: e,
                                                }
                                            "
                                            >Kelola</Button
                                        ><Button
                                            v-if="can.finance && !e.is_paid"
                                            size="sm"
                                            variant="outline"
                                            @click="
                                                operation = {
                                                    mode: 'payment',
                                                    enrollment: e,
                                                }
                                            "
                                            >Catat bayar</Button
                                        >
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!enrollmentList.length">
                                <td
                                    colspan="5"
                                    class="p-6 text-center text-muted-foreground"
                                >
                                    Belum ada paket terdaftar.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <PaginationBar
                    v-if="enrollmentsPage"
                    :paginator="enrollmentsPage"
                />
            </section>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <article
                    v-for="p in packages"
                    :key="p.id"
                    class="grid content-start gap-4 rounded-xl border bg-card p-5"
                >
                    <span
                        class="w-fit rounded-full bg-primary/10 px-3 py-1 text-xs font-bold text-primary"
                        >{{ p.kind }}</span
                    >
                    <h2 class="text-lg font-bold">{{ p.name }}</h2>
                    <b class="text-brand-gradient text-2xl">{{
                        p.price === null ? 'Tanya admin' : formatRupiah(p.price)
                    }}</b>
                    <p class="text-sm text-muted-foreground">
                        {{ p.description }}
                    </p>
                    <p class="text-sm">
                        {{ p.sessions }} sesi · {{ p.makeup_quota }} jatah
                        pengganti
                    </p>
                    <Button
                        v-if="can.manage"
                        variant="outline"
                        size="sm"
                        @click="edit('packages', p)"
                        >Ubah paket</Button
                    ><Button
                        v-else-if="ownStudent"
                        class="bg-brand-gradient"
                        size="sm"
                        @click="
                            operation = {
                                mode: 'request',
                                type: 'package',
                                packageId: p.id,
                            }
                        "
                        >Ajukan paket</Button
                    ><Button
                        v-else-if="!staff"
                        variant="outline"
                        size="sm"
                        @click="
                            operation = {
                                mode: 'request',
                                type: 'prospect',
                                packageId: p.id,
                            }
                        "
                        >Mulai penilaian awal</Button
                    >
                </article>
            </div>
        </template>

        <template v-else-if="section === 'programs'">
            <div class="grid gap-4 lg:grid-cols-2">
                <article
                    v-for="p in programs"
                    :key="p.id"
                    class="grid content-start gap-4 rounded-xl border bg-card p-5"
                >
                    <div class="flex justify-between">
                        <div>
                            <p class="text-xs font-bold text-primary uppercase">
                                {{
                                    p.is_active
                                        ? 'Program aktif'
                                        : 'Segera hadir'
                                }}
                            </p>
                            <h2 class="mt-1 text-xl font-bold">{{ p.name }}</h2>
                        </div>
                        <BookOpen class="size-5 text-primary/60" />
                    </div>
                    <p class="text-sm font-medium">{{ p.audience }}</p>
                    <p class="text-sm text-muted-foreground">{{ p.focus }}</p>
                    <details v-if="staff">
                        <summary
                            class="disclosure-button text-sm font-semibold"
                        >
                            Kurikulum {{ p.curriculum.length }} minggu
                        </summary>
                        <div class="mt-3 grid gap-3">
                            <div
                                v-for="(week, i) in p.curriculum"
                                :key="i"
                                class="rounded-lg bg-muted/30 p-3"
                            >
                                <b class="text-sm"
                                    >M{{ i + 1 }} · {{ week.theme }}</b
                                >
                                <p class="mt-1 text-xs text-muted-foreground">
                                    {{ week.tech }}<br />Drill: {{ week.drill
                                    }}<br />Game: {{ week.game }}
                                </p>
                            </div>
                        </div>
                    </details>
                    <p v-if="staff" class="text-xs text-muted-foreground">
                        Rekomendasi naik: rata-rata ≥ {{ p.promotion.minAvg }},
                        tiap aspek ≥ {{ p.promotion.minEach }}.
                    </p>
                    <Button
                        v-if="can.manage"
                        variant="outline"
                        size="sm"
                        @click="edit('programs', p)"
                        >Ubah kurikulum & syarat</Button
                    >
                </article>
            </div>
        </template>

        <template v-else-if="section === 'settings'">
            <section class="grid gap-4 rounded-xl border bg-card p-5">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="font-bold">Aturan Academy</h2>
                    <Button
                        v-if="can.manage && settings"
                        variant="outline"
                        @click="edit('settings', settings)"
                        >Ubah pengaturan</Button
                    >
                </div>
                <p class="text-sm text-muted-foreground">
                    {{ settings?.address }} · {{ settings?.instagram }}
                </p>
                <p class="text-sm">
                    Batas izin {{ settings?.leave_cutoff_hours }} jam sebelum
                    sesi.
                </p>
                <ul
                    class="grid list-inside list-disc gap-2 text-sm text-muted-foreground"
                >
                    <li v-for="policy in settings?.policies" :key="policy">
                        {{ policy }}
                    </li>
                </ul>
                <div v-if="ownStudent" class="grid gap-3 border-t pt-4">
                    <label class="flex gap-2 text-sm"
                        ><input
                            :checked="ownStudent.video_consent"
                            type="checkbox"
                            :disabled="command.processing"
                            @change="
                                showPreferences(
                                    'video_consent',
                                    ($event.target as HTMLInputElement).checked,
                                )
                            "
                        />Saya mengizinkan perekaman video latihan</label
                    ><label class="flex gap-2 text-sm"
                        ><input
                            :checked="ownStudent.partner_opt_in"
                            type="checkbox"
                            :disabled="command.processing"
                            @change="
                                showPreferences(
                                    'partner_opt_in',
                                    ($event.target as HTMLInputElement).checked,
                                )
                            "
                        />Tampilkan saya di Cari Teman Main</label
                    >
                </div>
            </section>
            <section
                v-if="staff"
                class="grid gap-3 rounded-xl border bg-card p-5"
            >
                <h2 class="font-bold">Tim Academy</h2>
                <p class="text-sm text-muted-foreground">
                    Akun dikelola bersama dari Team. Izin mengajar dan kelola
                    Academy diatur melalui Peran & Izin.
                </p>
                <div
                    v-for="t in teachers"
                    :key="t.id"
                    class="flex items-center gap-3 border-t py-3 text-sm"
                >
                    <GraduationCap class="size-4 text-primary" />{{ t.name }}
                </div>
            </section>
        </template>

        <template v-else-if="section === 'progress' && ownStudent"
            ><AcademyStudentProfile :student="ownStudent" :workspace="$props"
        /></template>
    </div>
    <AcademyCatalogDialog
        v-model:open="catalogOpen"
        :workspace="$props"
        :resource="resource"
        :record="record"
        :event="setupEvent"
    />
    <AcademyLessonDialog
        v-model:selected="lesson"
        :workspace="$props"
        @request-leave="requestLeave"
    />
    <AcademyAssessmentDialog
        v-model:open="evaluationOpen"
        :workspace="$props"
        :assessment="evaluation"
    />
    <AcademyOperationDialog v-model:selected="operation" :workspace="$props" />
    <SharedEventDialog
        v-model:open="eventFormOpen"
        :event="editingEvent"
        :courts="courts"
        :today="today"
    />
    <Dialog
        :open="!!calendarEvent"
        @update:open="
            (value) => {
                if (!value) calendarEvent = null;
            }
        "
        ><DialogContent
            ><DialogHeader
                ><DialogTitle>{{
                    calendarEvent?.name
                }}</DialogTitle></DialogHeader
            >
            <div v-if="calendarEvent" class="grid gap-4">
                <p class="text-sm text-muted-foreground">
                    {{ calendarEvent.type_label }} ·
                    {{ calendarEvent.status_label }}
                </p>
                <p class="text-sm">
                    {{ dateLabel(calendarEvent.start_date)
                    }}<template
                        v-if="
                            calendarEvent.end_date !== calendarEvent.start_date
                        "
                    >
                        – {{ dateLabel(calendarEvent.end_date) }}</template
                    ><span v-if="calendarEvent.start_time">
                        · {{ calendarEvent.start_time }} WIB</span
                    >
                </p>
                <p
                    v-if="calendarEvent.description"
                    class="text-sm leading-relaxed"
                >
                    {{ calendarEvent.description }}
                </p>
                <p class="text-sm">
                    Biaya daftar:
                    {{
                        calendarEvent.registration_fee === null
                            ? 'Belum ditetapkan'
                            : formatRupiah(calendarEvent.registration_fee)
                    }}
                </p>
                <p class="text-sm">
                    {{ calendarEvent.registered_count }} pendaftar
                </p>
                <div class="flex flex-wrap gap-2">
                    <Button
                        v-if="calendarEvent.can_manage"
                        variant="outline"
                        @click="editEvent(calendarEvent)"
                        >Ubah event</Button
                    ><Button
                        v-if="calendarEvent.academy_tournament_id"
                        class="bg-brand-gradient"
                        @click="
                            showCompetition(calendarEvent.academy_tournament_id)
                        "
                        >Lihat kompetisi</Button
                    ><Button
                        v-else-if="
                            can.manage &&
                            calendarEvent.can_manage &&
                            ['tournament', 'competition'].includes(
                                calendarEvent.type,
                            ) &&
                            ['planned', 'registration_open'].includes(
                                calendarEvent.status,
                            )
                        "
                        variant="outline"
                        @click="setupCompetition(calendarEvent)"
                        >Atur kompetisi</Button
                    >
                </div>
            </div></DialogContent
        ></Dialog
    >
    <Dialog
        :open="!!profile"
        @update:open="
            (value) => {
                if (!value) profile = null;
            }
        "
        ><DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-3xl"
            ><DialogHeader
                ><DialogTitle>Progres murid</DialogTitle></DialogHeader
            ><AcademyStudentProfile
                v-if="profile"
                :student="profile"
                :workspace="$props"
                @promote="
                    (id) => run('promote', { assessment_id: id })
                " /></DialogContent
    ></Dialog>
    <ConfirmDialog
        :open="cancelledClass !== null"
        title="Batalkan kelas Academy?"
        description="Sesi yang belum selesai akan dibatalkan dan blokir lapangannya dibuka di Team. Riwayat sesi selesai dan pembayaran tetap tersimpan."
        destructive
        :processing="command.processing"
        @update:open="
            (value) => {
                if (!value) cancelledClass = null;
            }
        "
        @confirm="run('cancel-class', { id: cancelledClass })"
    />
</template>
