<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    ClipboardList,
    Copy,
    Lock,
    Pencil,
    Plus,
    RotateCcw,
    ShieldCheck,
    Trash2,
    Users,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { destroy, index, reset, store, update } from '@/routes/roles';

type RoleRow = {
    id: number;
    name: string;
    label: string;
    description: string | null;
    is_system: boolean;
    is_owner: boolean;
    users_count: number;
    permissions: string[];
};
type Group = {
    key: string;
    label: string;
    permissions: { name: string; label: string }[];
};

const props = defineProps<{ roles: RoleRow[]; groups: Group[] }>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Peran & Izin', href: index() }] },
});

const groupCounts = computed(() =>
    Object.fromEntries(
        props.roles.map((role) => {
            const permissions = new Set(role.permissions);
            return [
                role.id,
                props.groups
                    .map((group) => ({
                        key: group.key,
                        label: group.label,
                        count: group.permissions.filter((permission) =>
                            permissions.has(permission.name),
                        ).length,
                    }))
                    .filter((group) => group.count > 0),
            ];
        }),
    ),
);
const totalPermissions = computed(() =>
    props.groups.reduce((s, g) => s + g.permissions.length, 0),
);

// ---------- Editor ----------
const open = ref(false);
const editing = ref<RoleRow | null>(null);
const form = useForm({
    label: '',
    description: '',
    permissions: [] as string[],
});
const readOnly = computed(() => !!editing.value?.is_owner);

function openEditor(role: RoleRow | null, duplicate = false): void {
    editing.value = duplicate ? null : role;
    form.clearErrors();
    form.label = role
        ? duplicate
            ? `${role.label} (salinan)`
            : role.label
        : '';
    form.description = role?.description ?? '';
    form.permissions = role ? [...role.permissions] : [];
    open.value = true;
}

const has = (p: string) => form.permissions.includes(p);

function togglePermission(p: string): void {
    form.permissions = has(p)
        ? form.permissions.filter((x) => x !== p)
        : [...form.permissions, p];
}

function groupState(g: Group): 'all' | 'some' | 'none' {
    const n = g.permissions.filter((p) => has(p.name)).length;

    return n === 0 ? 'none' : n === g.permissions.length ? 'all' : 'some';
}

function toggleGroup(g: Group): void {
    const names = g.permissions.map((p) => p.name);
    form.permissions =
        groupState(g) === 'all'
            ? form.permissions.filter((p) => !names.includes(p))
            : [...new Set([...form.permissions, ...names])];
}

function submit(): void {
    const opts = {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    };

    if (editing.value) {
        form.put(update(editing.value.id).url, opts);
    } else {
        form.post(store().url, opts);
    }
}

// ---------- Reset / hapus ----------
const confirm = ref<{ type: 'reset' | 'delete'; role: RoleRow } | null>(null);
const error = ref<string | null>(null);

function runConfirm(): void {
    if (!confirm.value) {
        return;
    }

    const { type, role } = confirm.value;
    const opts = {
        preserveScroll: true,
        onError: (e: Record<string, string>) => (error.value = e.role ?? null),
        onSuccess: () => (error.value = null),
        onFinish: () => (confirm.value = null),
    };

    if (type === 'reset') {
        router.post(reset(role.id).url, {}, opts);
    } else {
        router.delete(destroy(role.id).url, opts);
    }
}
</script>

