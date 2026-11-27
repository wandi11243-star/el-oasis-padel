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
