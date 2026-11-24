<script setup lang="ts">
import { onClickOutside, useDebounceFn } from '@vueuse/core';
import { UserCheck } from '@lucide/vue';
import { ref, useTemplateRef } from 'vue';
import { Input } from '@/components/ui/input';
import { search } from '@/routes/customers';

/**
 * Cari pelanggan (nama / no. HP) atau ketik nama baru (F1-05).
 * Memilih pelanggan → customer_id terisi; mengetik ulang → customer_id dikosongkan.
 */
type Customer = {
    id: number;
    name: string;
    phone: string | null;
    reservations_count: number;
};

const customerId = defineModel<number | null>('customerId', { default: null });
const name = defineModel<string>('name', { default: '' });
const phone = defineModel<string>('phone', { default: '' });

const props = defineProps<{
    id?: string;
    disabled?: boolean;
    searchUrl?: string;
    placeholder?: string;
}>();

const results = ref<Customer[]>([]);
const open = ref(false);
const root = useTemplateRef<HTMLElement>('root');
onClickOutside(root, () => (open.value = false));

const lookup = useDebounceFn(async (term: string) => {
    if (term.trim().length < 2) {
        results.value = [];

        return;
    }

    const url = props.searchUrl
        ? `${props.searchUrl}?${new URLSearchParams({ q: term })}`
        : search({ query: { q: term } }).url;
    const res = await fetch(url, {
        headers: { Accept: 'application/json' },
    });
    results.value = res.ok ? ((await res.json()) as Customer[]) : [];
    open.value = results.value.length > 0;
}, 250);

function onType(value: string | number): void {
    name.value = String(value);
    customerId.value = null;
    void lookup(String(value));
}

function pick(c: Customer): void {
    customerId.value = c.id;
    name.value = c.name;
    phone.value = c.phone ?? '';
    open.value = false;
}
</script>

<template>
    <div ref="root" class="relative">
        <div class="relative">
            <Input
                :id="id"
                :model-value="name"
                :placeholder="placeholder ?? 'Nama pemesan'"
                autocomplete="off"
                :disabled="disabled"
                :class="customerId ? 'pr-9' : ''"
                @update:model-value="onType"
                @focus="open = results.length > 0"
            />
            <UserCheck
                v-if="customerId"
                class="absolute top-1/2 right-3 size-4 -translate-y-1/2 text-success"
                aria-label="Pelanggan terdaftar"
            />
        </div>
        <ul
            v-if="open"
            class="absolute z-50 mt-1 max-h-60 w-full overflow-auto rounded-md border bg-popover p-1 shadow-lg"
        >
            <li v-for="c in results" :key="c.id">
                <button
                    type="button"
                    class="flex w-full items-center justify-between gap-2 rounded px-2 py-1.5 text-left text-sm hover:bg-accent"
                    @click="pick(c)"
                >
                    <span>
                        <span class="font-medium">{{ c.name }}</span>
                        <span
                            v-if="c.phone"
                            class="ml-2 text-muted-foreground"
                            >{{ c.phone }}</span
                        >
                    </span>
                    <span class="text-xs text-muted-foreground"
                        >{{ c.reservations_count }} booking</span
                    >
                </button>
            </li>
        </ul>
    </div>
</template>
