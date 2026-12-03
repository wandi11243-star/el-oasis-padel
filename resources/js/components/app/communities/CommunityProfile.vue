<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ExternalLink } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { communitySocial, communityWhatsApp } from '@/lib/community-links';
import { store, update } from '@/routes/communities';

type Profile = {
    id: number;
    name: string;
    city: string;
    /** Hanya dikirim untuk community.manage atau community.contact. */
    phone?: string | null;
    status: string;
    area: string | null;
    type: string | null;
    level: string | null;
    play_style: string | null;
    member_estimate: number | null;
    active_since: string | null;
    instagram: string | null;
    tiktok: string | null;
    reclub_url: string | null;
    wa_group_url: string | null;
    other_url: string | null;
    routine_days: number[] | null;
    routine_time: string | null;
    routine_minutes: number | null;
    usual_venues: string[] | null;
    booking_channel: string | null;
    needs: string[] | null;
    character_notes: string | null;
    pic_user_id: number | null;
};

const props = defineProps<{
    community?: Profile;
    statuses: string[];
    updateUrl?: string | null;
    cities?: string[];
    users: { id: number; name: string }[];
    editable: boolean;
}>();
const record = props.community;
const form = useForm({
    name: record?.name ?? '',
    city: record?.city ?? '',
    phone: record?.phone ?? '',
    status: record?.status ?? 'prospek',
    area: record?.area ?? '',
    type: record?.type ?? '',
    level: record?.level ?? '',
    play_style: record?.play_style ?? '',
    member_estimate: record?.member_estimate ?? '',
    active_since: record?.active_since ?? '',
    instagram: record?.instagram ?? '',
    tiktok: record?.tiktok ?? '',
    reclub_url: record?.reclub_url ?? '',
    wa_group_url: record?.wa_group_url ?? '',
    other_url: record?.other_url ?? '',
    routine_days: record?.routine_days ?? [],
    routine_time: record?.routine_time?.slice(0, 5) ?? '',
    routine_minutes: record?.routine_minutes ?? '',
    usual_venues: record?.usual_venues?.join('\n') ?? '',
    booking_channel: record?.booking_channel ?? '',
    needs: record?.needs?.join('\n') ?? '',
    character_notes: record?.character_notes ?? '',
    pic_user_id: record?.pic_user_id ?? null,
});

const fields = [
    ['name', 'Nama komunitas', 'text'],
    ['city', 'Kota', 'text'],
    ['phone', 'Nomor telepon / WhatsApp', 'tel'],
    ['area', 'Area', 'text'],
    ['type', 'Tipe', 'text'],
    ['level', 'Level', 'text'],
    ['play_style', 'Gaya main', 'text'],
    ['member_estimate', 'Perkiraan jumlah anggota', 'number'],
    ['active_since', 'Aktif sejak', 'date'],
    ['instagram', 'Instagram (@akun atau tautan)', 'text'],
    ['tiktok', 'TikTok (@akun atau tautan)', 'text'],
    ['reclub_url', 'Tautan Reclub (opsional)', 'url'],
    ['wa_group_url', 'URL grup WhatsApp', 'url'],
    ['other_url', 'URL lain', 'url'],
    ['routine_time', 'Jam rutin', 'time'],
    ['routine_minutes', 'Durasi rutin (menit)', 'number'],
    ['booking_channel', 'Channel booking', 'text'],
] as const;
// Akun tanpa izin kontak tidak menerima nomor telepon: kolomnya tidak ditampilkan dan tidak dikirim.
const phoneHidden = !!record && record.phone === undefined;
const visibleFields = fields.filter(([key]) => key !== 'phone' || !phoneHidden);
const days = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

function save(): void {
    const lines = (value: string) =>
        value
            .split('\n')
            .map((line) => line.trim())
            .filter(Boolean);
    form.transform(({ phone, ...data }) => ({
        ...data,
        ...(phoneHidden ? {} : { phone }),
        usual_venues: lines(data.usual_venues),
        needs: lines(data.needs),
    }));
    if (record) {
        form.put(props.updateUrl ?? update(record.id).url, {
            preserveScroll: true,
        });
    } else {
        form.post(store().url);
    }
}
</script>

