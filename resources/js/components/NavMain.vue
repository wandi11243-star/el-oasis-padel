<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { toUrl } from '@/lib/utils';
import type { NavItem } from '@/types';
import { computed } from 'vue';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuBadge,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { usePermission } from '@/composables/usePermission';
import type { NavGroup } from '@/types';

const props = defineProps<{
    groups: NavGroup[];
}>();

const { isCurrentUrl } = useCurrentUrl();
const page = usePage();
function itemIsActive(href: NavItem['href']): boolean {
    const target = toUrl(href);
    if (target.startsWith('/academy')) {
        const wanted = new URL(target, 'http://localhost');
        const current = new URL(page.url, 'http://localhost');
        return (
            current.pathname === wanted.pathname &&
            (current.searchParams.get('section') ?? 'overview') ===
                (wanted.searchParams.get('section') ?? 'overview')
        );
    }
    return isCurrentUrl(href);
}
const { canAny } = usePermission();

// Sembunyikan item tanpa izin & grup yang jadi kosong.
const visibleGroups = computed(() =>
    props.groups
        .map((group) => ({
            ...group,
            items: group.items.filter(
                (item) =>
                    canAny(item.permissions) &&
                    (!item.hiddenWhen || !canAny(item.hiddenWhen)),
            ),
        }))
        .filter((group) => group.items.length > 0),
);
</script>

<template>
    <SidebarGroup
        v-for="group in visibleGroups"
        :key="group.label"
        class="px-2 py-1"
    >
        <SidebarGroupLabel
            class="text-[10.5px] font-semibold tracking-[0.12em] text-white/40 uppercase"
        >
            {{ group.label }}
        </SidebarGroupLabel>
        <SidebarMenu>
            <SidebarMenuItem v-for="item in group.items" :key="item.title">
                <!-- Modul belum dibangun: tampil non-aktif -->
                <template v-if="item.soon">
                    <SidebarMenuButton
                        :tooltip="`${item.title} — segera (${item.soon})`"
                        aria-disabled="true"
                        class="cursor-default opacity-55 hover:bg-transparent hover:text-sidebar-foreground"
                        :data-soon="item.soon"
                    >
                        <component :is="item.icon" />
                        <span>{{ item.title }}</span>
                    </SidebarMenuButton>
                    <SidebarMenuBadge
                        class="rounded-full bg-white/10 px-1.5 text-[9.5px] font-semibold text-white/60"
                        :title="`Dikerjakan di ${item.soon}`"
                    >
                        Segera
                    </SidebarMenuBadge>
                </template>
                <SidebarMenuButton
                    v-else
                    as-child
                    :is-active="itemIsActive(item.href)"
                    :tooltip="item.title"
                >
                    <Link :href="item.href">
                        <component :is="item.icon" />
                        <span>{{ item.title }}</span>
                    </Link>
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
