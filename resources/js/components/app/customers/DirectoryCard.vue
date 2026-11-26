<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    CalendarCheck,
    ChevronRight,
    Crown,
    MapPin,
    Phone,
    UserRound,
    UserRoundCog,
    UsersRound,
} from '@lucide/vue';
import { computed } from 'vue';
import AvatarInitials from '@/components/app/AvatarInitials.vue';
import IconBadge from '@/components/app/IconBadge.vue';
import { formatDate, formatPhone } from '@/lib/format';
import { communityLook, DUES_LOOK, duesText } from '@/lib/member-status';
import type { DirectoryEntry } from './directory';

/** Satu orang atau komunitas; seluruh kartu membuka profilnya. */
const props = defineProps<{ entry: DirectoryEntry; href: string }>();

const person = computed(() =>
    props.entry.kind === 'personal' ? props.entry : null,
);
const group = computed(() =>
    props.entry.kind === 'community' ? props.entry : null,
);
const status = computed(() =>
    group.value ? communityLook(group.value.status ?? '') : null,
);
const shownCommunities = computed(
    () => person.value?.communities.slice(0, 2) ?? [],
);
const moreCommunities = computed(
    () =>
        (person.value?.communities.length ?? 0) - shownCommunities.value.length,
);
</script>

<template>
    <li
        class="group relative flex flex-col gap-3 rounded-xl border bg-card p-4 shadow-sm transition focus-within:ring-2 focus-within:ring-ring hover:border-primary hover:shadow-md"
        data-test="directory-card"
    >
        <div class="flex items-start gap-3">
            <AvatarInitials :name="entry.name" />
            <div class="min-w-0 flex-1">
                <Link
                    :href="href"
                    class="line-clamp-2 font-bold break-words outline-none after:absolute after:inset-0"
                    :title="entry.name"
                    >{{ entry.name }}</Link
                >
                <p
                    v-if="person"
                    class="flex items-center gap-1.5 text-sm text-muted-foreground"
                >
                    <Phone class="size-3.5 shrink-0" aria-hidden="true" />
                    {{ formatPhone(person.phone) || 'No. HP belum diisi' }}
                </p>
                <p
                    v-else
                    class="flex items-center gap-1.5 text-sm text-muted-foreground"
                >
                    <MapPin class="size-3.5 shrink-0" aria-hidden="true" />
                    <span class="truncate">{{
                        entry.city || 'Lokasi belum diisi'
                    }}</span>
                </p>
            </div>
        </div>

        <div class="flex flex-wrap gap-1.5">
            <template v-if="person">
                <IconBadge
                    v-for="name in shownCommunities"
                    :key="name"
                    :icon="UsersRound"
                    tone="primary"
                    >{{ name }}</IconBadge
                >
                <IconBadge v-if="moreCommunities > 0" :icon="UsersRound"
                    >+{{ moreCommunities }}</IconBadge
                >
                <IconBadge v-if="!shownCommunities.length" :icon="UserRound"
                    >Personal</IconBadge
                >
                <IconBadge
                    v-if="person.dues"
                    :icon="DUES_LOOK[person.dues.state].icon"
                    :tone="DUES_LOOK[person.dues.state].tone"
                    >{{ duesText(person.dues) }}</IconBadge
                >
            </template>
            <template v-else-if="status">
                <IconBadge :icon="UsersRound" tone="primary"
                    >Komunitas</IconBadge
                >
                <IconBadge :icon="status.icon" :tone="status.tone">{{
                    status.label
                }}</IconBadge>
            </template>
        </div>

        <ul class="grid gap-1 text-sm">
            <li v-if="person" class="flex items-center gap-2">
                <CalendarCheck
                    class="size-4 shrink-0 text-muted-foreground"
                    aria-hidden="true"
                />
                {{
                    person.last_visit
                        ? `Terakhir datang ${formatDate(person.last_visit)}`
                        : 'Belum pernah datang'
                }}
            </li>
            <template v-else-if="group">
                <li class="flex items-center gap-2">
                    <UsersRound
                        class="size-4 shrink-0 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <span
                        ><b class="tabular-nums">{{ group.member_count }}</b>
                        anggota</span
                    >
                </li>
                <li class="flex items-center gap-2">
                    <CalendarCheck
                        class="size-4 shrink-0 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <span
                        ><b class="tabular-nums">{{ group.plays_30_days }}</b>
                        kali main dalam 30 hari</span
                    >
                </li>
                <li v-if="group.leader_name" class="flex items-center gap-2">
                    <Crown
                        class="size-4 shrink-0 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <span class="truncate">Ketua: {{ group.leader_name }}</span>
                </li>
                <li v-if="group.pic_name" class="flex items-center gap-2">
                    <UserRoundCog
                        class="size-4 shrink-0 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <span class="truncate">PIC: {{ group.pic_name }}</span>
                </li>
            </template>
        </ul>

        <span
            class="mt-auto inline-flex h-8 items-center justify-center gap-1 rounded-md border bg-background text-sm font-medium group-hover:bg-accent"
            aria-hidden="true"
            >Lihat detail <ChevronRight class="size-4"
        /></span>
    </li>
</template>
