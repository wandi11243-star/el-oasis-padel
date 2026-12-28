<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { TriangleAlert } from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import MoneyInput from '@/components/app/MoneyInput.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useEnums } from '@/composables/useEnums';
import { operational } from '@/routes/club-settings';
import SettingsCard from './SettingsCard.vue';
import { HOURS } from './types';
import type { ClubSettingsForm } from './types';

const props = defineProps<{
    settings: ClubSettingsForm;
    canRevenueRecognition: boolean;
}>();

const { options } = useEnums();

const form = useForm({
    club_name: props.settings.club_name,
    open_hour: props.settings.open_hour,
    close_hour: props.settings.close_hour,
    racket_price: props.settings.racket_price as number | null,
    member_packages: props.settings.member_packages.map((p) => ({
        ...p,
        price: p.price as number | null,
    })),
    promo_enabled: props.settings.promo_enabled,
    promo_percent: props.settings.promo_percent,
    promo_label: props.settings.promo_label,
    revenue_recognition: props.settings.revenue_recognition,
});

const modeChanged = computed(
    () => form.revenue_recognition !== props.settings.revenue_recognition,
);
const confirmOpen = ref(false);

function submit(): void {
    if (modeChanged.value) {
        confirmOpen.value = true;

        return;
    }

    save();
}

function save(): void {
    confirmOpen.value = false;
    form.transform((data) => ({
        ...data,
        racket_price: data.racket_price ?? 0,
        member_packages: data.member_packages.map((p) => ({
            ...p,
            price: p.price ?? 0,
        })),
        ...(props.canRevenueRecognition
            ? {}
            : { revenue_recognition: undefined }),
    })).put(operational().url, { preserveScroll: true });
}

const selectClass =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-sm';
</script>

