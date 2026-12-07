<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Clock,
    ExternalLink,
    Globe,
    MapPin,
    MapPinned,
    MessageCircle,
    Pencil,
    Plus,
    Search,
    Store,
    Tag,
    Trash2,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import type { Component } from 'vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import KpiCard from '@/components/app/KpiCard.vue';
import MoneyInput from '@/components/app/MoneyInput.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { communitySocial, communityWhatsApp } from '@/lib/community-links';
import { formatDate, formatRupiah } from '@/lib/format';
import { destroy, index, store, update } from '@/routes/competitors';

type Status = 'operating' | 'coming_soon' | 'closed';
type CourtType = 'indoor' | 'outdoor' | 'mixed';

type Row = {
    id: number;
    name: string;
    status: Status;
    area: string | null;
    address: string | null;
    maps_url: string | null;
    distance_km: number | null;
    courts_count: number | null;
    court_type: CourtType | null;
    open_time: string | null;
    close_time: string | null;
    offpeak_price: number | null;
    peak_price: number | null;
    facilities: string[];
    phone: string | null;
    instagram: string | null;
    website: string | null;
    opened_on: string | null;
    checked_on: string | null;
    membership_promos: string[];
    membership_coaches: CoachOffer[];
    notes: string | null;
};

const props = defineProps<{
    competitors: Row[];
    elOasis: {
        courts_count: number;
        offpeak_price: number | null;
        peak_price: number | null;
    };
    can: { manage: boolean };
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Kompetitor', href: index() }] },
});

const STATUS: Record<Status, { label: string; class: string }> = {
    operating: { label: 'Beroperasi', class: 'bg-success-soft text-success' },
    coming_soon: {
        label: 'Segera buka',
        class: 'bg-warning-soft text-warning',
    },
    closed: { label: 'Tutup', class: 'bg-muted text-muted-foreground' },
};
const COURT_TYPE: Record<CourtType, string> = {
    indoor: 'Indoor',
    outdoor: 'Outdoor',
    mixed: 'Indoor & outdoor',
};
const FACILITIES: Record<string, string> = {
    racket_rental: 'Sewa raket',
    coaching: 'Coaching',
    cafe: 'Kafe',
    parking: 'Parkir luas',
    shower: 'Shower',
    shop: 'Toko perlengkapan',
    prayer_room: 'Musala',
    tournament: 'Turnamen rutin',
};

// Ringkasan: hanya kompetitor yang beroperasi.
const operating = computed(() =>
    props.competitors.filter((c) => c.status === 'operating'),
);
const totalCourts = computed(() =>
    operating.value.reduce((sum, c) => sum + (c.courts_count ?? 0), 0),
);
function average(key: 'offpeak_price' | 'peak_price'): number | null {
    const values = operating.value
        .map((c) => c[key])
        .filter((v): v is number => v !== null && v > 0);
    return values.length
        ? Math.round(values.reduce((a, b) => a + b, 0) / values.length)
        : null;
}
const avgOffpeak = computed(() => average('offpeak_price'));
const avgPeak = computed(() => average('peak_price'));

function compare(avg: number | null, ours: number | null): string {
    if (ours === null) return 'Tarif El Oasis belum diatur';
    if (avg === null) return `El Oasis ${formatRupiah(ours)}`;
    const diff = ours - avg;
    if (diff === 0) return `El Oasis ${formatRupiah(ours)} (sama)`;
    return `El Oasis ${formatRupiah(ours)} (${diff > 0 ? 'lebih mahal' : 'lebih murah'} ${formatRupiah(Math.abs(diff))})`;
}

const search = ref('');
const statusFilter = ref<'' | Status>('');
const shown = computed(() => {
    const q = search.value.trim().toLowerCase();
    return props.competitors.filter(
        (c) =>
            (!statusFilter.value || c.status === statusFilter.value) &&
            (!q ||
                [c.name, c.area, c.address].some((v) =>
                    v?.toLowerCase().includes(q),
                )),
    );
});

