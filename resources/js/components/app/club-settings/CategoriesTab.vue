<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Lock, Plus, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { destroy, store, update } from '@/routes/club-settings/categories';
import SettingsCard from './SettingsCard.vue';
import type { CategoryRow } from './types';

const props = defineProps<{ categories: CategoryRow[] }>();

const groups = computed(() => [
    {
        type: 'income' as const,
        label: 'Pendapatan',
        items: props.categories.filter((c) => c.type === 'income'),
    },
    {
        type: 'expense' as const,
        label: 'Pengeluaran',
        items: props.categories.filter((c) => c.type === 'expense'),
    },
]);

const names = ref<Record<number, string>>(
    Object.fromEntries(props.categories.map((c) => [c.id, c.name])),
);
const errors = ref<Record<string, string>>({});

function rename(c: CategoryRow): void {
    router.put(
        update(c.id).url,
        { name: names.value[c.id] },
        { preserveScroll: true, onError: (e) => (errors.value = e) },
    );
}

function remove(c: CategoryRow): void {
    router.delete(destroy(c.id).url, {
        preserveScroll: true,
        onError: (e) => (errors.value = e),
    });
}

const form = useForm<{ name: string; type: App.Enums.TransactionType }>({
    name: '',
    type: 'expense',
});

function add(): void {
    form.post(store().url, {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('name');
            names.value = Object.fromEntries(
                props.categories.map((c) => [c.id, c.name]),
            );
        },
    });
}
</script>

<template>
    <SettingsCard
        title="Kategori Transaksi"
        description="Kategori bertanda gembok dipakai pencatatan otomatis dan tidak bisa dihapus."
    >
        <div class="grid gap-6 md:grid-cols-2">
            <div v-for="g in groups" :key="g.type">
                <h3 class="mb-2 text-sm font-semibold">{{ g.label }}</h3>
                <div class="divide-y rounded-lg border">
                    <div
                        v-for="c in g.items"
                        :key="c.id"
                        class="flex items-center gap-2 px-3 py-1.5"
                    >
                        <Lock
                            v-if="c.is_system"
                            class="size-3.5 shrink-0 text-muted-foreground"
                            aria-label="Kategori sistem"
                        />
                        <Input
                            v-model="names[c.id]"
                            class="h-8 flex-1"
                            :disabled="c.is_system"
                            @keydown.enter.prevent="rename(c)"
                            @blur="names[c.id] !== c.name && rename(c)"
                        />
                        <span
                            class="w-10 text-right text-xs text-muted-foreground"
                            :title="`${c.transactions_count} transaksi`"
                            >{{ c.transactions_count }}</span
                        >
                        <Button
                            size="icon-sm"
                            variant="outline"
                            aria-label="Hapus kategori"
                            :disabled="c.is_system || c.transactions_count > 0"
                            @click="remove(c)"
                        >
                            <Trash2 class="text-destructive" />
                        </Button>
                    </div>
                </div>
            </div>
        </div>
        <InputError class="mt-2" :message="errors.name ?? errors.category" />

        <form
            class="mt-4 flex flex-wrap items-start gap-3"
            @submit.prevent="add"
        >
            <div class="grid gap-1">
                <Input
                    v-model="form.name"
                    placeholder="Nama kategori baru"
                    class="h-9 w-56"
                />
                <InputError :message="form.errors.name" />
            </div>
            <select
                v-model="form.type"
                class="h-9 rounded-md border border-input bg-background px-3 text-sm"
            >
                <option value="income">Pendapatan</option>
                <option value="expense">Pengeluaran</option>
            </select>
            <Button type="submit" variant="outline" :disabled="form.processing">
                <Plus /> Tambah kategori
            </Button>
        </form>
    </SettingsCard>
</template>
