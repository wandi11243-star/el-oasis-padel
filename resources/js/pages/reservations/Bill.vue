<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { formatDate, formatHour, formatRupiah } from '@/lib/format';

type BillSection = {
    title: string;
    lines: { label: string; amount: number }[];
    total: number;
};
const props = defineProps<{
    bill: {
        code: string;
        customer_name: string;
        date: string;
        court_name: string;
        start_hour: number;
        end_hour: number;
        cancelled: boolean;
        court_paid: number;
        court_remaining: number;
        has_coaching: boolean;
        combined: BillSection[];
        separate: BillSection[];
    };
}>();
const mode = ref<'combined' | 'separate'>('combined');
const sections = computed(() =>
    props.bill.has_coaching && mode.value === 'combined'
        ? props.bill.combined
        : props.bill.separate,
);
function printBill() {
    window.print();
}
</script>

<template>
    <Head :title="`Bil ${bill.code}`" />
    <main class="bill-page">
        <div class="toolbar">
            <label v-if="bill.has_coaching">
                Tampilan bil
                <select v-model="mode" class="ml-2 rounded border p-2">
                    <option value="combined">Gabung</option>
                    <option value="separate">Pisah</option>
                </select>
            </label>
            <Button @click="printBill">Cetak / Simpan PDF</Button>
            <p>
                Pilih “Simpan sebagai PDF” pada tujuan printer untuk mengunduh
                PDF.
            </p>
            <p>
                Bil memakai data tersimpan. Simpan perubahan booking sebelum
                mencetak.
            </p>
        </div>
        <article
            v-for="(section, index) in sections"
            :key="section.title"
            class="bill-sheet"
        >
            <header>
                <strong class="brand">EL OASIS PADEL</strong>
                <h1>Bil · {{ section.title }}</h1>
                <p>
                    {{ bill.code
                    }}<template v-if="sections.length > 1">
                        · {{ index + 1 }}/{{ sections.length }}</template
                    >
                </p>
            </header>
            <p v-if="bill.cancelled" class="cancelled">
                BOOKING DIBATALKAN — bil ini bukan tagihan aktif.
            </p>
            <div class="details">
                <p>
                    Tamu: <strong>{{ bill.customer_name }}</strong>
                </p>
                <p>
                    {{ formatDate(bill.date) }} ·
                    {{ formatHour(bill.start_hour) }}–{{
                        formatHour(bill.end_hour)
                    }}
                </p>
                <p>{{ bill.court_name }}</p>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Rincian</th>
                        <th>Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="line in section.lines" :key="line.label">
                        <td>{{ line.label }}</td>
                        <td>{{ formatRupiah(line.amount) }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <th>Total bil</th>
                        <th>{{ formatRupiah(section.total) }}</th>
                    </tr>
                </tfoot>
            </table>
            <div v-if="index === 0" class="payment">
                <p>
                    Pembayaran lapangan/raket:
                    {{ formatRupiah(bill.court_paid) }}
                </p>
                <p>
                    Sisa lapangan/raket:
                    {{ formatRupiah(bill.court_remaining) }}
                </p>
            </div>
            <footer>
                <p v-if="bill.has_coaching">
                    Pembayaran lapangan/raket dan coaching dicatat terpisah.
                    Pembayaran lapangan/raket tidak melunasi coaching.
                </p>
                <p>
                    Bil ini adalah rincian biaya, bukan bukti pelunasan
                    coaching.
                </p>
            </footer>
        </article>
    </main>
</template>

<style scoped>
.bill-page {
    min-height: 100vh;
    padding: 24px;
    background: #f1f5f4;
    color: #172b27;
}
.toolbar,
.bill-sheet {
    max-width: 780px;
    margin: 0 auto 24px;
    padding: 28px;
    background: white;
    border: 1px solid #dce5e2;
    border-radius: 12px;
}
.toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: center;
}
.toolbar p {
    width: 100%;
    font-size: 12px;
}
.brand {
    color: #14664f;
    letter-spacing: 3px;
    font-size: 20px;
}
h1 {
    font-size: 20px;
    font-weight: 700;
    margin-top: 12px;
}
.details,
.payment {
    margin: 24px 0;
}
table {
    width: 100%;
    border-collapse: collapse;
}
th,
td {
    padding: 12px 0;
    text-align: left;
    border-bottom: 1px solid #dce5e2;
}
th:last-child,
td:last-child {
    text-align: right;
    white-space: nowrap;
}
tfoot {
    font-size: 18px;
}
footer {
    margin-top: 24px;
    font-size: 12px;
}
.cancelled {
    margin-top: 16px;
    font-weight: 700;
    color: #b91c1c;
}
@media (max-width: 480px) {
    .bill-page {
        padding: 12px;
    }
    .toolbar,
    .bill-sheet {
        padding: 16px;
    }
}
@media print {
    @page {
        margin: 15mm;
    }
    .toolbar {
        display: none;
    }
    .bill-page {
        padding: 0;
        background: white;
    }
    .bill-sheet {
        max-width: none;
        border: 0;
        padding: 0;
        margin: 0;
        border-radius: 0;
        break-after: page;
    }
    .bill-sheet:last-child {
        break-after: auto;
    }
}
</style>
