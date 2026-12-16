<script setup lang="ts">
import { watch, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import MoneyInput from './MoneyInput.vue';
import { formatRupiah, formatDate } from '@/lib/format';
import { update, recordFinance, reconcileFinance } from '@/routes/events';
export type EventOperationsRow = {
    id: number;
    name: string;
    court_ids: number[];
    start_hour: number | null;
    end_hour: number | null;
    audience: string;
    visibility: App.Enums.EventVisibility;
    legacy_posted: boolean;
    received_amount: number;
    spent_amount: number;
    finance_entries: {
        id: number;
        type: string;
        date: string;
        amount: number;
        description: string;
        method: string;
    }[];
};
const selected = defineModel<EventOperationsRow | null>({ default: null });
const props = defineProps<{
    courts: { id: number; name: string }[];
    canManage: boolean;
    canPost: boolean;
}>();
const tab = ref('schedule');
const schedule = useForm({
    court_ids: [] as number[],
    start_hour: null as number | null,
    end_hour: null as number | null,
    audience: 'general',
});
const receipt = useForm({
    type: 'income',
    amount: null as number | null,
    date: new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' }),
    description: '',
    method: 'transfer',
    token: crypto.randomUUID(),
});
const reconcile = useForm({
    opening_income: null as number | null,
    opening_expense: null as number | null,
    date: receipt.date,
    confirmed: false,
});
watch(selected, (e) => {
    if (!e) return;
    tab.value = props.canManage ? 'schedule' : 'finance';
    schedule.clearErrors();
    receipt.reset();
    receipt.token = crypto.randomUUID();
    reconcile.reset();
    schedule.court_ids = [...e.court_ids];
    schedule.start_hour = e.start_hour;
    schedule.end_hour = e.end_hour;
    schedule.audience = e.audience;
});
function saveSchedule() {
    if (!selected.value) return;
    schedule
        .transform((d) => ({ ...selected.value, ...d }))
        .put(update(selected.value.id).url, {
            preserveScroll: true,
            onSuccess: () => (selected.value = null),
        });
}
function saveReceipt() {
    if (!selected.value) return;
    receipt.post(recordFinance(selected.value.id).url, {
        preserveScroll: true,
        onSuccess: () => (selected.value = null),
    });
}
function saveReconcile() {
    if (!selected.value) return;
    reconcile.post(reconcileFinance(selected.value.id).url, {
        preserveScroll: true,
        onSuccess: () => (selected.value = null),
    });
}
</script>
<template>
    <Dialog
        :open="!!selected"
        @update:open="
            (v) => {
                if (!v) selected = null;
            }
        "
        ><DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-2xl"
            ><DialogHeader
                ><DialogTitle
                    >{{ selected?.name }} — Jadwal & keuangan</DialogTitle
                ></DialogHeader
            >
            <div class="flex gap-2">
                <Button
                    v-if="canManage"
                    variant="outline"
                    @click="tab = 'schedule'"
                    >Lapangan</Button
                ><Button
                    v-if="canPost"
                    variant="outline"
                    @click="tab = 'finance'"
                    >Keuangan aktual</Button
                >
            </div>
            <form
                v-if="tab === 'schedule' && canManage"
                class="grid gap-4"
                @submit.prevent="saveSchedule"
            >
                <p class="text-sm text-muted-foreground">
                    Lapangan yang dipilih otomatis diblokir selama jam ini pada
                    setiap tanggal event. Kosongkan pilihan untuk kegiatan yang
                    tidak memakai lapangan.
                </p>
                <p
                    v-for="(message, key) in schedule.errors"
                    :key="key"
                    role="alert"
                    class="text-sm text-destructive"
                >
                    {{ message }}
                </p>
                <label
                    v-if="selected?.visibility === 'public'"
                    class="grid gap-2 text-sm"
                    >Peserta event<select
                        v-model="schedule.audience"
                        class="rounded border bg-background p-2"
                    >
                        <option value="general">Umum / peserta luar</option>
                        <option value="academy">Khusus murid Academy</option>
                    </select></label
                >
                <label
                    v-for="court in courts"
                    :key="court.id"
                    class="flex gap-2 text-sm"
                    ><input
                        v-model="schedule.court_ids"
                        type="checkbox"
                        :value="court.id"
                    />{{ court.name }}</label
                >
                <div class="grid grid-cols-2 gap-3">
                    <label class="grid gap-2 text-sm"
                        >Jam mulai (0–23)<Input
                            :model-value="schedule.start_hour ?? ''"
                            @update:model-value="
                                (v) =>
                                    (schedule.start_hour =
                                        v === '' ? null : Number(v))
                            "
                            type="number"
                            min="0"
                            max="23"
                            :required="!!schedule.court_ids.length" /></label
                    ><label class="grid gap-2 text-sm"
                        >Jam selesai (1–24)<Input
                            :model-value="schedule.end_hour ?? ''"
                            @update:model-value="
                                (v) =>
                                    (schedule.end_hour =
                                        v === '' ? null : Number(v))
                            "
                            type="number"
                            min="1"
                            max="24"
                            :required="!!schedule.court_ids.length"
                    /></label>
                </div>
                <Button :disabled="schedule.processing"
                    >Simpan & sinkronkan lapangan</Button
                >
            </form>
            <section
                v-if="tab === 'finance' && canPost && selected"
                class="grid gap-4"
            >
                <p class="text-sm">
                    Uang diterima:
                    <b>{{ formatRupiah(selected.received_amount) }}</b> · Biaya
                    aktual: <b>{{ formatRupiah(selected.spent_amount) }}</b>
                </p>
                <form
                    v-if="selected.legacy_posted"
                    class="grid gap-3 rounded border p-4"
                    @submit.prevent="saveReconcile"
                >
                    <p class="text-sm">
                        Posting estimasi lama masih tersimpan. Masukkan total
                        aktual yang sudah diverifikasi untuk menggantinya.
                        Riwayat koreksi disimpan di log aktivitas.
                    </p>
                    <p
                        v-for="(message, key) in reconcile.errors"
                        :key="key"
                        role="alert"
                        class="text-sm text-destructive"
                    >
                        {{ message }}
                    </p>
                    <label class="grid gap-2 text-sm"
                        >Total uang yang benar-benar diterima<MoneyInput
                            v-model="reconcile.opening_income" /></label
                    ><label class="grid gap-2 text-sm"
                        >Total biaya yang benar-benar dibayar<MoneyInput
                            v-model="reconcile.opening_expense" /></label
                    ><Input
                        v-model="reconcile.date"
                        type="date"
                        required
                        aria-label="Tanggal rekonsiliasi"
                    /><label class="flex gap-2 text-sm"
                        ><input
                            v-model="reconcile.confirmed"
                            type="checkbox"
                            required
                        />Saya sudah memverifikasi saldo aktual dan menyetujui
                        penggantian posting estimasi lama.</label
                    ><Button :disabled="reconcile.processing"
                        >Rekonsiliasi saldo aktual</Button
                    >
                </form>
                <form v-else class="grid gap-3" @submit.prevent="saveReceipt">
                    <p
                        v-for="(message, key) in receipt.errors"
                        :key="key"
                        role="alert"
                        class="text-sm text-destructive"
                    >
                        {{ message }}
                    </p>
                    <label class="grid gap-2 text-sm"
                        >Jenis<select
                            v-model="receipt.type"
                            class="rounded border bg-background p-2"
                        >
                            <option value="income">
                                Penerimaan pembayaran
                            </option>
                            <option value="expense">Biaya dibayar</option>
                        </select></label
                    ><label class="grid gap-2 text-sm"
                        >Nama peserta / keterangan<Input
                            v-model="receipt.description"
                            required
                            maxlength="255"
                            placeholder="Contoh: pembayaran pendaftaran Andi" /></label
                    ><label class="grid gap-2 text-sm"
                        >Nominal aktual<MoneyInput
                            v-model="receipt.amount" /></label
                    ><Input
                        v-model="receipt.date"
                        type="date"
                        aria-label="Tanggal transaksi"
                        required
                    /><select
                        v-model="receipt.method"
                        class="rounded border bg-background p-2"
                        aria-label="Metode pembayaran"
                    >
                        <option value="transfer">Transfer</option>
                        <option value="cash">Tunai</option>
                        <option value="qris">QRIS</option>
                        <option value="card">Kartu</option>
                        <option value="other">Lainnya</option></select
                    ><Button :disabled="receipt.processing"
                        >Catat transaksi aktual</Button
                    >
                </form>
                <article
                    v-for="entry in selected.finance_entries"
                    :key="entry.id"
                    class="rounded border p-3 text-sm"
                >
                    <b
                        >{{
                            entry.type === 'income' ? 'Penerimaan' : 'Biaya'
                        }}
                        — {{ formatRupiah(entry.amount) }}</b
                    >
                    <p>
                        {{ entry.description }} · {{ formatDate(entry.date) }} ·
                        {{ entry.method }}
                    </p>
                </article>
            </section></DialogContent
        ></Dialog
    >
</template>
