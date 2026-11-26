// Geometry and colours of the floor plan, in one place. It follows
// docs/assets/denah-3-lapangan.png: parking on top, courts 1 and 2 lying down
// on the left, a lounge aisle, court 3 upright on the right with toilets below,
// and gardens around the edges. Hex colours are fine here: it is a drawing.

export const PLAN = { width: 1600, height: 900 } as const;

export type CourtSlot = {
    x: number;
    y: number;
    width: number;
    height: number;
    /** Long side of the court; the net crosses it. */
    axis: 'horizontal' | 'vertical';
};

/** Active courts fill these in order (courts "ordered()" on the server). */
export const COURT_SLOTS: CourtSlot[] = [
    { x: 100, y: 160, width: 620, height: 300, axis: 'horizontal' },
    { x: 100, y: 550, width: 620, height: 300, axis: 'horizontal' },
    { x: 1090, y: 160, width: 400, height: 560, axis: 'vertical' },
];

/**
 * Tall screens may use the full width; otherwise the plan shrinks so it fits the
 * window height. Never below 58rem, where the court plates still fit.
 */
export const PLAN_MAX_WIDTH = `max(58rem, calc((100vh - 17rem) * ${PLAN.width} / ${PLAN.height}))`;

/** Padel court: 20 m long, service lines 6.95 m from the net. */
export const SERVICE_LINE = 6.95 / 10;

export const COLORS = {
    ground: '#efe7d6',
    paving: '#e3d8c1',
    parking: '#b9bec4',
    parkingLine: '#ffffff',
    car: ['#f8fafc', '#334155', '#cbd5e1', '#0f766e', '#e2e8f0'],
    wood: '#b08968',
    woodDark: '#8a6a4f',
    chair: '#3f4a3c',
    leaf: '#2f7d4f',
    leafLight: '#58a86b',
    garden: '#9cc79a',
    planter: '#d6c3a1',
    building: '#f6f1e7',
    wall: '#a8967a',
    label: '#6b5b43',
    turf: '#3f9d5a',
    turfDark: '#2f8049',
    line: '#ffffff',
    net: '#1f2937',
    glass: '#cdeef3',
} as const;

/** Percent position of a slot, for the HTML button laid over the drawing. */
export function slotStyle(slot: CourtSlot): Record<string, string> {
    return {
        left: `${(slot.x / PLAN.width) * 100}%`,
        top: `${(slot.y / PLAN.height) * 100}%`,
        width: `${(slot.width / PLAN.width) * 100}%`,
        height: `${(slot.height / PLAN.height) * 100}%`,
    };
}

/** Grey diagonal stripes for blocked time. */
export const HATCH =
    'repeating-linear-gradient(45deg, rgba(71,85,105,0.45) 0 6px, rgba(148,163,184,0.35) 6px 12px)';
