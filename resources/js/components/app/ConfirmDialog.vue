<script setup lang="ts">
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { buttonVariants } from '@/components/ui/button';

/**
 * Dialog konfirmasi generik (hapus, batal, posting keuangan).
 * Pakai: <ConfirmDialog v-model:open="open" title="…" destructive @confirm="…" />
 */
const open = defineModel<boolean>('open', { default: false });

withDefaults(
    defineProps<{
        title: string;
        description?: string;
        confirmText?: string;
        cancelText?: string;
        destructive?: boolean;
        processing?: boolean;
    }>(),
    {
        description: undefined,
        confirmText: 'Ya, lanjutkan',
        cancelText: 'Batal',
        destructive: false,
        processing: false,
    },
);

const emit = defineEmits<{ confirm: [] }>();
</script>

<template>
    <AlertDialog v-model:open="open">
        <AlertDialogContent>
            <AlertDialogHeader>
                <AlertDialogTitle>{{ title }}</AlertDialogTitle>
                <AlertDialogDescription v-if="description || $slots.default">
                    {{ description }}
                    <slot />
                </AlertDialogDescription>
            </AlertDialogHeader>
            <AlertDialogFooter>
                <AlertDialogCancel :disabled="processing">{{
                    cancelText
                }}</AlertDialogCancel>
                <!--
                    .capture is required: this button also closes the dialog, and
                    pages clear the record being confirmed when it closes. Without
                    it the close runs first and the action receives nothing.
                -->
                <AlertDialogAction
                    :class="
                        buttonVariants({
                            variant: destructive ? 'destructive' : 'default',
                        })
                    "
                    :disabled="processing"
                    @click.capture="emit('confirm')"
                >
                    {{ confirmText }}
                </AlertDialogAction>
            </AlertDialogFooter>
        </AlertDialogContent>
    </AlertDialog>
</template>
