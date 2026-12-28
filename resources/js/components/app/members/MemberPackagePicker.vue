<script setup lang="ts">
import type { MemberPackage } from '@/components/app/club-settings/types';
import InputError from '@/components/InputError.vue';
import { formatRupiah } from '@/lib/format';

/** Pilih paket member jam dibayar di muka (BR-141). */
const model = defineModel<number | null>({ default: null });
defineProps<{ packages: MemberPackage[]; error?: string; name?: string }>();
</script>

<template>
    <fieldset class="grid gap-2">
        <legend class="mb-1.5 text-sm font-medium">Paket</legend>
        <div class="grid gap-2 sm:grid-cols-2">
            <label
                v-for="pack in packages"
                :key="pack.hours"
                class="flex cursor-pointer gap-3 rounded-lg border p-3 text-sm transition has-[:checked]:border-primary has-[:checked]:bg-primary/5"
                :data-test="`package-option-${pack.hours}`"
            >
                <input
                    v-model="model"
                    type="radio"
                    :name="name ?? 'package_hours'"
                    :value="pack.hours"
                    class="mt-1 accent-primary"
                />
                <span class="grid gap-0.5">
                    <span class="font-semibold">{{ pack.hours }} jam</span>
                    <span class="text-base font-bold">{{
                        formatRupiah(pack.price)
                    }}</span>
                    <span class="text-xs text-muted-foreground"
                        ><template v-if="pack.discount_percent"
                            >Diskon {{ pack.discount_percent }}% · </template
                        >berlaku 1 bulan, semua jam</span
                    >
                </span>
            </label>
        </div>
        <InputError :message="error" />
    </fieldset>
</template>
