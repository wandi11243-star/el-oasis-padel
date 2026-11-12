<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { onMounted, onUnmounted, reactive } from 'vue';
import PageHeader from '@/components/app/PageHeader.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { MONTHS_ID } from '@/lib/format';
import { index, excel, pdf } from '@/routes/reports';

const props = defineProps<{
    filters: { from: string; to: string };
    canExport: boolean;
    pdfDefaults: { month: number; year: number };
    sheets: string[];
    errors: Record<string, string>;
    exports: {
        id: number;
        from: string;
        to: string;
        status: string;
        sheets: string[];
        downloadUrl: string | null;
    }[];
}>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'Laporan', href: index() }] },
});
const filters = reactive({ ...props.filters });
const pdfFilters = reactive({ ...props.pdfDefaults });
const labels: Record<string, string> = {
    queued: 'Menunggu antrean',
    processing: 'Sedang disiapkan',
    ready: 'Siap diunduh',
    failed: 'Gagal — silakan buat ulang',
};
function applyFilters(): void {
    router.get(index.url(), filters, { preserveScroll: true });
}
let stopPolling: (() => void) | undefined;
onMounted(() => {
    stopPolling = router.poll(5000, { only: ['exports'] }).stop;
});
onUnmounted(() => stopPolling?.());
</script>

<template>
    <Head title="Laporan" />
    <div class="p-4 md:p-6">
        <PageHeader
            title="Laporan"
            description="Unduh rincian Excel atau ringkasan PDF bulanan."
        />
        <form
            class="mb-6 flex flex-wrap items-end gap-4 rounded-xl border bg-card p-5"
            @submit.prevent="applyFilters"
        >
            <div class="space-y-2">
                <Label for="report-from">Dari tanggal</Label
                ><Input
                    id="report-from"
                    v-model="filters.from"
                    type="date"
                    required
                /><InputError :message="errors.from" />
            </div>
            <div class="space-y-2">
                <Label for="report-to">Sampai tanggal</Label
                ><Input
                    id="report-to"
                    v-model="filters.to"
                    type="date"
                    required
                /><InputError :message="errors.to" />
            </div>
            <Button type="submit" variant="outline">Terapkan</Button>
            <Button v-if="canExport" as-child
                ><a :href="excel.url({ query: filters })"
                    >Siapkan Excel</a
                ></Button
            >
        </form>
        <form
            :action="pdf.url()"
            method="get"
            class="mb-6 rounded-xl border bg-card p-5"
        >
            <h2 class="font-semibold">PDF Laporan Bulanan</h2>
            <p class="mt-2 text-sm text-muted-foreground">
                Ringkasan KPI dan kategori mengikuti bulan pilihan. BEP/ROI
                memakai seluruh buku besar saat cetak. PDF langsung diunduh.
            </p>
            <div class="mt-4 flex flex-wrap items-end gap-4">
                <div class="space-y-2">
                    <Label for="pdf-month">Bulan</Label>
                    <select
                        id="pdf-month"
                        v-model="pdfFilters.month"
                        name="month"
                        class="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        <option
                            v-for="(month, i) in MONTHS_ID"
                            :key="month"
                            :value="i + 1"
                        >
                            {{ month }}
                        </option>
                    </select>
                    <InputError :message="errors.month" />
                </div>
                <div class="space-y-2">
                    <Label for="pdf-year">Tahun</Label>
                    <Input
                        id="pdf-year"
                        v-model="pdfFilters.year"
                        name="year"
                        type="number"
                        min="2000"
                        max="2100"
                        required
                        class="w-28"
                    />
                    <InputError :message="errors.year" />
                </div>
                <Button v-if="canExport" type="submit">Unduh PDF</Button>
            </div>
        </form>
        <div class="mb-6 rounded-xl border bg-card p-5">
            <h2 class="font-semibold">Isi laporan sesuai izin Anda</h2>
            <p class="mt-2 text-sm text-muted-foreground">
                {{ sheets.join(' · ') }}
            </p>
            <p class="mt-3 text-sm text-muted-foreground">
                Tanggal awal dan akhir termasuk dalam laporan. Event, promo, dan
                member dicakup bila periodenya beririsan. Karyawan dicakup bila
                sudah mulai bekerja pada akhir rentang. Data master memakai
                nilai saat ekspor; pendapatan dan pengeluaran mengikuti buku
                besar. Ringkasan bulanan hanya menghitung bagian bulan dalam
                rentang pilihan.
            </p>
            <p class="mt-2 text-sm text-muted-foreground">
                Laporan sedang disiapkan setelah Anda menekan Siapkan Excel.
                Setelah siap, tautan unduh akan muncul di bawah.
            </p>
        </div>
        <div class="rounded-xl border bg-card p-5">
            <h2 class="mb-4 font-semibold">Laporan Anda</h2>
            <p v-if="!exports.length" class="text-sm text-muted-foreground">
                Belum ada laporan. Pilih rentang tanggal lalu siapkan Excel.
            </p>
            <ul class="divide-y">
                <li
                    v-for="report in exports"
                    :key="report.id"
                    class="flex flex-wrap items-center justify-between gap-3 py-4"
                >
                    <div>
                        <p class="font-medium">
                            {{ report.from }} — {{ report.to }}
                        </p>
                        <p class="text-sm text-muted-foreground">
                            {{ labels[report.status] }} ·
                            {{ report.sheets.length }} sheet
                        </p>
                    </div>
                    <Button
                        v-if="canExport && report.downloadUrl"
                        as-child
                        variant="outline"
                        ><a :href="report.downloadUrl">Unduh Excel</a></Button
                    >
                </li>
            </ul>
        </div>
    </div>
</template>
