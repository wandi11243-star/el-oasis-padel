export type ShiftRow = {
    id: number;
    name: string;
    start_time: string;
    end_time: string;
    color: string;
    is_active: boolean;
    overnight: boolean;
    duration_minutes: number;
    in_use: boolean;
};

export type ScheduleData = {
    week: string;
    prev: string;
    next: string;
    days: string[];
    employees: {
        id: number;
        name: string;
        position: string;
        is_active: boolean;
    }[];
    /** "employeeId|Y-m-d" → id shift | "off" */
    cells: Record<string, string>;
};

export type PunchBrief = {
    id: number;
    direction: 'in' | 'out';
    time: string;
    status: 'valid' | 'pending' | 'rejected';
    reason: string | null;
    late_minutes: number;
    early_leave_minutes: number;
    source: 'self' | 'manual';
};

export type TodayData = {
    date: string;
    counts: Record<
        'present' | 'late' | 'missing' | 'done' | 'off' | 'pending',
        number
    >;
    rows: {
        employee_id: number;
        name: string;
        position: string;
        state:
            | 'done'
            | 'present'
            | 'late'
            | 'off'
            | 'unscheduled'
            | 'missing'
            | 'upcoming';
        shift: string | null;
        in: PunchBrief | null;
        out: PunchBrief | null;
    }[];
};

export type ApprovalRow = PunchBrief & {
    employee_id: number;
    name: string;
    work_date: string;
    punched_at: string;
    note: string | null;
    shift: string | null;
    distance_m: number | null;
    accuracy_m: number | null;
    face_distance: number | null;
    face_matched: boolean;
    flags: string[];
    has_photo: boolean;
    has_face_photo: boolean;
    map: string | null;
};

export type RecapData = {
    month: string;
    rows: {
        employee_id: number;
        name: string;
        position: string;
        is_active: boolean;
        days: number;
        late_count: number;
        late_minutes: number;
        early_count: number;
        early_minutes: number;
        forgot_out: number;
        pending: number;
    }[];
};
