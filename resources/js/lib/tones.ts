/** Soft background with readable text, shared by badges and KPI icons. */
export const SOFT_TONE = {
    primary: 'bg-primary/10 text-primary',
    success: 'bg-success-soft text-success-strong',
    warning: 'bg-warning-soft text-warning-strong',
    danger: 'bg-danger-soft text-destructive',
    info: 'bg-info-soft text-info',
    muted: 'bg-neutral-soft text-neutral-strong',
} as const;

export type Tone = keyof typeof SOFT_TONE;
