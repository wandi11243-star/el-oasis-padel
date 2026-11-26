const TONES = [
    'bg-sky-100 text-sky-800',
    'bg-emerald-100 text-emerald-800',
    'bg-amber-100 text-amber-800',
    'bg-violet-100 text-violet-800',
    'bg-rose-100 text-rose-800',
    'bg-teal-100 text-teal-800',
];

/** The same name always gets the same colour, on every page and visit. */
export function avatarTone(name: string): string {
    let hash = 0;

    for (const character of name.trim().toLowerCase()) {
        hash = (hash * 31 + (character.codePointAt(0) ?? 0)) % 9973;
    }

    return TONES[hash % TONES.length];
}
