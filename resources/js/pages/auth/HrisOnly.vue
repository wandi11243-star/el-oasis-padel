<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Fingerprint, LogOut } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { logout } from '@/routes';

/** BR-126: akun yang hanya boleh absen dan login lewat Team tetap di Team. */
defineProps<{ hrisUrl: string }>();

defineOptions({
    layout: {
        title: 'Akun ini untuk absensi',
        description:
            'Akun Anda belum punya akses ke El Oasis Team. Absen masuk dan pulang dilakukan di halaman HRIS.',
    },
});
</script>

<template>
    <Head title="Akun ini untuk absensi" />

    <div class="grid gap-3">
        <Button as-child class="w-full bg-brand-gradient">
            <a :href="hrisUrl"><Fingerprint /> Buka HRIS Absensi</a>
        </Button>
        <Button as-child variant="outline" class="w-full">
            <Link :href="logout()" as="button"><LogOut /> Keluar</Link>
        </Button>
        <p class="text-center text-xs text-muted-foreground">
            Seharusnya bisa membuka Team? Minta Owner mengganti peran akun Anda
            di Kelola User.
        </p>
    </div>
</template>
