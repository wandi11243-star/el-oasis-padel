import type { AcademyCalendarData, SharedEvent } from './calendar';
export type Program = {
    id: number;
    slug: string;
    name: string;
    audience: string;
    focus: string;
    is_active: boolean;
    curriculum: { theme: string; tech: string; drill: string; game: string }[];
    promotion: { minAvg: number; minEach: number; nextId: string | null };
};
export type Package = {
    id: number;
    name: string;
    program_id: number | null;
    kind: string;
    sessions: number;
    makeup_quota: number;
    price: number | null;
    description: string | null;
    is_active: boolean;
};
export type Student = {
    id: number;
    user_id: number | null;
    name: string;
    phone: string;
    program_id: number;
    side: string;
    joined_on: string;
    is_active: boolean;
    video_consent: boolean;
    partner_opt_in: boolean;
    team_candidate: boolean;
    notes: string | null;
};
export type AcademyClass = {
    id: number;
    name: string;
    cycle: string;
    program_id: number;
    coach_user_id: number;
    court_id: number;
    start_date: string;
    days: number[];
    start_time: string;
    duration_minutes: number;
    weeks: number;
    capacity: number;
    status: string;
    can_teach: boolean;
    current_week: number;
};
export type Lesson = {
    id: number;
    class_id: number;
    number: number;
    week: number;
    date: string;
    start_time: string;
    theme: string;
    mode: string;
    blocks: { minutes: number; label: string; text: string }[];
    status: string;
    summary: string | null;
};
export type Enrollment = {
    id: number;
    student_id: number;
    package_id: number;
    class_id: number | null;
    status: string;
    start_date: string;
    targets: string[];
    session_quota: number;
    makeup_quota: number;
    price_snapshot?: number | null;
    paid_amount?: number;
    paid_on: string | null;
    is_paid: boolean;
    usage: {
        used: number;
        total: number;
        left: number;
        makeup_left: number;
        makeup_used: number;
        present: number;
        leave: number;
        absent: number;
    };
};
export type Attendance = {
    id: number;
    session_id: number;
    enrollment_id: number;
    status: string | null;
    is_makeup: boolean;
    notes: string | null;
};
export type Assessment = {
    id: number;
    student_id: number;
    class_id: number;
    stage: string;
    date: string;
    scores: Record<string, number>;
    tests: Record<string, number>;
    report: string;
    notes: string | null;
    video_url: string | null;
    promotion: {
        average: number;
        ready: boolean;
        gaps: string[];
        next: string | null;
    };
};
export type Standing = {
    id: string;
    players: number[];
    played: number;
    won: number;
    lost: number;
    drawn: number;
    points_for: number;
    points_against: number;
    points: number;
};
export type Tournament = {
    club_event_id: number | null;
    id: number;
    name: string;
    format: string;
    date: string;
    start_time: string;
    courts: number;
    points: number;
    rounds: number;
    program_id: number | null;
    fee: number | null;
    status: string;
    registrations: number[];
    teams: { id: string; players: number[] }[];
    description: string | null;
    standings: Standing[];
};
export type Match = {
    id: number;
    tournament_id: number | null;
    date: string;
    round: number;
    court: number;
    team_a: number[];
    team_b: number[];
    score_a: number | null;
    score_b: number | null;
    stats: Record<string, { w: number; ue: number }>;
};
export type AcademyRequest = {
    whatsapp_contact: { url: string | null; hint: string | null } | null;
    id: number;
    student_id: number | null;
    session_id: number | null;
    package_id: number | null;
    type: string;
    status: string;
    name: string | null;
    phone: string | null;
    reason: string | null;
    response: string | null;
    experience: string | null;
    created_at: string;
};
export type AcademySettings = {
    id: number;
    tagline: string;
    address: string | null;
    instagram: string | null;
    whatsapp: string | null;
    leave_cutoff_hours: number;
    policies: string[];
    rubric: Record<string, { a1: string; a3: string; a5: string }>;
};
export type Rating = {
    rating: number;
    start: number;
    played: number;
    won: number;
    lost: number;
    drawn: number;
    points_for: number;
    points_against: number;
    winners: number;
    errors: number;
    history: { date: string; rating: number }[];
    log: {
        match_id: number;
        date: string;
        delta: number;
        partner: number[];
        opponents: number[];
        for: number;
        against: number;
    }[];
};
export type Player = {
    id: number;
    name: string;
    program_id: number;
    side: string;
    partner_opt_in: boolean;
    rating: number;
};
export type Workspace = {
    calendar: AcademyCalendarData | null;
    requestsPage: import('@/types').Paginated<AcademyRequest> | null;
    requestSummary: Record<string, number>;
    requestFilters: { request_q: string; request_status: string };
    events: SharedEvent[];
    canManageEvents: boolean;
    staff: boolean;
    ownStudentId: number | null;
    studentHome: StudentHomeData | null;
    can: {
        manage: boolean;
        view: boolean;
        teach: boolean;
        finance: boolean;
        linkAccounts: boolean;
    };
    today: string;
    serverNow: string;
    settings: AcademySettings | null;
    programs: Program[];
    packages: Package[];
    students: Student[];
    classes: AcademyClass[];
    sessions: Lesson[];
    enrollments: Enrollment[];
    attendances: Attendance[];
    assessments: Assessment[];
    tournaments: Tournament[];
    matches: Match[];
    ratings: Record<number, Rating>;
    players: Player[];
    partners: Player[];
    requests: AcademyRequest[];
    teachers: { id: number; name: string }[];
    courts: { id: number; name: string }[];
    aspects: Record<string, string>;
    tests: Record<string, string>;
    /** Daftar panjang staf per halaman (BR-138); null bila bagian lain atau bukan staf. */
    classesPage: import('@/types').Paginated<AcademyClass> | null;
    studentsPage: import('@/types').Paginated<Student> | null;
    studentFilters: { q: string };
    profileStudentId: number | null;
    enrollmentsPage: import('@/types').Paginated<Enrollment> | null;
    assessmentsPage: import('@/types').Paginated<Assessment> | null;
    friendlyMatchesPage: import('@/types').Paginated<Match> | null;
};
export type CatalogResource =
    | 'students'
    | 'classes'
    | 'packages'
    | 'programs'
    | 'tournaments'
    | 'settings';
