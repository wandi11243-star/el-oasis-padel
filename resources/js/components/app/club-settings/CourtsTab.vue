<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from '@lucide/vue';
import { reactive, ref, watch } from 'vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Switch } from '@/components/ui/switch';
import { Label } from '@/components/ui/label';
import { formatDate, formatHour } from '@/lib/format';
import type { CourtBlockRow } from '@/types/court-block';
import {
    store as storeBlock,
    destroy as destroyBlock,
} from '@/routes/club-settings/court-blocks';
import { destroy, store, update } from '@/routes/club-settings/courts';
import SettingsCard from './SettingsCard.vue';
import type { CourtRow } from './types';

const props = defineProps<{ courts: CourtRow[]; blocks: CourtBlockRow[] }>();

// Salinan yang bisa diedit per baris (type null → '' agar bisa diketik).
type EditableCourt = Omit<CourtRow, 'type'> & { type: string };
const rows = reactive<Record<number, EditableCourt>>({});
watch(
    () => props.courts,
    (courts) => {
        for (const key of Object.keys(rows)) {
            delete rows[Number(key)];
        }

        for (const c of courts) {
            rows[c.id] = { ...c, type: c.type ?? '' };
        }
    },
    { immediate: true },
);

const errors = ref<Record<string, string>>({});

function save(id: number): void {
    const row = rows[id];
    router.put(
        update(id).url,
        { name: row.name, type: row.type, is_active: row.is_active },
        {
            preserveScroll: true,
            onError: (e) => (errors.value = e),
            onSuccess: () => (errors.value = {}),
        },
    );
}

const deleting = ref<CourtRow | null>(null);

function confirmDelete(): void {
    if (!deleting.value) {
        return;
    }

    router.delete(destroy(deleting.value.id).url, {
        preserveScroll: true,
        onError: (e) => (errors.value = e),
        onFinish: () => (deleting.value = null),
    });
}

const add = useForm({ name: '', type: 'indoor', is_active: true });

function addCourt(): void {
    add.post(store().url, {
        preserveScroll: true,
        onSuccess: () => add.reset(),
    });
}

const blockForm = useForm({
    court_id: props.courts[0]?.id ?? (null as number | null),
    date: '',
    start_hour: 6,
    end_hour: 7,
    reason: '',
});
const deletingBlock = ref<CourtBlockRow | null>(null);
const deleteBlockForm = useForm({});
const startHours = Array.from({ length: 24 }, (_, hour) => hour);
const endHours = Array.from({ length: 24 }, (_, hour) => hour + 1);

function addBlock(): void {
    blockForm.post(storeBlock().url, {
        preserveScroll: true,
        onSuccess: () => {
            blockForm.reset('reason');
            blockForm.clearErrors();
        },
    });
}

function removeBlock(): void {
    if (!deletingBlock.value || deleteBlockForm.processing) return;
    deleteBlockForm.delete(destroyBlock(deletingBlock.value.id).url, {
        preserveScroll: true,
        onFinish: () => (deletingBlock.value = null),
    });
}
</script>

