<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ChevronRight,
    Mail,
    MessageCircle,
    Phone,
    UsersRound,
} from '@lucide/vue';
import { computed } from 'vue';
import AvatarInitials from '@/components/app/AvatarInitials.vue';
import IconBadge from '@/components/app/IconBadge.vue';
import { Button } from '@/components/ui/button';
import { communityWhatsApp } from '@/lib/community-links';
import { formatPhone } from '@/lib/format';
import { DUES_LOOK, duesText } from '@/lib/member-status';
import type { DuesState } from '@/lib/member-status';
import { show as showCommunity } from '@/routes/communities';

const props = defineProps<{
    name: string;
    phone: string | null;
    email: string | null;
    notes: string | null;
    /** null: pengguna tidak boleh melihat membership. */
    dues: { state: DuesState; end_date: string | null } | null;
    /** null: pengguna tidak boleh melihat komunitas. */
    communities: { id: number; name: string }[] | null;
    backHref: string;
    backLabel: string;
}>();

const whatsApp = computed(() => communityWhatsApp(props.phone));
</script>

<template>
    <section
        class="grid gap-4 rounded-xl border bg-card p-4 shadow-sm md:p-5"
        data-test="profile-card"
    >
        <div class="flex flex-wrap items-start gap-4">
            <AvatarInitials :name="name" size="lg" />
            <div class="min-w-0 flex-1 basis-56">
                <h1
                    class="text-xl font-bold break-words text-brand-dark dark:text-foreground"
                >
                    {{ name }}
                </h1>
                <p class="flex items-center gap-1.5 text-sm">
                    <Phone
                        class="size-4 shrink-0 text-muted-foreground"
                        aria-hidden="true"
                    />
                    {{ formatPhone(phone) || 'No. HP belum diisi' }}
                </p>
                <p v-if="email" class="flex items-center gap-1.5 text-sm">
                    <Mail
                        class="size-4 shrink-0 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <span class="min-w-0 break-all">{{ email }}</span>
                </p>
                <div v-if="dues" class="mt-2">
                    <IconBadge
                        :icon="DUES_LOOK[dues.state].icon"
                        :tone="DUES_LOOK[dues.state].tone"
                        >{{ duesText(dues) }}</IconBadge
                    >
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button v-if="whatsApp" as-child variant="outline">
                    <a
                        :href="whatsApp"
                        target="_blank"
                        rel="noopener noreferrer"
                        ><MessageCircle /> WhatsApp</a
                    >
                </Button>
                <Button as-child variant="outline">
                    <Link :href="backHref"
                        ><ArrowLeft /> Kembali ke {{ backLabel }}</Link
                    >
                </Button>
            </div>
        </div>
        <div v-if="communities" class="border-t pt-3">
            <h2
                class="mb-2 flex items-center gap-1.5 text-xs font-bold tracking-wide text-muted-foreground uppercase"
            >
                <UsersRound class="size-4" aria-hidden="true" /> Komunitas
            </h2>
            <div v-if="communities.length" class="flex flex-wrap gap-2">
                <Button
                    v-for="item in communities"
                    :key="item.id"
                    as-child
                    variant="outline"
                    size="sm"
                    class="h-auto min-h-8 max-w-full py-1 whitespace-normal"
                >
                    <Link :href="showCommunity(item.id).url"
                        >{{ item.name }} <ChevronRight aria-hidden="true"
                    /></Link>
                </Button>
            </div>
            <p v-else class="text-sm text-muted-foreground">
                Belum terdaftar sebagai anggota komunitas.
            </p>
        </div>
        <p v-if="notes" class="border-t pt-3 text-sm text-muted-foreground">
            Catatan: {{ notes }}
        </p>
    </section>
</template>