const open = ref(false);
const editing = ref<Row | null>(null);
type CompetitorForm = {
    name: string;
    status: Status;
    area: string;
    address: string;
    maps_url: string;
    distance_km: string | number;
    courts_count: string | number;
    court_type: '' | CourtType;
    open_time: string;
    close_time: string;
    offpeak_price: number | null;
    peak_price: number | null;
    facilities: string[];
    phone: string;
    instagram: string;
    website: string;
    opened_on: string;
    checked_on: string;
    membership_promos: string[];
    membership_coaches: CoachOffer[];
    notes: string;
};
/** Coach di membership kompetitor; harga per sesi integer Rupiah, boleh kosong. */
type CoachOffer = { name: string; price_per_session: number | null };
const blank = (): CompetitorForm => ({
    name: '',
    status: 'operating',
    area: '',
    address: '',
    maps_url: '',
    distance_km: '',
    courts_count: '',
    court_type: '',
    open_time: '',
    close_time: '',
    offpeak_price: null,
    peak_price: null,
    facilities: [],
    phone: '',
    instagram: '',
    website: '',
    opened_on: '',
    checked_on: '',
    membership_promos: [],
    membership_coaches: [],
    notes: '',
});
const form = useForm<CompetitorForm>(blank());

function openForm(row: Row | null = null): void {
    editing.value = row;
    form.clearErrors();
    const empty = blank();
    Object.assign(
        form,
        row
            ? {
                  ...empty,
                  ...Object.fromEntries(
                      Object.entries(row).map(([k, v]) => [k, v ?? '']),
                  ),
                  offpeak_price: row.offpeak_price,
                  peak_price: row.peak_price,
                  facilities: [...row.facilities],
                  membership_promos: [...row.membership_promos],
                  membership_coaches: row.membership_coaches.map((coach) => ({
                      ...coach,
                  })),
              }
            : { ...empty, checked_on: new Date().toLocaleDateString('sv') },
    );
    open.value = true;
}

function toggleFacility(key: string, on: boolean): void {
    form.facilities = on
        ? [...form.facilities, key]
        : form.facilities.filter((f) => f !== key);
}

function submit(): void {
    form.membership_promos = form.membership_promos
        .map((promo) => promo.trim())
        .filter(Boolean);
    form.membership_coaches = form.membership_coaches
        .map((coach) => ({ ...coach, name: coach.name.trim() }))
        .filter((coach) => coach.name || coach.price_per_session !== null);
    const payload = form.transform((d) =>
        Object.fromEntries(
            Object.entries(d).map(([k, v]) => [k, v === '' ? null : v]),
        ),
    );
    const opts = {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    };
    if (editing.value) {
        payload.put(update(editing.value.id).url, opts);
    } else {
        payload.post(store().url, opts);
    }
}

const deleting = ref<Row | null>(null);
function runDelete(): void {
    if (!deleting.value) return;
    router.delete(destroy(deleting.value.id).url, {
        preserveScroll: true,
        onFinish: () => (deleting.value = null),
    });
}

const hours = (c: Row) =>
    c.open_time && c.close_time
        ? `${c.open_time}–${c.close_time}`
        : c.open_time || c.close_time || null;

function links(c: Row): { label: string; href: string; icon: Component }[] {
    const all = [
        { label: 'Maps', href: c.maps_url, icon: MapPin },
        {
            label: 'Instagram',
            href: communitySocial(c.instagram, 'instagram'),
            icon: ExternalLink,
        },
        {
            label: 'WhatsApp',
            href: communityWhatsApp(c.phone),
            icon: MessageCircle,
        },
        { label: 'Website', href: c.website, icon: Globe },
    ];
    return all.filter((l): l is typeof l & { href: string } =>
        Boolean(l.href?.startsWith('https://')),
    );
}

const selectClass =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-sm';
</script>