<template>
    <SettingsCard
        title="Lapangan"
        description="Lapangan nonaktif tidak tampil di jadwal dan tidak dihitung di okupansi."
    >
        <div class="divide-y rounded-lg border">
            <div
                v-for="court in courts"
                :key="court.id"
                class="flex flex-wrap items-center gap-3 p-3"
            >
                <Input
                    v-model="rows[court.id].name"
                    class="h-9 w-40"
                    aria-label="Nama lapangan"
                />
                <Input
                    v-model="rows[court.id].type"
                    class="h-9 w-32"
                    placeholder="indoor / outdoor"
                    aria-label="Tipe"
                />
                <label class="flex items-center gap-2 text-sm">
                    <Switch v-model="rows[court.id].is_active" />
                    <StatusBadge
                        :label="rows[court.id].is_active ? 'Aktif' : 'Nonaktif'"
                        :color="rows[court.id].is_active ? 'success' : 'danger'"
                    />
                </label>
                <div class="ml-auto flex gap-2">
                    <Button size="sm" variant="outline" @click="save(court.id)">
                        Simpan
                    </Button>
                    <Button
                        size="icon-sm"
                        variant="outline"
                        aria-label="Hapus lapangan"
                        @click="deleting = court"
                    >
                        <Trash2 class="text-destructive" />
                    </Button>
                </div>
            </div>
        </div>
        <InputError class="mt-2" :message="errors.name ?? errors.court" />

        <form
            class="mt-4 flex flex-wrap items-end gap-3"
            @submit.prevent="addCourt"
        >
            <div class="grid gap-1">
                <Input
                    v-model="add.name"
                    placeholder="Lapangan 4"
                    class="h-9 w-40"
                />
                <InputError :message="add.errors.name" />
            </div>
            <Input
                v-model="add.type"
                placeholder="indoor / outdoor"
                class="h-9 w-32"
            />
            <Button type="submit" variant="outline" :disabled="add.processing">
                <Plus /> Tambah lapangan
            </Button>
        </form>

        <ConfirmDialog
            :open="deleting !== null"
            :title="`Hapus ${deleting?.name}?`"
            description="Lapangan yang sudah punya riwayat reservasi atau blokir tidak bisa dihapus — nonaktifkan saja."
            confirm-text="Hapus"
            destructive
            @update:open="(v) => !v && (deleting = null)"
            @confirm="confirmDelete"
        />
    </SettingsCard>
    <SettingsCard
        title="Blokir lapangan"
        description="Blokir untuk perawatan atau kegiatan klub. Jam yang bertumpuk dengan booking aktif atau blokir lain akan ditolak."
    >
        <form
            class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4"
            @submit.prevent="addBlock"
        >
            <div class="grid gap-1.5">
                <Label for="block_court">Lapangan</Label>
                <select
                    id="block_court"
                    v-model.number="blockForm.court_id"
                    class="h-9 rounded-md border bg-background px-3 text-sm"
                >
                    <option
                        v-for="court in courts"
                        :key="court.id"
                        :value="court.id"
                    >
                        {{ court.name
                        }}{{ court.is_active ? '' : ' (Nonaktif)' }}
                    </option>
                </select>
                <InputError :message="blockForm.errors.court_id" />
            </div>
            <div class="grid gap-1.5">
                <Label for="block_date">Tanggal</Label
                ><Input
                    id="block_date"
                    v-model="blockForm.date"
                    type="date"
                /><InputError :message="blockForm.errors.date" />
            </div>
            <div class="grid gap-1.5">
                <Label for="block_start">Jam mulai</Label>
                <select
                    id="block_start"
                    v-model.number="blockForm.start_hour"
                    class="h-9 rounded-md border bg-background px-3 text-sm"
                >
                    <option
                        v-for="hour in startHours"
                        :key="hour"
                        :value="hour"
                    >
                        {{ formatHour(hour) }}
                    </option>
                </select>
                <InputError :message="blockForm.errors.start_hour" />
            </div>
            <div class="grid gap-1.5">
                <Label for="block_end">Jam selesai</Label>
                <select
                    id="block_end"
                    v-model.number="blockForm.end_hour"
                    class="h-9 rounded-md border bg-background px-3 text-sm"
                >
                    <option v-for="hour in endHours" :key="hour" :value="hour">
                        {{ formatHour(hour) }}
                    </option>
                </select>
                <InputError :message="blockForm.errors.end_hour" />
            </div>
            <div class="grid gap-1.5 sm:col-span-2 lg:col-span-3">
                <Label for="block_reason">Alasan blokir</Label
                ><Input
                    id="block_reason"
                    v-model="blockForm.reason"
                    placeholder="Contoh: Perawatan rumput lapangan"
                /><InputError :message="blockForm.errors.reason" />
            </div>
            <Button
                class="self-end"
                :disabled="blockForm.processing || courts.length === 0"
                >Blokir lapangan</Button
            >
        </form>
        <div class="mt-4 divide-y rounded-lg border">
            <div
                v-for="block in blocks"
                :key="block.id"
                class="flex flex-wrap items-center gap-3 p-3 text-sm"
            >
                <div class="min-w-0 flex-1">
                    <b>{{
                        courts.find((court) => court.id === block.court_id)
                            ?.name
                    }}</b>
                    · {{ formatDate(block.date) }} ·
                    {{ formatHour(block.start_hour) }}–{{
                        formatHour(block.end_hour)
                    }}
                    <p class="break-words text-muted-foreground">
                        {{ block.reason }}
                    </p>
                </div>
                <Button
                    variant="outline"
                    size="sm"
                    @click="deletingBlock = block"
                    >Hapus blokir</Button
                >
            </div>
            <p
                v-if="blocks.length === 0"
                class="p-4 text-sm text-muted-foreground"
            >
                Belum ada blokir lapangan.
            </p>
        </div>
        <ConfirmDialog
            :open="deletingBlock !== null"
            title="Hapus blokir lapangan?"
            :description="
                deletingBlock
                    ? `${formatDate(deletingBlock.date)} · ${formatHour(deletingBlock.start_hour)}–${formatHour(deletingBlock.end_hour)} · ${deletingBlock.reason}. Jam ini akan tersedia kembali.`
                    : ''
            "
            confirm-text="Hapus blokir"
            destructive
            :processing="deleteBlockForm.processing"
            @update:open="(value) => !value && (deletingBlock = null)"
            @confirm="removeBlock"
        />
    </SettingsCard>
</template>
