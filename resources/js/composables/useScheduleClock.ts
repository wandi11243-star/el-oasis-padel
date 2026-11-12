import {
    computed,
    inject,
    onMounted,
    onUnmounted,
    provide,
    ref,
    watch,
} from 'vue';
import type { ComputedRef, InjectionKey, Ref } from 'vue';
import { phaseAt } from '@/lib/schedule-live';
import type { ScheduleLive, SchedulePhase } from '@/lib/schedule-live';

type Clock = {
    now: Ref<number>;
    live: ComputedRef<ScheduleLive>;
    phase: (id: number) => SchedulePhase | undefined;
};
const key: InjectionKey<Clock> = Symbol('schedule-clock');

export function provideScheduleClock(source: () => ScheduleLive): Clock {
    const live = computed(source);
    const now = ref(live.value.server_now);
    let origin = typeof performance === 'undefined' ? 0 : performance.now();
    let server = live.value.server_now;
    let timer: ReturnType<typeof setInterval> | undefined;
    const tick = () => {
        now.value = server + (performance.now() - origin);
    };
    watch(
        () => live.value.server_now,
        (value) => {
            server = value;
            origin = performance.now();
            tick();
        },
    );
    onMounted(() => {
        tick();
        timer = setInterval(tick, 1000);
        document.addEventListener('visibilitychange', tick);
    });
    onUnmounted(() => {
        if (timer) clearInterval(timer);
        document.removeEventListener('visibilitychange', tick);
    });
    const clock = {
        now,
        live,
        phase: (id: number) => phaseAt(live.value.bookings[id], now.value),
    };
    provide(key, clock);
    return clock;
}

export function useScheduleClock(): Clock | undefined {
    return inject(key, undefined);
}
