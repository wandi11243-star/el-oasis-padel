<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import MoneyInput from '@/components/app/MoneyInput.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { investment } from '@/routes/club-settings';
import SettingsCard from './SettingsCard.vue';
import type { ClubSettingsForm } from './types';

const props = defineProps<{ settings: ClubSettingsForm }>();

const form = useForm({
    investment_amount: (props.settings.investment_amount ?? 0) as number | null,
    operation_start_date: props.settings.operation_start_date ?? '',
    target_monthly_revenue: (props.settings.target_monthly_revenue ?? 0) as
        | number
        | null,
    target_monthly_profit: (props.settings.target_monthly_profit ?? 0) as
        | number
        | null,
});

function submit(): void {
    form.transform((d) => ({
        ...d,
        investment_amount: d.investment_amount ?? 0,
        target_monthly_revenue: d.target_monthly_revenue ?? 0,
        target_monthly_profit: d.target_monthly_profit ?? 0,
    })).put(investment().url, { preserveScroll: true });
}
</script>

<template>
    <form @submit.prevent="submit">
        <SettingsCard
            title="Investasi & Target (BEP / ROI)"
            description="Dipakai panel Break Even Point & ROI di dashboard investor."
        >
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-1.5">
                    <Label for="investment_amount"
                        >Total investasi awal / CAPEX</Label
                    >
                    <MoneyInput
                        id="investment_amount"
                        v-model="form.investment_amount"
                    />
                    <InputError :message="form.errors.investment_amount" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="operation_start_date"
                        >Tanggal mulai operasi</Label
                    >
                    <Input
                        id="operation_start_date"
                        v-model="form.operation_start_date"
                        type="date"
                    />
                    <InputError :message="form.errors.operation_start_date" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="target_monthly_revenue"
                        >Target omset / bulan</Label
                    >
                    <MoneyInput
                        id="target_monthly_revenue"
                        v-model="form.target_monthly_revenue"
                    />
                    <InputError :message="form.errors.target_monthly_revenue" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="target_monthly_profit"
                        >Target profit / bulan</Label
                    >
                    <MoneyInput
                        id="target_monthly_profit"
                        v-model="form.target_monthly_profit"
                    />
                    <InputError :message="form.errors.target_monthly_profit" />
                </div>
            </div>
            <div
                class="mt-5 flex justify-end rounded-lg bg-card p-3"
                :class="form.isDirty && 'sticky bottom-2 z-10 border shadow-md'"
            >
                <Button
                    type="submit"
                    :disabled="form.processing || !form.isDirty"
                >
                    Simpan investasi & target
                </Button>
            </div>
        </SettingsCard>
    </form>
</template>