<template>
    <form class="rounded-lg border bg-card p-4" @submit.prevent="save">
        <div v-if="record" class="mb-4 flex flex-wrap gap-2">
            <Button
                v-if="communityWhatsApp(record.phone)"
                as-child
                variant="outline"
                size="sm"
            >
                <a
                    :href="communityWhatsApp(record.phone) ?? undefined"
                    target="_blank"
                    rel="noopener noreferrer"
                    ><ExternalLink /> WhatsApp {{ record.phone }}</a
                >
            </Button>
            <Button
                v-if="communitySocial(record.instagram, 'instagram')"
                as-child
                variant="outline"
                size="sm"
            >
                <a
                    :href="
                        communitySocial(record.instagram, 'instagram') ??
                        undefined
                    "
                    target="_blank"
                    rel="noopener noreferrer"
                    ><ExternalLink /> Instagram</a
                >
            </Button>
            <Button
                v-if="communitySocial(record.tiktok, 'tiktok')"
                as-child
                variant="outline"
                size="sm"
            >
                <a
                    :href="
                        communitySocial(record.tiktok, 'tiktok') ?? undefined
                    "
                    target="_blank"
                    rel="noopener noreferrer"
                    ><ExternalLink /> TikTok</a
                >
            </Button>
            <Button
                v-if="record.reclub_url?.startsWith('https://')"
                as-child
                variant="outline"
                size="sm"
            >
                <a
                    :href="record.reclub_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    ><ExternalLink /> Reclub</a
                >
            </Button>
            <Button
                v-if="record.wa_group_url?.startsWith('https://')"
                as-child
                variant="outline"
                size="sm"
            >
                <a
                    :href="record.wa_group_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    ><ExternalLink /> Grup WhatsApp</a
                >
            </Button>
            <Button
                v-if="record.other_url?.startsWith('https://')"
                as-child
                variant="outline"
                size="sm"
            >
                <a
                    :href="record.other_url"
                    target="_blank"
                    rel="noopener noreferrer"
                    ><ExternalLink /> Tautan lain</a
                >
            </Button>
        </div>
        <datalist id="community-city-options">
            <option v-for="city in cities" :key="city" :value="city" />
        </datalist>
        <fieldset
            :disabled="!editable"
            class="grid min-w-0 gap-4 sm:grid-cols-2"
        >
            <label
                v-for="[key, label, type] in visibleFields"
                :key="key"
                class="grid gap-1.5 text-sm"
            >
                {{ label }}
                <Input
                    v-model="form[key]"
                    :type="type"
                    :required="key === 'name' || key === 'city'"
                    :list="
                        key === 'city' ? 'community-city-options' : undefined
                    "
                />
            </label>
            <label class="grid gap-1.5 text-sm">
                Status
                <select
                    v-model="form.status"
                    class="h-9 rounded-md border bg-background px-3"
                >
                    <option
                        v-for="status in statuses"
                        :key="status"
                        :value="status"
                    >
                        {{ status }}
                    </option>
                </select>
            </label>
            <label v-if="editable" class="grid gap-1.5 text-sm">
                PIC
                <select
                    v-model="form.pic_user_id"
                    class="h-9 rounded-md border bg-background px-3"
                >
                    <option :value="null">Tanpa PIC</option>
                    <option
                        v-if="
                            record?.pic_user_id &&
                            !users.some(
                                (user) => user.id === record?.pic_user_id,
                            )
                        "
                        :value="record.pic_user_id"
                    >
                        PIC nonaktif
                    </option>
                    <option
                        v-for="user in users"
                        :key="user.id"
                        :value="user.id"
                    >
                        {{ user.name }}
                    </option>
                </select>
            </label>
            <fieldset class="space-y-2 sm:col-span-2">
                <legend class="text-sm">Hari rutin</legend>
                <div class="flex flex-wrap gap-3">
                    <label
                        v-for="(day, i) in days"
                        :key="day"
                        class="flex items-center gap-1 text-sm"
                    >
                        <input
                            v-model="form.routine_days"
                            type="checkbox"
                            :value="i + 1"
                        />
                        {{ day }}
                    </label>
                </div>
            </fieldset>
            <label class="grid gap-1.5 text-sm"
                >Venue biasa (satu per baris)<Textarea
                    v-model="form.usual_venues"
            /></label>
            <label class="grid gap-1.5 text-sm"
                >Kebutuhan (satu per baris)<Textarea v-model="form.needs"
            /></label>
            <label class="grid gap-1.5 text-sm sm:col-span-2"
                >Catatan karakter<Textarea v-model="form.character_notes"
            /></label>
        </fieldset>
        <div v-if="editable" class="mt-4 space-y-2">
            <InputError
                v-for="(message, key) in form.errors"
                :key="key"
                :message="message"
            />
            <Button type="submit" :disabled="form.processing"
                >Simpan profil</Button
            >
        </div>
    </form>
</template>
