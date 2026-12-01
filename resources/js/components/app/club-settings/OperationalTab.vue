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
    default_member_fee: props.settings.default_member_fee as number | null,
    member_free_plays: props.settings.member_free_plays,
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
        default_member_fee: data.default_member_fee ?? 0,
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
                <div class="grid gap-1.5">
                    <Label for="default_member_fee"
                        >Biaya membership default / bulan</Label
                    >
                    <MoneyInput
                        id="default_member_fee"
                        v-model="form.default_member_fee"
                    />
                    <InputError :message="form.errors.default_member_fee" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="member_free_plays"
                        >Main gratis member / bulan</Label
                    >
                    <Input
                        id="member_free_plays"
                        v-model.number="form.member_free_plays"
                        type="number"
                        min="0"
                        max="100"
                        required
                    />
                    <p class="text-xs text-muted-foreground">
                        Jumlah booking dengan sewa lapangan gratis per bulan
                        membership. Isi 0 bila tidak ada.
                    </p>
                    <InputError :message="form.errors.member_free_plays" />
                </div>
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
