// Icon per kind of goods. Category stays free text; this only decorates it.
import {
    Armchair,
    CircleDot,
    CupSoda,
    Package,
    Plug,
    SprayCan,
    Volleyball,
} from '@lucide/vue';
import type { Component } from 'vue';

// First match wins: "bola lampu" is electrical, not a ball.
const RULES: [RegExp, Component][] = [
    [/lampu|listrik|elektronik|kabel|baterai|charger|speaker/, Plug],
    [/raket|racket|racquet/, Volleyball],
    [/bola|ball/, CircleDot],
    [/bersih|sabun|\bpel\b|sapu|pewangi|disinfektan/, SprayCan],
    [/furnitur|furniture|kursi|meja|bangku|loker|rak\b/, Armchair],
    [/minum|\bair\b|botol|galon|gelas/, CupSoda],
];

/** The item name is more specific than its category, so it is checked first. */
export function categoryIcon(category: string, name = ''): Component {
    for (const text of [name.toLowerCase(), category.toLowerCase()]) {
        const match = RULES.find(([pattern]) => pattern.test(text));

        if (match) return match[1];
    }

    return Package;
}