<template>
    <Head title="Kompetitor" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <PageHeader
            title="Kompetitor Padel"
            description="Data lapangan padel lain di sekitar El Oasis: lokasi, jumlah lapangan, jam buka, harga, dan fasilitas."
        >
            <Button
                v-if="can.manage"
                class="bg-brand-gradient"
                @click="openForm()"
            >
                <Plus /> Tambah kompetitor
            </Button>
        </PageHeader>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <KpiCard
                label="Kompetitor beroperasi"
                :value="operating.length"
                :sub="`${competitors.length - operating.length} segera buka / tutup`"
                :icon="Store"
            />
            <KpiCard
                label="Lapangan kompetitor"
                :value="totalCourts"
                :sub="`El Oasis ${elOasis.courts_count} lapangan`"
                :icon="MapPinned"
                tone="info"
            />
            <KpiCard
                label="Rata-rata harga jam sepi"
                :value="avgOffpeak === null ? '-' : formatRupiah(avgOffpeak)"
                :sub="compare(avgOffpeak, elOasis.offpeak_price)"
                :icon="Tag"
                tone="success"
            />
            <KpiCard
                label="Rata-rata harga jam ramai"
                :value="avgPeak === null ? '-' : formatRupiah(avgPeak)"
                :sub="compare(avgPeak, elOasis.peak_price)"
                :icon="Tag"
                tone="warning"
            />
        </div>

        <section class="rounded-xl bg-card p-4 shadow-sm md:p-5">
            <div class="mb-4 flex flex-wrap items-center gap-2">
                <div class="relative min-w-0 flex-1 sm:max-w-xs">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        v-model="search"
                        class="pl-8"
                        placeholder="Cari nama atau kawasan"
                        aria-label="Cari kompetitor"
                    />
                </div>
                <select
                    v-model="statusFilter"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    aria-label="Filter status"
                >
                    <option value="">Semua status</option>
                    <option v-for="(s, key) in STATUS" :key="key" :value="key">
                        {{ s.label }}
                    </option>
                </select>
                <span
                    class="rounded-full bg-info-soft px-3 py-0.5 text-xs font-bold text-info"
                    >{{ shown.length }} tempat</span
                >
            </div>

            <EmptyState
                v-if="!shown.length"
                :icon="MapPinned"
                :title="
                    competitors.length
                        ? 'Tidak ada yang cocok dengan pencarian.'
                        : 'Belum ada data kompetitor.'
                "
                :description="
                    competitors.length || !can.manage
                        ? undefined
                        : 'Tekan Tambah kompetitor untuk mencatat lapangan padel lain di sekitar.'
                "
            />

            <div v-else class="grid gap-3 lg:grid-cols-2">
                <article
                    v-for="c in shown"
                    :key="c.id"
                    class="flex flex-col gap-3 rounded-lg border p-4"
                    data-test="competitor-card"
                >
                    <header class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h3 class="font-bold">{{ c.name }}</h3>
                            <span
                                class="mt-1 inline-block rounded-full px-2.5 py-0.5 text-xs font-bold"
                                :class="STATUS[c.status].class"
                                >{{ STATUS[c.status].label }}</span
                            >
                            <p
                                v-if="c.area || c.distance_km !== null"
                                class="flex items-center gap-1 text-xs text-muted-foreground"
                            >
                                <MapPin class="size-3.5 shrink-0" />
                                {{
                                    [
                                        c.area,
                                        c.distance_km !== null
                                            ? `${c.distance_km} km dari El Oasis`
                                            : null,
                                    ]
                                        .filter(Boolean)
                                        .join(' · ')
                                }}
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-1">
                            <template v-if="can.manage">
                                <Button
                                    variant="outline"
                                    size="icon-sm"
                                    :aria-label="`Ubah ${c.name}`"
                                    @click="openForm(c)"
                                >
                                    <Pencil />
                                </Button>
                                <Button
                                    variant="outline"
                                    size="icon-sm"
                                    :aria-label="`Hapus ${c.name}`"
                                    @click="deleting = c"
                                >
                                    <Trash2 class="text-destructive" />
                                </Button>
                            </template>
                        </div>
                    </header>

                    <dl class="grid grid-cols-2 gap-x-3 gap-y-2 text-sm">
                        <div>
                            <dt class="text-xs text-muted-foreground">
                                Lapangan
                            </dt>
                            <dd class="font-semibold">
                                {{ c.courts_count ?? '-' }}
                                <span
                                    v-if="c.court_type"
                                    class="font-normal text-muted-foreground"
                                    >· {{ COURT_TYPE[c.court_type] }}</span
                                >
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">
                                Jam buka
                            </dt>
                            <dd class="flex items-center gap-1 font-semibold">
                                <Clock class="size-3.5 text-muted-foreground" />
                                {{ hours(c) ?? '-' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">
                                Harga jam sepi / jam
                            </dt>
                            <dd class="font-semibold">
                                {{
                                    c.offpeak_price === null
                                        ? '-'
                                        : formatRupiah(c.offpeak_price)
                                }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">
                                Harga jam ramai / jam
                            </dt>
                            <dd class="font-semibold">
                                {{
                                    c.peak_price === null
                                        ? '-'
                                        : formatRupiah(c.peak_price)
                                }}
                            </dd>
                        </div>
                    </dl>

                    <div
                        v-if="c.facilities.length"
                        class="flex flex-wrap gap-1"
                    >
                        <span
                            v-for="f in c.facilities"
                            :key="f"
                            class="rounded-full bg-muted px-2 py-0.5 text-xs"
                            >{{ FACILITIES[f] ?? f }}</span
                        >
                    </div>

                    <section
                        v-if="
                            c.membership_promos.length ||
                            c.membership_coaches.length
                        "
                        class="grid gap-2 rounded-md border p-3 text-sm"
                    >
                        <h3 class="font-semibold">Membership</h3>
                        <div v-if="c.membership_promos.length">
                            <strong>Promo</strong>
                            <ul class="list-disc space-y-1 pl-5">
                                <li
                                    v-for="(promo, i) in c.membership_promos"
                                    :key="i"
                                    class="break-words whitespace-pre-line"
                                >
                                    {{ promo }}
                                </li>
                            </ul>
                        </div>
                        <div v-if="c.membership_coaches.length">
                            <strong>Coach</strong>
                            <ul class="space-y-1">
                                <li
                                    v-for="(coach, i) in c.membership_coaches"
                                    :key="i"
                                    class="flex flex-wrap justify-between gap-x-3"
                                >
                                    <span class="break-words">{{
                                        coach.name
                                    }}</span>
                                    <span
                                        class="text-muted-foreground tabular-nums"
                                        >{{
                                            coach.price_per_session === null
                                                ? 'Harga belum diisi'
                                                : `${formatRupiah(coach.price_per_session)} / sesi`
                                        }}</span
                                    >
                                </li>
                            </ul>
                        </div>
                    </section>

                    <p v-if="c.address" class="text-xs text-muted-foreground">
                        {{ c.address }}
                    </p>
                    <p
                        v-if="c.notes"
                        class="rounded-md bg-muted/60 p-2 text-sm whitespace-pre-line"
                    >
                        {{ c.notes }}
                    </p>

                    <footer
                        class="mt-auto flex flex-wrap items-center gap-1.5 border-t pt-3"
                    >
                        <Button
                            v-for="l in links(c)"
                            :key="l.label"
                            as-child
                            variant="outline"
                            size="sm"
                        >
                            <a
                                :href="l.href"
                                target="_blank"
                                rel="noopener noreferrer"
                                ><component :is="l.icon" /> {{ l.label }}</a
                            >
                        </Button>
                        <span class="ml-auto text-xs text-muted-foreground">
                            {{
                                c.checked_on
                                    ? `Dicek ${formatDate(c.checked_on)}`
                                    : 'Belum dicek'
                            }}
                        </span>
                    </footer>
                </article>
            </div>
            <p class="mt-3 text-xs text-muted-foreground">
                Ringkasan di atas hanya menghitung tempat yang beroperasi. Harga
                El Oasis diambil dari tarif termurah hari biasa dan termahal
                akhir pekan di Pengaturan.
            </p>
        </section>

        <Dialog v-model:open="open">
            <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>{{
                        editing ? 'Ubah kompetitor' : 'Tambah kompetitor'
                    }}</DialogTitle>
                </DialogHeader>
                <form
                    id="competitor-form"
                    class="grid gap-3 sm:grid-cols-2"
                    @submit.prevent="submit"
                >
                    <div class="grid gap-1.5 sm:col-span-2">
                        <Label for="c_name">Nama tempat</Label>
                        <Input
                            id="c_name"
                            v-model="form.name"
                            placeholder="cth: Padel Arena Kemang"
                        />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="c_status">Status</Label>
                        <select
                            id="c_status"
                            v-model="form.status"
                            :class="selectClass"
                        >
                            <option
                                v-for="(s, key) in STATUS"
                                :key="key"
                                :value="key"
                            >
                                {{ s.label }}
                            </option>
                        </select>
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="c_area">Kawasan / kota (opsional)</Label>
                        <Input
                            id="c_area"
                            v-model="form.area"
                            placeholder="cth: Jakarta Selatan"
                        />
                        <InputError :message="form.errors.area" />
                    </div>
                    <div class="grid gap-1.5 sm:col-span-2">
                        <Label for="c_address">Alamat (opsional)</Label>
                        <Input id="c_address" v-model="form.address" />
                        <InputError :message="form.errors.address" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="c_maps"
                            >Tautan Google Maps (opsional)</Label
                        >
                        <Input
                            id="c_maps"
                            v-model="form.maps_url"
                            type="url"
                            placeholder="Tempel tautan dari Google Maps"
                        />
                        <InputError :message="form.errors.maps_url" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="c_distance"
                            >Jarak dari El Oasis, km (opsional)</Label
                        >
                        <Input
                            id="c_distance"
                            v-model="form.distance_km"
                            type="number"
                            min="0"
                            step="0.1"
                            inputmode="decimal"
                        />
                        <InputError :message="form.errors.distance_km" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="c_courts">Jumlah lapangan</Label>
                        <Input
                            id="c_courts"
                            v-model="form.courts_count"
                            type="number"
                            min="0"
                            inputmode="numeric"
                        />
                        <InputError :message="form.errors.courts_count" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="c_type">Jenis lapangan</Label>
                        <select
                            id="c_type"
                            v-model="form.court_type"
                            :class="selectClass"
                        >
                            <option value="">Belum tahu</option>
                            <option
                                v-for="(t, key) in COURT_TYPE"
                                :key="key"
                                :value="key"
                            >
                                {{ t }}
                            </option>
                        </select>
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="c_open">Jam buka</Label>
                        <Input
                            id="c_open"
                            v-model="form.open_time"
                            type="time"
                        />
                        <InputError :message="form.errors.open_time" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="c_close">Jam tutup</Label>
                        <Input
                            id="c_close"
                            v-model="form.close_time"
                            type="time"
                        />
                        <InputError :message="form.errors.close_time" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="c_offpeak"
                            >Harga jam sepi (per jam per lapangan)</Label
                        >
                        <MoneyInput
                            id="c_offpeak"
                            v-model="form.offpeak_price"
                        />
                        <InputError :message="form.errors.offpeak_price" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="c_peak"
                            >Harga jam ramai (per jam per lapangan)</Label
                        >
                        <MoneyInput id="c_peak" v-model="form.peak_price" />
                        <InputError :message="form.errors.peak_price" />
                    </div>
                    <fieldset class="grid gap-1.5 sm:col-span-2">
                        <legend class="mb-1 text-sm font-medium">
                            Fasilitas
                        </legend>
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                            <label
                                v-for="(f, key) in FACILITIES"
                                :key="key"
                                class="flex cursor-pointer items-center gap-2 rounded-md border px-2.5 py-2 text-sm hover:bg-muted/60"
                            >
                                <input
                                    type="checkbox"
                                    class="size-4 accent-primary"
                                    :checked="
                                        form.facilities.includes(String(key))
                                    "
                                    @change="
                                        toggleFacility(
                                            String(key),
                                            ($event.target as HTMLInputElement)
                                                .checked,
                                        )
                                    "
                                />
                                {{ f }}
                            </label>
                        </div>
                        <InputError :message="form.errors.facilities" />
                    </fieldset>
                    <div class="grid gap-1.5">
                        <Label for="c_phone"
                            >Nomor telepon / WhatsApp (opsional)</Label
                        >
                        <Input
                            id="c_phone"
                            v-model="form.phone"
                            type="tel"
                            inputmode="tel"
                        />
                        <InputError :message="form.errors.phone" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="c_ig">Instagram (opsional)</Label>
                        <Input
                            id="c_ig"
                            v-model="form.instagram"
                            placeholder="@namaakun atau tautan"
                        />
                        <InputError :message="form.errors.instagram" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="c_web">Website (opsional)</Label>
                        <Input
                            id="c_web"
                            v-model="form.website"
                            type="url"
                            placeholder="Alamat website, diawali https"
                        />
                        <InputError :message="form.errors.website" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="c_opened">Mulai buka (opsional)</Label>
                        <Input
                            id="c_opened"
                            v-model="form.opened_on"
                            type="date"
                        />
                        <InputError :message="form.errors.opened_on" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="c_checked">Data terakhir dicek</Label>
                        <Input
                            id="c_checked"
                            v-model="form.checked_on"
                            type="date"
                        />
                        <InputError :message="form.errors.checked_on" />
                    </div>
                    <fieldset
                        class="grid gap-3 rounded-md border p-3 sm:col-span-2"
                    >
                        <legend class="px-1 text-sm font-semibold">
                            Membership
                        </legend>
                        <div class="grid gap-2">
                            <p class="text-sm font-medium">
                                Promo membership (opsional)
                            </p>
                            <div
                                v-for="(_, i) in form.membership_promos"
                                :key="i"
                                class="flex items-start gap-2"
                            >
                                <div class="grid flex-1 gap-1.5">
                                    <Label :for="`c_membership_promo_${i}`"
                                        >Promo {{ i + 1 }}</Label
                                    >
                                    <Textarea
                                        :id="`c_membership_promo_${i}`"
                                        v-model="form.membership_promos[i]"
                                        rows="2"
                                        maxlength="2000"
                                        placeholder="Contoh: diskon 20% untuk pendaftaran bulan ini"
                                    />
                                    <InputError
                                        :message="
                                            form.errors[
                                                `membership_promos.${i}`
                                            ]
                                        "
                                    />
                                </div>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    class="mt-5"
                                    :aria-label="`Hapus promo ${i + 1}`"
                                    @click="form.membership_promos.splice(i, 1)"
                                    ><Trash2
                                /></Button>
                            </div>
                            <InputError
                                :message="form.errors.membership_promos"
                            />
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="justify-self-start"
                                @click="form.membership_promos.push('')"
                                ><Plus /> Tambah promo</Button
                            >
                        </div>
                        <div class="grid gap-2">
                            <p class="text-sm font-medium">
                                Coach dan harga per sesi (opsional)
                            </p>
                            <div
                                v-for="(coach, i) in form.membership_coaches"
                                :key="i"
                                class="grid gap-2 rounded-md border p-2 sm:grid-cols-[minmax(0,1fr)_11rem_auto] sm:items-start"
                            >
                                <div class="grid gap-1.5">
                                    <Label :for="`c_coach_name_${i}`"
                                        >Nama coach {{ i + 1 }}</Label
                                    >
                                    <Input
                                        :id="`c_coach_name_${i}`"
                                        v-model="coach.name"
                                        maxlength="100"
                                        placeholder="Contoh: Coach Raka"
                                    />
                                    <InputError
                                        :message="
                                            form.errors[
                                                `membership_coaches.${i}.name`
                                            ]
                                        "
                                    />
                                </div>
                                <div class="grid gap-1.5">
                                    <Label :for="`c_coach_price_${i}`"
                                        >Harga per sesi</Label
                                    >
                                    <MoneyInput
                                        :id="`c_coach_price_${i}`"
                                        v-model="coach.price_per_session"
                                    />
                                    <InputError
                                        :message="
                                            form.errors[
                                                `membership_coaches.${i}.price_per_session`
                                            ]
                                        "
                                    />
                                </div>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    class="justify-self-end sm:mt-5"
                                    :aria-label="`Hapus coach ${i + 1}`"
                                    @click="
                                        form.membership_coaches.splice(i, 1)
                                    "
                                    ><Trash2
                                /></Button>
                            </div>
                            <InputError
                                :message="form.errors.membership_coaches"
                            />
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                class="justify-self-start"
                                @click="
                                    form.membership_coaches.push({
                                        name: '',
                                        price_per_session: null,
                                    })
                                "
                                ><Plus /> Tambah coach</Button
                            >
                        </div>
                    </fieldset>
                    <div class="grid gap-1.5 sm:col-span-2">
                        <Label for="c_notes">Catatan (opsional)</Label>
                        <Textarea
                            id="c_notes"
                            v-model="form.notes"
                            rows="3"
                            placeholder="Promo yang berjalan, keunggulan, kelemahan, ramai di jam berapa…"
                        />
                        <InputError :message="form.errors.notes" />
                    </div>
                </form>
                <DialogFooter>
                    <Button variant="outline" @click="open = false"
                        >Batal</Button
                    >
                    <Button
                        type="submit"
                        form="competitor-form"
                        :disabled="form.processing"
                        >Simpan</Button
                    >
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <ConfirmDialog
            :open="deleting !== null"
            :title="`Hapus ${deleting?.name}?`"
            description="Data kompetitor ini dihapus permanen."
            confirm-text="Hapus"
            destructive
            @update:open="(v) => !v && (deleting = null)"
            @confirm="runDelete"
        />
    </div>
</template>
