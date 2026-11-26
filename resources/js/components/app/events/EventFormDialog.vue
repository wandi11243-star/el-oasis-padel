<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import MoneyInput from '@/components/app/MoneyInput.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useEnums } from '@/composables/useEnums';
import { store, update } from '@/routes/events';
import PosterField from './PosterField.vue';
import type { EventRow } from './types';

/** Form buat/ubah event, termasuk posternya. */
const open = defineModel<boolean>('open', { default: false });
const props = defineProps<{
    editing: EventRow | null;
    courts: { id: number; name: string }[];
}>();

const { options } = useEnums();
const form = useForm({
    court_ids: [] as number[],
    start_hour: null as number | null,
    end_hour: null as number | null,
    audience: 'general',
    name: '',
    type: 'tournament' as App.Enums.EventType,
    start_date: '',
    end_date: '',
    target_participants: 0,
    registration_fee: null as number | null,
    registered_count: 0,
    budget: null as number | null,
    actual_cost: null as number | null,
    sponsor: '',
    description: '',
    status: 'planned' as App.Enums.EventStatus,
    poster: null as File | null,
    remove_poster: false,
});

watch(open, (value) => {
    if (!value) return;

    const row = props.editing;
    form.clearErrors();
    Object.assign(form, {
        court_ids: [...(row?.court_ids ?? [])],
        start_hour: row?.start_hour ?? null,
        end_hour: row?.end_hour ?? null,
        audience: row?.audience ?? 'general',
        name: row?.name ?? '',
        type: row?.type ?? 'tournament',
        start_date: row?.start_date ?? '',
        end_date: row?.end_date ?? '',
        target_participants: row?.target_participants ?? 0,
        registration_fee: row?.registration_fee ?? null,
        registered_count: row?.registered_count ?? 0,
        budget: row?.budget ?? null,
        actual_cost: row?.actual_cost ?? null,
        sponsor: row?.sponsor ?? '',
        description: row?.description ?? '',
        status: row?.status ?? 'planned',
        poster: null,
        remove_poster: false,
    });
});

function submit(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    };
    const editing = props.editing;

    form.transform((data) => {
        const { poster, ...fields } = data;
        const payload = {
            ...fields,
            budget: data.budget ?? 0,
            actual_cost: data.actual_cost ?? 0,
            end_date: data.end_date || data.start_date,
        };

        if (!poster) return payload;

        // A file travels as form data, which silently drops an empty list; send
        // an empty value so unticked courts are really cleared. PHP only reads
        // uploads from POST, hence _method for updates.
        return {
            ...payload,
            poster,
            court_ids: payload.court_ids.length ? payload.court_ids : null,
            ...(editing ? { _method: 'put' } : {}),
        };
    });

    if (!editing) form.post(store().url, options);
    else if (form.poster) form.post(update(editing.id).url, options);
    else form.put(update(editing.id).url, options);
}

