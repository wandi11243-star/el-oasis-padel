<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import CustomerCombobox from '@/components/app/CustomerCombobox.vue';
import MoneyInput from '@/components/app/MoneyInput.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { store as addCommunity } from '@/routes/communities';
import { customerSearch, store as addPersonal } from '@/routes/members';

type Kind = 'personal' | 'community';
const props = defineProps<{
    kinds: Kind[];
    preferred: string;
    monthlyFee: number | null;
}>();
const open = ref(false);
const kind = ref<Kind>('personal');
const personal = useForm({
    customer_id: null as number | null,
    customer_name: '',
    customer_phone: '',
    monthly_fee: props.monthlyFee,
    start_date: '',
    end_date: '',
    record_first_payment: false,
    return_to_list: true,
});
const community = useForm({
    name: '',
    city: '',
    phone: '',
    instagram: '',
    tiktok: '',
    reclub_url: '',
    status: 'prospek',
    return_to_list: true,
});
const form = computed(() => (kind.value === 'personal' ? personal : community));

function show(): void {
    kind.value =
        props.kinds.find((option) => option === props.preferred) ??
        props.kinds[0] ??
        'personal';
    personal.resetAndClearErrors();
    community.resetAndClearErrors();
    open.value = true;
}

function save(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    };
    if (kind.value === 'personal') personal.post(addPersonal().url, options);
    else community.post(addCommunity().url, options);
}
</script>

<template>
    <Button v-if="kinds.length" @click="show"><Plus /> Tambah member</Button>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[90vh] overflow-y-auto">
            <DialogHeader>
                <DialogTitle>Tambah member</DialogTitle>
                <DialogDescription
                    >Pilih kategori lalu isi informasi dasar.</DialogDescription
                >
            </DialogHeader>
            <form class="grid gap-4" @submit.prevent="save">
                <fieldset class="space-y-2">
                    <legend class="text-sm font-medium">Kategori</legend>
                    <div class="flex flex-wrap gap-2">
                        <label
                            v-for="option in kinds"
                            :key="option"
                            class="flex cursor-pointer items-center gap-2 rounded-md border px-3 py-2 text-sm"
                            :class="
                                kind === option
                                    ? 'border-primary bg-primary/10'
                                    : ''
                            "
                        >
                            <input
                                v-model="kind"
                                type="radio"
                                name="member-kind"
                                :value="option"
                                :disabled="form.processing"
                            />
                            {{
                                option === 'personal' ? 'Personal' : 'Komunitas'
                            }}
                        </label>
                    </div>
                </fieldset>
                <template v-if="kind === 'personal'">
                    <div class="grid gap-1.5">
                        <label for="add-member-name" class="text-sm font-medium"
                            >Nama pemain</label
                        >
                        <CustomerCombobox
                            id="add-member-name"
                            v-model:customer-id="personal.customer_id"
                            v-model:name="personal.customer_name"
                            v-model:phone="personal.customer_phone"
                            :search-url="customerSearch().url"
                            placeholder="Cari pelanggan atau ketik nama baru"
                        />
                    </div>
                    <label class="grid gap-1.5 text-sm"
                        >Nomor HP (opsional)<Input
                            v-model="personal.customer_phone"
                            type="tel"
                            :disabled="personal.customer_id !== null"
                    /></label>
                    <details
                        :open="
                            personal.errors.monthly_fee ||
                            personal.errors.start_date ||
                            personal.errors.end_date
                                ? true
                                : undefined
                        "
                        class="rounded-md border p-3 text-sm"
                    >
                        <summary class="disclosure-button font-medium">
                            Atur biaya membership dan masa berlaku
                        </summary>
                        <div class="mt-3 grid gap-3">
                            <label class="grid gap-1.5"
                                >Biaya membership per bulan<MoneyInput
                                    v-model="personal.monthly_fee"
                            /></label>
                            <label class="grid gap-1.5"
                                >Tanggal mulai<Input
                                    v-model="personal.start_date"
                                    type="date"
                            /></label>
                            <label class="grid gap-1.5"
                                >Aktif sampai<Input
                                    v-model="personal.end_date"
                                    type="date"
                            /></label>
                            <label class="flex items-start gap-2"
                                ><input
                                    v-model="personal.record_first_payment"
                                    type="checkbox"
                                    class="mt-0.5"
                                />
                                Catat pembayaran membership pertama</label
                            >
                        </div>
                    </details>
                    <p class="text-xs text-muted-foreground">
                        Secara bawaan, membership mulai hari ini dan berlaku
                        satu bulan.
                    </p>
                </template>
                <template v-else>
                    <label class="grid gap-1.5 text-sm"
                        >Nama komunitas<Input
                            v-model="community.name"
                            maxlength="120"
                            required
                    /></label>
                    <label class="grid gap-1.5 text-sm"
                        >Asal kota<Input
                            v-model="community.city"
                            required
                            maxlength="100"
                    /></label>
                    <label class="grid gap-1.5 text-sm"
                        >Nomor telepon / WhatsApp (opsional)<Input
                            v-model="community.phone"
                            type="tel"
                            inputmode="tel"
                            maxlength="30"
                            placeholder="08xx"
                    /></label>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="grid gap-1.5 text-sm"
                            >Instagram (opsional)<Input
                                v-model="community.instagram"
                                maxlength="100"
                                placeholder="@namaakun atau tautan"
                        /></label>
                        <label class="grid gap-1.5 text-sm"
                            >TikTok (opsional)<Input
                                v-model="community.tiktok"
                                maxlength="100"
                                placeholder="@namaakun atau tautan"
                        /></label>
                    </div>
                    <label class="grid gap-1.5 text-sm">
                        Tautan Reclub (opsional)
                        <Input
                            v-model="community.reclub_url"
                            type="url"
                            maxlength="500"
                            placeholder="https://…"
                        />
                    </label>
                    <p class="text-xs text-muted-foreground">
                        Pengurus dan anggota bisa ditambahkan setelah komunitas
                        dibuat.
                    </p>
                </template>
                <InputError
                    v-for="(message, key) in form.errors"
                    :key="key"
                    :message="message"
                />
                <div class="flex justify-end gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                        >Batal</Button
                    >
                    <Button type="submit" :disabled="form.processing"
                        >Simpan
                        {{
                            kind === 'personal' ? 'member' : 'komunitas'
                        }}</Button
                    >
                </div>
            </form>
        </DialogContent>
    </Dialog>
</template>
