<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch, reactive } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogDescription,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { action } from '@/routes/academy';
import type { Assessment, Workspace } from './types';
const open = defineModel<boolean>('open', { default: false });
const props = defineProps<{
    workspace: Workspace;
    assessment: Assessment | null;
}>();
const evaluationForm = reactive(
    useForm({
        student_id: null as number | null,
        class_id: null as number | null,
        stage: 'initial',
        date: '',
        scores: {} as Record<string, number>,
        tests: {} as Record<string, number>,
        notes: '',
        report: '',
        video_url: '',
    }),
);
const videoUrl = computed({
    get: () => evaluationForm.video_url,
    set: (value: string) => {
        evaluationForm.video_url = value;
    },
});
const isSaving = computed(() => evaluationForm.processing);
const classes = computed(() =>
    props.workspace.classes.filter((c) => c.can_teach),
);
const studentChoices = computed(() =>
    props.workspace.students.filter((s) =>
        props.workspace.enrollments.some(
            (e) =>
                e.student_id === s.id && e.class_id === evaluationForm.class_id,
        ),
    ),
);
watch(open, (value) => {
    if (!value) return;
    evaluationForm.reset();
    evaluationForm.clearErrors();
    evaluationForm.date = props.workspace.today;
    evaluationForm.class_id = classes.value[0]?.id ?? null;
    evaluationForm.scores = Object.fromEntries(
        Object.keys(props.workspace.aspects).map((key) => [key, 1]),
    );
    evaluationForm.tests = Object.fromEntries(
        Object.keys(props.workspace.tests).map((key) => [key, 0]),
    );
    if (props.assessment)
        Object.assign(evaluationForm, {
            ...props.assessment,
            scores: { ...props.assessment.scores },
            tests: { ...props.assessment.tests },
            notes: props.assessment.notes ?? '',
            video_url: props.assessment.video_url ?? '',
            date: props.assessment.date.slice(0, 10),
        });
});
function save(): void {
    evaluationForm.post(action('assessment').url, {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    });
}
</script>
<template>
    <Dialog v-model:open="open"
        ><DialogContent class="max-h-[90dvh] overflow-y-auto sm:max-w-2xl"
            ><DialogHeader
                ><DialogTitle>Evaluasi murid</DialogTitle
                ><DialogDescription
                    >Enam aspek dinilai 1–5. Tujuh tes dihitung dari 10 bola.
                    Kosongkan laporan untuk membuat draf dari hasil evaluasi di
                    server.</DialogDescription
                ></DialogHeader
            >
            <form class="grid gap-4" @submit.prevent="save">
                <div
                    v-if="Object.keys(evaluationForm.errors).length"
                    class="rounded-lg border border-destructive/30 p-3 text-sm text-destructive"
                    role="alert"
                >
                    <p
                        v-for="(message, key) in evaluationForm.errors"
                        :key="key"
                    >
                        {{ message }}
                    </p>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="grid gap-1.5">
                        <Label for="eval-class">Kelas</Label
                        ><select
                            id="eval-class"
                            v-model.number="evaluationForm.class_id"
                            required
                            class="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            <option
                                v-for="c in classes"
                                :key="c.id"
                                :value="c.id"
                            >
                                {{ c.name }}
                            </option>
                        </select>
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="eval-student">Murid</Label
                        ><select
                            id="eval-student"
                            v-model.number="evaluationForm.student_id"
                            required
                            class="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            <option :value="null">Pilih murid</option>
                            <option
                                v-for="s in studentChoices"
                                :key="s.id"
                                :value="s.id"
                            >
                                {{ s.name }}
                            </option>
                        </select>
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="eval-stage">Tahap</Label
                        ><select
                            id="eval-stage"
                            v-model="evaluationForm.stage"
                            class="h-9 rounded-md border bg-background px-3 text-sm"
                        >
                            <option value="initial">
                                Penilaian awal (minggu 1)
                            </option>
                            <option value="middle">
                                Evaluasi tengah (minggu 4)
                            </option>
                            <option value="final">
                                Evaluasi akhir (minggu 8)
                            </option>
                        </select>
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="eval-date">Tanggal</Label
                        ><Input
                            id="eval-date"
                            v-model="evaluationForm.date"
                            type="date"
                            :max="workspace.today"
                            required
                        />
                    </div>
                </div>
                <h3 class="font-bold">Aspek permainan</h3>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div
                        v-for="(label, key) in workspace.aspects"
                        :key="key"
                        class="grid gap-1.5"
                    >
                        <Label :for="`aspect-${key}`">{{ label }}</Label
                        ><Input
                            :id="`aspect-${key}`"
                            :model-value="evaluationForm.scores[key]"
                            @update:model-value="
                                (value) =>
                                    (evaluationForm.scores[key] = Number(value))
                            "
                            type="number"
                            min="1"
                            max="5"
                            step="0.5"
                            required
                        />
                        <p class="text-xs text-muted-foreground">
                            {{ workspace.settings?.rubric[key]?.a3 }}
                        </p>
                    </div>
                </div>
                <h3 class="font-bold">Tes 10 bola</h3>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div
                        v-for="(label, key) in workspace.tests"
                        :key="key"
                        class="grid gap-1.5"
                    >
                        <Label :for="`test-${key}`">{{ label }}</Label
                        ><Input
                            :id="`test-${key}`"
                            :model-value="evaluationForm.tests[key]"
                            @update:model-value="
                                (value) =>
                                    (evaluationForm.tests[key] = Number(value))
                            "
                            type="number"
                            min="0"
                            max="10"
                            required
                        />
                    </div>
                </div>
                <div class="grid gap-1.5">
                    <Label for="eval-report">Laporan perkembangan</Label
                    ><Textarea
                        id="eval-report"
                        v-model="evaluationForm.report"
                        placeholder="Kosongkan untuk draf otomatis dari server"
                        rows="3"
                    />
                </div>
                <div class="grid gap-1.5">
                    <Label for="eval-notes">Catatan coach</Label
                    ><Textarea
                        id="eval-notes"
                        v-model="evaluationForm.notes"
                        rows="2"
                    />
                </div>
                <div class="grid gap-1.5">
                    <Label for="eval-video">Tautan video (opsional)</Label
                    ><Input
                        id="eval-video"
                        v-model="videoUrl"
                        type="url"
                        placeholder="https://…"
                    />
                    <p class="text-xs text-muted-foreground">
                        Hanya dapat disimpan bila murid menyetujui video.
                    </p>
                </div>
                <Button :disabled="isSaving" class="bg-brand-gradient"
                    >Simpan evaluasi</Button
                >
            </form>
        </DialogContent></Dialog
    >
</template>