<template>
    <Head title="Peran & Izin" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <PageHeader
            title="Peran & Izin"
            description="Atur apa yang boleh dilakukan tiap peran. Peran baru langsung berlaku tanpa ubah aplikasi."
        >
            <Button class="bg-brand-gradient" @click="openEditor(null)">
                <Plus /> Peran baru
            </Button>
        </PageHeader>

        <p v-if="error" class="text-sm text-destructive">{{ error }}</p>

        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            <article
                v-for="role in roles"
                :key="role.id"
                class="flex flex-col gap-3 rounded-xl bg-card p-5 shadow-sm"
            >
                <div class="flex items-start gap-2">
                    <div class="flex-1">
                        <h2 class="flex items-center gap-2 font-bold">
                            {{ role.label }}
                            <Lock
                                v-if="role.is_owner"
                                class="size-3.5 text-muted-foreground"
                            />
                        </h2>
                        <p class="text-sm text-muted-foreground">
                            {{ role.description ?? '—' }}
                        </p>
                    </div>
                    <StatusBadge
                        v-if="role.is_system"
                        label="Sistem"
                        color="muted"
                    />
                </div>
                <div class="flex gap-4 text-sm">
                    <span class="inline-flex items-center gap-1"
                        ><Users class="size-4 text-info" /><b>{{
                            role.users_count
                        }}</b>
                        user</span
                    >
                    <span class="inline-flex items-center gap-1"
                        ><ShieldCheck class="size-4 text-info" /><b>{{
                            role.permissions.length
                        }}</b>
                        / {{ totalPermissions }} izin</span
                    >
                </div>
                <ul
                    v-if="groupCounts[role.id]?.length"
                    class="flex flex-wrap gap-1.5"
                >
                    <li
                        v-for="group in groupCounts[role.id]"
                        :key="group.key"
                        class="rounded-full bg-muted px-2 py-1 text-xs"
                    >
                        {{ group.label }} · {{ group.count }}
                    </li>
                </ul>
                <div class="mt-auto flex flex-wrap gap-1.5">
                    <Button
                        size="sm"
                        variant="outline"
                        @click="openEditor(role)"
                    >
                        <Pencil /> {{ role.is_owner ? 'Lihat' : 'Atur izin' }}
                    </Button>
                    <Button
                        size="sm"
                        variant="outline"
                        @click="openEditor(role, true)"
                    >
                        <Copy /> Duplikat
                    </Button>
                    <Button
                        v-if="role.is_system && !role.is_owner"
                        size="sm"
                        variant="outline"
                        @click="confirm = { type: 'reset', role }"
                    >
                        <RotateCcw /> Default
                    </Button>
                    <Button
                        v-if="!role.is_system"
                        size="sm"
                        variant="outline"
                        class="text-destructive"
                        :disabled="role.users_count > 0"
                        :title="
                            role.users_count > 0
                                ? 'Masih dipakai user'
                                : 'Hapus peran'
                        "
                        @click="confirm = { type: 'delete', role }"
                    >
                        <Trash2 /> Hapus
                    </Button>
                </div>
            </article>
        </div>

        <Sheet v-model:open="open">
            <SheetContent class="w-full overflow-y-auto sm:max-w-2xl">
                <SheetHeader>
                    <SheetTitle>{{
                        editing ? `Izin peran ${editing.label}` : 'Peran baru'
                    }}</SheetTitle>
                    <SheetDescription>
                        {{
                            readOnly
                                ? 'Owner selalu punya semua akses dan tidak bisa diubah.'
                                : 'Centang izin per modul. Perubahan berlaku segera untuk semua user di peran ini.'
                        }}
                    </SheetDescription>
                </SheetHeader>

                <form class="grid gap-4 px-4 pb-6" @submit.prevent="submit">
                    <fieldset
                        :disabled="readOnly"
                        class="grid gap-3 sm:grid-cols-2"
                    >
                        <div class="grid gap-1.5">
                            <Label for="r_label">Nama peran</Label>
                            <Input
                                id="r_label"
                                v-model="form.label"
                                placeholder="cth: Akuntan"
                            />
                            <InputError :message="form.errors.label" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="r_desc">Deskripsi</Label>
                            <Input id="r_desc" v-model="form.description" />
                        </div>
                    </fieldset>

                    <div class="grid gap-3">
                        <section
                            v-for="g in groups"
                            :key="g.key"
                            class="rounded-lg border p-3"
                        >
                            <label
                                class="mb-2 flex items-center gap-2 text-sm font-bold"
                            >
                                <input
                                    type="checkbox"
                                    class="accent-primary"
                                    :checked="groupState(g) === 'all'"
                                    :indeterminate="groupState(g) === 'some'"
                                    :disabled="readOnly"
                                    @change="toggleGroup(g)"
                                />
                                <ClipboardList
                                    class="size-4 text-info"
                                    aria-hidden="true"
                                />{{ g.label }}
                            </label>
                            <div class="grid gap-1.5 pl-6 sm:grid-cols-2">
                                <label
                                    v-for="p in g.permissions"
                                    :key="p.name"
                                    class="flex items-start gap-2 text-sm"
                                >
                                    <input
                                        type="checkbox"
                                        class="mt-0.5 accent-primary"
                                        :checked="has(p.name)"
                                        :disabled="readOnly"
                                        @change="togglePermission(p.name)"
                                    />
                                    <span>{{ p.label }}</span>
                                </label>
                            </div>
                        </section>
                    </div>
                    <InputError :message="form.errors.permissions" />

                    <div v-if="!readOnly" class="flex justify-end gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            @click="open = false"
                            >Batal</Button
                        >
                        <Button
                            type="submit"
                            class="bg-brand-gradient"
                            :disabled="form.processing"
                        >
                            Simpan peran
                        </Button>
                    </div>
                </form>
            </SheetContent>
        </Sheet>

        <ConfirmDialog
            :open="confirm !== null"
            :title="
                confirm?.type === 'reset'
                    ? `Kembalikan izin ${confirm.role.label} ke default?`
                    : `Hapus peran ${confirm?.role.label}?`
            "
            :confirm-text="confirm?.type === 'reset' ? 'Kembalikan' : 'Hapus'"
            :destructive="confirm?.type === 'delete'"
            @update:open="(v) => !v && (confirm = null)"
            @confirm="runConfirm"
        />
    </div>
</template>
