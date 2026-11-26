<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { CalendarX2, Plus, Trash2 } from '@lucide/vue';
import EmptyState from '@/components/app/EmptyState.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDate } from '@/lib/format';
import { destroy, store } from '@/routes/club-settings/holidays';
import SettingsCard from './SettingsCard.vue';
import type { HolidayRow } from './types';

defineProps<{ holidays: HolidayRow[] }>();

const form = useForm({ date: '', name: '' });

function add(): void {
    form.post(store().url, {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

function remove(id: number): void {
    router.delete(destroy(id).url, { preserveScroll: true });
}
</script>

<template>
    <SettingsCard
        title="Hari Libur"
        description="Tanggal di sini memakai harga weekend."
    >
        <form
            class="mb-4 flex flex-wrap items-start gap-3"
            @submit.prevent="add"
        >
            <div class="grid gap-1">
                <Input v-model="form.date" type="date" class="h-9 w-44" />
                <InputError :message="form.errors.date" />
            </div>
            <div class="grid gap-1">
                <Input
                    v-model="form.name"
                    placeholder="cth: Hari Kemerdekaan"
                    class="h-9 w-64"
                />
                <InputError :message="form.errors.name" />
            </div>
            <Button type="submit" variant="outline" :disabled="form.processing">
                <Plus /> Tambah
            </Button>
        </form>

        <div v-if="holidays.length" class="divide-y rounded-lg border">
            <div
                v-for="h in holidays"
                :key="h.id"
                class="flex items-center gap-3 px-3 py-2 text-sm"
            >
                <span class="w-32 font-semibold">{{ formatDate(h.date) }}</span>
                <span class="flex-1">{{ h.name }}</span>
                <Button
                    size="icon-sm"
                    variant="outline"
                    aria-label="Hapus hari libur"
                    @click="remove(h.id)"
                >
                    <Trash2 class="text-destructive" />
                </Button>
            </div>
        </div>
        <EmptyState
            v-else
            :icon="CalendarX2"
            title="Belum ada hari libur"
            description="Tambahkan tanggal merah agar otomatis memakai harga weekend."
        />
    </SettingsCard>
</template>
