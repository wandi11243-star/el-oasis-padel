import { useForm } from '@inertiajs/vue3';
import { attendance } from '@/routes/reservations';

export function useReservationAttendance() {
    const form = useForm({ attendance: null as App.Enums.Attendance | null });

    function setAttendance(
        id: number,
        value: App.Enums.Attendance | null,
        onSuccess?: () => void,
    ): void {
        if (form.processing) return;
        form.clearErrors();
        form.attendance = value;
        form.post(attendance(id).url, {
            preserveScroll: true,
            onSuccess: () => onSuccess?.(),
        });
    }

    return { form, setAttendance };
}
