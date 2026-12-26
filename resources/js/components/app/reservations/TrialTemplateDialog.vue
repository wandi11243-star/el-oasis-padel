<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { RotateCcw } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { trialMessage } from '@/routes/club-settings';
import {
    renderTrialMessage,
    sampleTrialValues,
    TRIAL_PLACEHOLDERS,
} from './trial-message';

/** Ubah template WhatsApp follow-up trial (BR-140). */
const open = defineModel<boolean>('open', { default: false });
const props = defineProps<{
    template: string;
    defaultTemplate: string;
    clubName: string;
}>();

const form = useForm({ trial_follow_up_message: props.template });
const field = ref<InstanceType<typeof Textarea> | null>(null);

watch(open, (isOpen) => {
    if (!isOpen) return;
    form.clearErrors();
    form.defaults({ trial_follow_up_message: props.template });
    form.reset();
});

const preview = computed(() =>
    renderTrialMessage(
        form.trial_follow_up_message,
        sampleTrialValues(props.clubName),
    ),
);

function insert(token: string): void {
    const el = (field.value?.$el ?? null) as HTMLTextAreaElement | null;
    const text = form.trial_follow_up_message;
    const start = el?.selectionStart ?? text.length;
    const end = el?.selectionEnd ?? text.length;
    form.trial_follow_up_message =
        text.slice(0, start) + token + text.slice(end);
    requestAnimationFrame(() => {
        el?.focus();
        el?.setSelectionRange(start + token.length, start + token.length);
    });
}

function submit(): void {
    form.put(trialMessage().url, {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-2xl">
            <DialogHeader>
                <DialogTitle>Template pesan follow-up trial</DialogTitle>
                <DialogDescription>
                    Dipakai untuk semua pemain trial. Kata dalam kurung kurawal
                    otomatis diganti data booking masing-masing.
                </DialogDescription>
            </DialogHeader>

            <form class="grid gap-4" @submit.prevent="submit">
                <div class="grid gap-1.5">
                    <Label for="trial_follow_up_message">Isi pesan</Label>
                    <Textarea
                        id="trial_follow_up_message"
                        ref="field"
                        v-model="form.trial_follow_up_message"
                        rows="7"
                        maxlength="1500"
                    />
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="text-xs text-muted-foreground"
                            >Sisipkan:</span
                        >
                        <Button
                            v-for="item in TRIAL_PLACEHOLDERS"
                            :key="item.token"
                            type="button"
                            variant="outline"
                            size="sm"
                            class="h-7 px-2 text-xs"
                            :title="item.label"
                            @click="insert(item.token)"
                            >{{ item.token }}</Button
                        >
                    </div>
                    <InputError
                        :message="form.errors.trial_follow_up_message"
                    />
                </div>

                <div class="grid gap-1.5">
                    <p class="text-sm font-medium">Contoh hasil</p>
                    <p
                        class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm whitespace-pre-line text-emerald-950 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-50"
                        data-test="trial-template-preview"
                    >
                        {{ preview || 'Pesan masih kosong.' }}
                    </p>
                </div>

                <DialogFooter class="gap-2 sm:justify-between">
                    <Button
                        type="button"
                        variant="ghost"
                        :disabled="
                            form.trial_follow_up_message === defaultTemplate
                        "
                        @click="form.trial_follow_up_message = defaultTemplate"
                        ><RotateCcw /> Pakai teks bawaan</Button
                    >
                    <div class="flex gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            @click="open = false"
                            >Batal</Button
                        >
                        <Button type="submit" :disabled="form.processing"
                            >Simpan template</Button
                        >
                    </div>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
