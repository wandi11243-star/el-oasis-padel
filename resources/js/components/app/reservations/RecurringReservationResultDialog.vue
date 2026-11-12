<script setup lang="ts">
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { formatDate, formatRupiah } from '@/lib/format';

const result = defineModel<App.Data.RecurringReservationResult | null>(
    'result',
    { default: null },
);
</script>

<template>
    <Dialog
        :open="result !== null"
        @update:open="(value) => !value && (result = null)"
    >
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
            <DialogHeader
                ><DialogTitle>Hasil booking berulang</DialogTitle></DialogHeader
            >
            <template v-if="result">
                <p class="text-sm font-semibold">
                    {{ result.created.length }} booking dibuat ·
                    {{ result.skipped.length }} tanggal dilewati
                </p>
                <section v-if="result.created.length" class="grid gap-2">
                    <h3 class="text-sm font-bold text-success-strong">
                        Berhasil dibuat
                    </h3>
                    <div
                        v-for="booking in result.created"
                        :key="booking.id"
                        class="rounded-lg border p-3 text-sm"
                    >
                        <b
                            >{{ formatDate(booking.date) }} ·
                            {{ booking.code }}</b
                        >
                        <p>
                            Lapangan/raket
                            {{ formatRupiah(booking.total_amount) }} · dibayar
                            {{ formatRupiah(booking.paid_amount) }}
                        </p>
                    </div>
                </section>
                <section v-if="result.skipped.length" class="grid gap-2">
                    <h3 class="text-sm font-bold text-warning-strong">
                        Tanggal dilewati
                    </h3>
                    <div
                        v-for="skipped in result.skipped"
                        :key="skipped.date"
                        class="rounded-lg border border-warning/30 bg-warning-soft p-3 text-sm"
                    >
                        <b>{{ formatDate(skipped.date) }}</b>
                        <p>{{ skipped.reason }}</p>
                    </div>
                </section>
                <p
                    v-if="result.created.length > 1"
                    class="text-sm text-muted-foreground"
                >
                    Pembayaran awal hanya dicatat pada booking pertama yang
                    berhasil dibuat. Booking berikutnya dibayar melalui menu
                    Bayar.
                </p>
            </template>
            <div class="flex justify-end">
                <Button @click="result = null">Tutup</Button>
            </div>
        </DialogContent>
    </Dialog>
</template>
