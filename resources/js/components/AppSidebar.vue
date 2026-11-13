<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { navigation } from '@/lib/navigation';
import { academyNavigation } from '@/lib/academyNavigation';
import { index as academyIndex } from '@/routes/academy';
import { home } from '@/routes';

const page = usePage();
const roleLabel = computed(() => page.props.auth.role?.label);
const isAcademy = computed(() => page.props.portals.isAcademy);
const groups = computed(() =>
    isAcademy.value
        ? academyNavigation(
              page.props.auth.permissions.some((p) =>
                  ['academy.view', 'academy.manage', 'academy.teach'].includes(
                      p,
                  ),
              ),
          )
        : navigation,
);
const canSwitch = computed(() =>
    page.props.auth.permissions.includes('academy.access'),
);
</script>

<template>
    <Sidebar collapsible="icon" variant="sidebar">
        <SidebarHeader class="border-b border-sidebar-border pb-3">
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton
                        size="lg"
                        as-child
                        class="hover:bg-transparent"
                        :class="{ 'h-16': isAcademy }"
                    >
                        <Link :href="isAcademy ? academyIndex() : home()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
            <div
                v-if="roleLabel"
                class="mx-2 w-fit rounded-full border px-3 py-0.5 text-[10.5px] font-bold tracking-wider uppercase group-data-[collapsible=icon]:hidden"
                :class="
                    isAcademy
                        ? 'border-[#75bbff]/40 bg-[#4599f0]/15 text-[#bbdfff]'
                        : 'border-success/40 bg-success/15 text-[#9ff0c6]'
                "
                data-test="role-badge"
            >
                {{ roleLabel }}
            </div>
        </SidebarHeader>

        <SidebarContent class="pt-2">
            <NavMain :groups="groups" />
        </SidebarContent>

        <SidebarFooter>
            <a
                v-if="canSwitch"
                :href="
                    isAcademy
                        ? page.props.portals.team
                        : page.props.portals.academy
                "
                class="mx-2 rounded-lg border border-sidebar-border px-3 py-2 text-xs font-semibold text-sidebar-foreground transition-colors group-data-[collapsible=icon]:hidden hover:bg-sidebar-accent"
            >
                {{
                    isAcademy
                        ? 'Buka El Oasis Team ↗'
                        : 'Buka El Oasis Academy ↗'
                }}
            </a>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
