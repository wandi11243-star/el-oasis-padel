export function communitySocial(
    value: string | null | undefined,
    site: 'instagram' | 'tiktok',
): string | null {
    const text = value?.trim();
    if (!text) return null;
    if (text.startsWith('https://')) return text;
    const handle = text.replace(/^@/, '');
    if (!/^[a-z\d_.]+$/i.test(handle)) return null;
    return site === 'instagram'
        ? 'https://www.instagram.com/' + handle
        : 'https://www.tiktok.com/@' + handle;
}

export function communityWhatsApp(value?: string | null): string | null {
    const digits = value?.replace(/\D/g, '') ?? '';
    const number = digits.startsWith('0') ? '62' + digits.slice(1) : digits;
    return number.startsWith('62') && number.length >= 9
        ? 'https://wa.me/' + number
        : null;
}
