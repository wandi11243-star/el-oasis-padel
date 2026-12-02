<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { update } from '@/actions/App/Http/Controllers/Auth/ForcePasswordController';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';

/** BR-131: wajib ganti password sementara sebelum memakai aplikasi. */
defineOptions({
    layout: {
        title: 'Buat password baru',
        description:
            'Akun Anda masih memakai password sementara dari admin. Ganti dulu sebelum melanjutkan.',
    },
});

defineProps<{ name: string; username: string; passwordRules: string }>();
</script>

<template>
    <Head title="Buat password baru" />

    <p class="mb-6 text-center text-sm text-muted-foreground">
        Masuk sebagai <b class="text-foreground">{{ name }}</b> (@{{
            username
        }}). Password baru hanya Anda yang tahu; admin tidak bisa melihatnya.
    </p>

    <Form
        v-bind="update.form()"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
    >
        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label for="password">Password baru</Label>
                <PasswordInput
                    id="password"
                    name="password"
                    autocomplete="new-password"
                    autofocus
                    required
                    placeholder="Password baru"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">Ulangi password baru</Label>
                <PasswordInput
                    id="password_confirmation"
                    name="password_confirmation"
                    autocomplete="new-password"
                    required
                    placeholder="Ulangi password baru"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password_confirmation" />
            </div>

            <Button type="submit" class="w-full" :disabled="processing">
                <Spinner v-if="processing" />
                Simpan password baru
            </Button>
            <Link
                :href="logout()"
                as="button"
                class="text-center text-sm text-muted-foreground hover:underline"
                >Keluar</Link
            >
        </div>
    </Form>
</template>
