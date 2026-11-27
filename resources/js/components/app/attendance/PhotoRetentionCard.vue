<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import SettingsCard from '@/components/app/club-settings/SettingsCard.vue';
import { Button } from '@/components/ui/button';
import { purge } from '@/routes/attendance/photos';

/** HRIS H5: hapus foto absen lama (docs/25 §11: simpan 6 bulan). */
const props = defineProps<{ counts?: Record<string, number> }>();
const months = ref(6);
const confirmOpen = ref(false);
const busy = ref(false);

function run(): void {
    busy.value = true;
    router.post(
        purge().url,
        { months: months.value },
        {
            preserveScroll: true,
            only: ['photoRetention'],
            onFinish: () => {
                busy.value = false;
                confirmOpen.value = false;
            },
        },
    );
}

const count = (): number => props.counts?.[String(months.value)] ?? 0;
</script>

<template>
    <SettingsCard
        title="Foto absen lama"
        description="Foto absen disimpan 6 bulan. Catatan jam, lokasi, dan status tetap disimpan sebagai dasar gaji."
    >
        <div class="flex flex-wrap items-center gap-3">
            <select
                v-model.number="months"
                class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                aria-label="Umur foto"
            >
                <option :value="6">Lebih lama dari 6 bulan</option>
                <option :value="12">Lebih lama dari 12 bulan</option>
                <option :value="24">Lebih lama dari 24 bulan</option>
            </select>
            <p class="text-sm text-muted-foreground">
                {{ counts ? `${count()} foto` : 'Menghitung…' }}
            </p>
            <Button
                variant="outline"
                class="text-destructive"
                :disabled="!count() || busy"
                @click="confirmOpen = true"
                >Hapus foto</Button
            >
        </div>
        <ConfirmDialog
            :open="confirmOpen"
            :title="`Hapus ${count()} foto absen?`"
            description="Foto yang dihapus tidak bisa dikembalikan. Catatan absen tidak ikut terhapus."
            confirm-text="Hapus foto"
            destructive
            :processing="busy"
            @update:open="(v) => !v && !busy && (confirmOpen = false)"
            @confirm="run"
        />
    </SettingsCard>
</template>