export type CatalogRecord =
    | Student
    | AcademyClass
    | Package
    | Program
    | Tournament
    | AcademySettings;
export const DAYS = [
    'Minggu',
    'Senin',
    'Selasa',
    'Rabu',
    'Kamis',
    'Jumat',
    'Sabtu',
];
export const LABELS: Record<string, string> = {
    draft: 'Direncanakan',
    initial: 'Penilaian awal',
    middle: 'Evaluasi tengah',
    final: 'Evaluasi akhir',
    scheduled: 'Terjadwal',
    completed: 'Selesai',
    cancelled: 'Dibatalkan',
    active: 'Aktif',
    waiting: 'Menunggu kelas',
    present: 'Hadir',
    leave: 'Izin',
    absent: 'Tidak hadir',
    registration: 'Pendaftaran',
    running: 'Berlangsung',
    pending: 'Menunggu',
    approved: 'Disetujui',
    rejected: 'Ditolak',
    prospect: 'Calon murid',
    package: 'Ambil paket',
    partner: 'Cari pasangan',
    americano: 'Americano',
    mexicano: 'Mexicano',
    teams: 'Tim tetap',
    left: 'Kiri',
    right: 'Kanan',
    both: 'Keduanya',
};

/** Ringkasan Beranda murid dari server (StudentHome, BR-133). */
export type StudentHomeData = {
    next_session: {
        id: number;
        date: string;
        start_time: string;
        end_time: string;
        theme: string;
        class_name: string;
        number: number;
        coach: string | null;
        court: string | null;
        is_today: boolean;
        is_ongoing: boolean;
    } | null;
    packages: {
        id: number;
        name: string;
        left: number;
        total: number;
        makeup_left: number;
        is_paid: boolean;
    }[];
    last_assessment: {
        id: number;
        stage: string;
        date: string;
        average: number;
        ready: boolean;
    } | null;
};
