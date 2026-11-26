<script setup lang="ts">
import { ImagePlus, Trash2, Undo2 } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, useTemplateRef, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';

/** Pilih, ganti, atau hapus poster dengan pratinjau sebelum disimpan. */
const props = defineProps<{
    currentUrl: string | null;
    error?: string;
}>();
const file = defineModel<File | null>('file', { required: true });
const remove = defineModel<boolean>('remove', { required: true });

const MAX_BYTES = 2 * 1024 * 1024;
const input = useTemplateRef<HTMLInputElement>('input');
const tooBig = ref(false);
const picked = ref<string | null>(null);

function release(): void {
    if (picked.value) URL.revokeObjectURL(picked.value);
    picked.value = null;
}

watch(file, (value) => {
    release();
    if (value) picked.value = URL.createObjectURL(value);
    // Clearing the model must also clear the input, or the same file is ignored.
    else if (input.value) input.value.value = '';
});
watch(
    () => props.currentUrl,
    () => {
        tooBig.value = false;
    },
);
onBeforeUnmount(release);

const preview = computed(
    () => picked.value ?? (remove.value ? null : props.currentUrl),
);

function choose(event: Event): void {
    const chosen = (event.target as HTMLInputElement).files?.[0] ?? null;
    // The server checks again; this only saves a pointless upload.
    tooBig.value = !!chosen && chosen.size > MAX_BYTES;
    file.value = tooBig.value ? null : chosen;
    if (file.value) remove.value = false;
    if (tooBig.value && input.value) input.value.value = '';
}
</script>

<template>
    <fieldset class="grid gap-2 rounded-lg border p-3">
        <legend class="px-2 text-sm font-bold">Poster (opsional)</legend>
        <div class="flex flex-wrap items-start gap-3">
            <div
                class="grid aspect-[4/5] w-28 shrink-0 place-items-center overflow-hidden rounded-lg border bg-muted"
            >
                <img
                    v-if="preview"
                    :src="preview"
                    alt="Pratinjau poster"
                    class="size-full object-cover"
                    data-test="poster-preview"
                />
                <ImagePlus
                    v-else
                    class="size-8 text-muted-foreground"
                    aria-hidden="true"
                />
            </div>
            <div class="grid min-w-0 flex-1 basis-48 gap-2">
                <input
                    id="e_poster"
                    ref="input"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    aria-label="Unggah poster event"
                    class="w-full cursor-pointer text-sm file:mr-3 file:cursor-pointer file:rounded-md file:border file:bg-background file:px-3 file:py-1.5 file:text-sm file:font-medium"
                    @change="choose"
                />
                <p class="text-xs text-muted-foreground">
                    JPG, PNG, atau WebP, maksimal 2 MB. Paling pas ukuran 4:5
                    (misalnya 1080 × 1350).
                </p>
                <div class="flex flex-wrap gap-2">
                    <Button
                        v-if="file"
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="file = null"
                        ><Undo2 /> Batalkan pilihan</Button
                    >
                    <Button
                        v-else-if="currentUrl && !remove"
                        type="button"
                        variant="outline"
                        size="sm"
                        class="text-destructive"
                        @click="remove = true"
                        ><Trash2 /> Hapus poster</Button
                    >
                    <Button
                        v-else-if="remove"
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="remove = false"
                        ><Undo2 /> Batal hapus</Button
                    >
                </div>
                <p v-if="remove" class="text-xs text-destructive">
                    Poster dihapus saat event disimpan.
                </p>
                <p v-if="tooBig" role="alert" class="text-sm text-destructive">
                    Ukuran gambar lebih dari 2 MB. Pilih gambar yang lebih
                    kecil.
                </p>
                <InputError :message="error" />
            </div>
        </div>
    </fieldset>
</template>
