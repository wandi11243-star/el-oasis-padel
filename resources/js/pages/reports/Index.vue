<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Download, FileSpreadsheet, FileText, Layers } from '@lucide/vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import { onMounted, onUnmounted, reactive } from 'vue';
import PageHeader from '@/components/app/PageHeader.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDate, MONTHS_ID } from '@/lib/format';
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
const statuses: Record<string, { label: string; color: App.Enums.BadgeColor }> =
    {
        queued: { label: 'Menunggu antrean', color: 'muted' },
        processing: { label: 'Sedang disiapkan', color: 'info' },
        ready: { label: 'Siap diunduh', color: 'success' },
        failed: { label: 'Gagal', color: 'danger' },
    };

function statusFor(status: string) {
    return statuses[status] ?? { label: status, color: 'muted' as const };
}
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
    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <PageHeader
            title="Laporan"
            description="Unduh rincian Excel atau ringkasan PDF bulanan."
        />
        <div class="grid gap-4 xl:grid-cols-2">
            <form
                class="flex min-w-0 flex-col gap-4 rounded-xl border bg-card p-4 md:p-5"
                @submit.prevent="applyFilters"
            >
                <header class="flex items-start gap-3">
                    <span
                        class="grid size-10 shrink-0 place-items-center rounded-lg bg-success-soft text-success-strong"
                        ><FileSpreadsheet class="size-5" aria-hidden="true"
                    /></span>
                    <div>
                        <h2 class="font-semibold">Excel rincian</h2>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Data operasional dan keuangan per sheet untuk
                            rentang tanggal pilihan.
                        </p>
                    </div>
                </header>
                <div class="flex flex-wrap items-start gap-3">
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
                </div>
                <div class="mt-auto flex flex-wrap gap-2">
                    <Button type="submit" variant="outline">Terapkan</Button>
                    <Button v-if="canExport" as-child
                        ><a :href="excel.url({ query: filters })"
                            >Siapkan Excel</a
                        ></Button
                    >
                </div>
            </form>
            <form
                :action="pdf.url()"
                method="get"
                class="flex min-w-0 flex-col gap-4 rounded-xl border bg-card p-4 md:p-5"
            >
                <header class="flex items-start gap-3">
                    <span
                        class="grid size-10 shrink-0 place-items-center rounded-lg bg-info-soft text-info"
                        ><FileText class="size-5" aria-hidden="true"
                    /></span>
                    <div>
                        <h2 class="font-semibold">PDF ringkasan bulanan</h2>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Ringkasan KPI dan kategori bulan pilihan. BEP/ROI,
                            jika tersedia, memakai seluruh buku besar saat
                            cetak.
                        </p>
                    </div>
                </header>
                <div class="flex flex-wrap items-start gap-3">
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
                </div>
                <Button
                    v-if="canExport"
                    type="submit"
                    class="mt-auto self-start"
                    ><Download /> Unduh PDF</Button
                >
            </form>
        </div>
        <section class="rounded-xl border bg-card p-4 md:p-5">
            <h2 class="font-semibold">Isi laporan sesuai izin Anda</h2>
            <ul class="mt-3 flex flex-wrap gap-2">
                <li
                    v-for="sheet in sheets"
                    :key="sheet"
                    class="inline-flex items-center gap-1.5 rounded-full bg-muted px-3 py-1 text-sm"
                >
                    <Layers class="size-3.5 text-info" aria-hidden="true" />{{
                        sheet
                    }}
                </li>
            </ul>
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
        </section>
        <section class="rounded-xl border bg-card p-4 md:p-5">
            <h2 class="mb-2 font-semibold">Laporan Anda</h2>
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
                            {{ formatDate(report.from) }} –
                            {{ formatDate(report.to) }}
                        </p>
                        <div
                            class="mt-1 flex flex-wrap items-center gap-2 text-sm text-muted-foreground"
                        >
                            <StatusBadge v-bind="statusFor(report.status)" />
                            <span>{{ report.sheets.length }} sheet</span>
                            <span v-if="report.status === 'failed'"
                                >Siapkan ulang Excel untuk mencoba lagi.</span
                            >
                        </div>
                    </div>
                    <Button
                        v-if="canExport && report.downloadUrl"
                        as-child
                        variant="outline"
                        ><a :href="report.downloadUrl"
                            ><Download /> Unduh Excel</a
                        ></Button
                    >
                </li>
            </ul>
        </section>
    </div>
</template>