const selectClass =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-sm';
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
            <DialogHeader>
                <DialogTitle>{{
                    editing ? 'Ubah event' : 'Buat event'
                }}</DialogTitle>
            </DialogHeader>
            <form
                id="event-form"
                class="grid gap-3 sm:grid-cols-3"
                @submit.prevent="submit"
            >
                <div
                    v-if="Object.keys(form.errors).length"
                    role="alert"
                    class="rounded-lg border border-destructive/30 p-3 text-sm text-destructive sm:col-span-3"
                >
                    <p v-for="(message, field) in form.errors" :key="field">
                        {{ message }}
                    </p>
                </div>
                <PosterField
                    v-model:file="form.poster"
                    v-model:remove="form.remove_poster"
                    class="sm:col-span-3"
                    :current-url="editing?.poster_url ?? null"
                    :error="form.errors.poster"
                />
                <fieldset class="grid gap-3 rounded border p-3 sm:col-span-3">
                    <legend class="px-2 text-sm font-bold">
                        Peserta & blokir lapangan
                    </legend>
                    <label class="grid gap-1 text-sm"
                        >Peserta<select
                            v-model="form.audience"
                            class="rounded border bg-background p-2"
                        >
                            <option value="general">Umum / peserta luar</option>
                            <option value="academy">Murid Academy</option>
                        </select></label
                    ><label
                        v-for="c in courts"
                        :key="c.id"
                        class="flex gap-2 text-sm"
                        ><input
                            v-model="form.court_ids"
                            type="checkbox"
                            :value="c.id"
                        />{{ c.name }}</label
                    >
                    <div class="grid grid-cols-2 gap-3">
                        <label class="grid gap-1 text-sm"
                            >Jam mulai (0–23)<Input
                                :model-value="form.start_hour ?? ''"
                                @update:model-value="
                                    (v) =>
                                        (form.start_hour =
                                            v === '' ? null : Number(v))
                                "
                                type="number"
                                min="0"
                                max="23"
                                :required="!!form.court_ids.length" /></label
                        ><label class="grid gap-1 text-sm"
                            >Jam selesai (1–24)<Input
                                :model-value="form.end_hour ?? ''"
                                @update:model-value="
                                    (v) =>
                                        (form.end_hour =
                                            v === '' ? null : Number(v))
                                "
                                type="number"
                                min="1"
                                max="24"
                                :required="!!form.court_ids.length"
                        /></label>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Lapangan otomatis diblokir pada tanggal dan jam event.
                        Untuk kegiatan di luar klub, kosongkan pilihan lapangan.
                    </p>
                </fieldset>
                <div class="grid gap-1.5 sm:col-span-2">
                    <Label for="e_name">Nama event</Label>
                    <Input
                        id="e_name"
                        v-model="form.name"
                        placeholder="cth: El Oasis Open Tournament"
                    />
                    <InputError :message="form.errors.name" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="e_type">Jenis</Label>
                    <select
                        id="e_type"
                        v-model="form.type"
                        :class="selectClass"
                    >
                        <option
                            v-for="o in options('eventType')"
                            :key="o.value"
                            :value="o.value"
                        >
                            {{ o.label }}
                        </option>
                    </select>
                </div>
                <div class="grid gap-1.5">
                    <Label for="e_start">Tanggal mulai</Label>
                    <Input id="e_start" v-model="form.start_date" type="date" />
                    <InputError :message="form.errors.start_date" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="e_end">Tanggal selesai</Label>
                    <Input id="e_end" v-model="form.end_date" type="date" />
                    <InputError :message="form.errors.end_date" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="e_status">Status</Label>
                    <select
                        id="e_status"
                        v-model="form.status"
                        :class="selectClass"
                    >
                        <option
                            v-for="o in options('eventStatus')"
                            :key="o.value"
                            :value="o.value"
                        >
                            {{ o.label }}
                        </option>
                    </select>
                </div>
                <div class="grid gap-1.5">
                    <Label for="e_target">Target peserta</Label>
                    <Input
                        id="e_target"
                        v-model.number="form.target_participants"
                        type="number"
                        min="0"
                    />
                </div>
                <div class="grid gap-1.5">
                    <Label for="e_reg">Pendaftar saat ini</Label>
                    <Input
                        id="e_reg"
                        v-model.number="form.registered_count"
                        :disabled="!!editing?.academy_tournament_id"
                        type="number"
                        min="0"
                    />
                </div>
                <div class="grid gap-1.5">
                    <Label for="e_fee">Biaya pendaftaran</Label>
                    <MoneyInput id="e_fee" v-model="form.registration_fee" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="e_budget">Budget biaya</Label>
                    <MoneyInput id="e_budget" v-model="form.budget" />
                </div>

                <div class="grid gap-1.5">
                    <Label for="e_sponsor">Sponsor / partner</Label>
                    <Input id="e_sponsor" v-model="form.sponsor" />
                </div>
                <div class="grid gap-1.5 sm:col-span-3">
                    <Label for="e_desc">Deskripsi</Label>
                    <Textarea
                        id="e_desc"
                        v-model="form.description"
                        rows="2"
                        placeholder="Format pertandingan, hadiah, rundown…"
                    />
                </div>
            </form>
            <DialogFooter>
                <Button variant="outline" @click="open = false">Batal</Button>
                <Button
                    type="submit"
                    form="event-form"
                    :disabled="form.processing"
                    >Simpan event</Button
                >
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