<template>
    <form class="grid gap-4" @submit.prevent="submit">
        <SettingsCard title="Operasional & Produk">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div class="grid gap-1.5 sm:col-span-2 lg:col-span-3">
                    <Label for="club_name">Nama klub</Label>
                    <Input id="club_name" v-model="form.club_name" />
                    <InputError :message="form.errors.club_name" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="open_hour">Jam buka</Label>
                    <select
                        id="open_hour"
                        v-model.number="form.open_hour"
                        :class="selectClass"
                    >
                        <option
                            v-for="h in HOURS.slice(0, 24)"
                            :key="h.value"
                            :value="h.value"
                        >
                            {{ h.label }}
                        </option>
                    </select>
                    <InputError :message="form.errors.open_hour" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="close_hour">Jam tutup</Label>
                    <select
                        id="close_hour"
                        v-model.number="form.close_hour"
                        :class="selectClass"
                    >
                        <option
                            v-for="h in HOURS.slice(1)"
                            :key="h.value"
                            :value="h.value"
                        >
                            {{ h.label }}
                        </option>
                    </select>
                    <InputError :message="form.errors.close_hour" />
                </div>
                <div class="hidden lg:block" />
                <div class="grid gap-1.5">
                    <Label for="racket_price">Sewa raket (per raket)</Label>
                    <MoneyInput id="racket_price" v-model="form.racket_price" />
                    <InputError :message="form.errors.racket_price" />
                </div>
            </div>
        </SettingsCard>

        <SettingsCard
            title="Promo otomatis"
            description="Saat menyala, setiap booking baru atau yang diubah otomatis mendapat potongan sewa lapangan. Booking dengan jam paket member tidak ikut promo."
        >
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <label
                    class="flex cursor-pointer items-start gap-2.5 rounded-lg border p-3 text-sm sm:col-span-2 lg:col-span-3"
                    :class="
                        form.promo_enabled ? 'border-primary bg-primary/5' : ''
                    "
                    data-test="promo-enabled"
                >
                    <input
                        v-model="form.promo_enabled"
                        type="checkbox"
                        class="mt-0.5 size-4"
                    />
                    <span class="grid gap-0.5">
                        <span class="font-medium">Promo sedang berlaku</span>
                        <span class="text-xs text-muted-foreground"
                            >Matikan saat promo selesai. Booking yang sudah
                            tersimpan tetap memakai harga saat disimpan.</span
                        >
                    </span>
                </label>
                <div class="grid gap-1.5 sm:col-span-2">
                    <Label for="promo_label">Nama promo</Label>
                    <Input
                        id="promo_label"
                        v-model="form.promo_label"
                        maxlength="40"
                    />
                    <InputError :message="form.errors.promo_label" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="promo_percent">Diskon sewa lapangan (%)</Label>
                    <Input
                        id="promo_percent"
                        v-model.number="form.promo_percent"
                        type="number"
                        min="1"
                        max="100"
                        required
                    />
                    <InputError :message="form.errors.promo_percent" />
                </div>
            </div>
        </SettingsCard>

        <SettingsCard
            title="Paket member"
            description="Member membayar paket jam di muka dan memakainya dalam 1 bulan, di semua jam. Sisa jam hangus setelah masa berlaku."
        >
            <div class="grid gap-3">
                <div
                    v-for="(pack, i) in form.member_packages"
                    :key="i"
                    class="grid gap-3 rounded-lg border p-3 sm:grid-cols-3"
                    :data-test="`member-package-${i}`"
                >
                    <div class="grid gap-1.5">
                        <Label :for="`package_hours_${i}`">Jumlah jam</Label>
                        <Input
                            :id="`package_hours_${i}`"
                            v-model.number="pack.hours"
                            type="number"
                            min="1"
                            max="200"
                            required
                        />
                        <InputError
                            :message="
                                form.errors[`member_packages.${i}.hours`]
                            "
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label :for="`package_discount_${i}`"
                            >Diskon ditampilkan (%)</Label
                        >
                        <Input
                            :id="`package_discount_${i}`"
                            v-model.number="pack.discount_percent"
                            type="number"
                            min="0"
                            max="100"
                            required
                        />
                        <InputError
                            :message="
                                form.errors[
                                    `member_packages.${i}.discount_percent`
                                ]
                            "
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label :for="`package_price_${i}`"
                            >Harga paket (dibayar di muka)</Label
                        >
                        <MoneyInput
                            :id="`package_price_${i}`"
                            v-model="pack.price"
                        />
                        <InputError
                            :message="
                                form.errors[`member_packages.${i}.price`]
                            "
                        />
                    </div>
                </div>
                <InputError :message="form.errors.member_packages" />
            </div>
        </SettingsCard>

        <SettingsCard
            v-if="canRevenueRecognition"
            title="Pengakuan Omset Reservasi"
            description="Menentukan kapan & berapa omset booking dicatat di dashboard dan laporan."
        >
            <div class="grid gap-3 md:grid-cols-2">
                <label
                    v-for="opt in options('revenueRecognition')"
                    :key="opt.value"
                    class="flex cursor-pointer gap-3 rounded-lg border p-4 transition has-[:checked]:border-primary has-[:checked]:bg-accent"
                >
                    <input
                        v-model="form.revenue_recognition"
                        type="radio"
                        name="revenue_recognition"
                        :value="opt.value"
                        class="mt-1 accent-primary"
                    />
                    <span>
                        <span class="block font-semibold">{{ opt.label }}</span>
                        <span class="text-sm text-muted-foreground">
                            {{
                                opt.value === 'full'
                                    ? 'Total booking diakui di tanggal main, walau baru DP (sama seperti prototype).'
                                    : 'Hanya uang yang sudah dibayar yang diakui, di tanggal pembayaran.'
                            }}
                        </span>
                    </span>
                </label>
            </div>
            <p
                v-if="modeChanged"
                class="mt-3 flex items-center gap-2 text-sm text-warning-strong"
            >
                <TriangleAlert class="size-4" />
                Angka omset periode lalu akan dihitung ulang sesuai mode baru.
            </p>
        </SettingsCard>

        <div class="flex justify-end">
            <Button type="submit" :disabled="form.processing">
                Simpan pengaturan
            </Button>
        </div>

        <ConfirmDialog
            v-model:open="confirmOpen"
            title="Ganti mode pengakuan omset?"
            description="Semua reservasi akan diposting ulang ke keuangan dan angka omset periode lalu bisa berubah. Lanjutkan?"
            confirm-text="Ya, ganti mode"
            :processing="form.processing"
            @confirm="save"
        />
    </form>
</template>
