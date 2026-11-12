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
import { home } from '@/routes';

const page = usePage();
const roleLabel = computed(() => page.props.auth.role?.label);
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
                    >
                        <Link :href="home()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
            <div
                v-if="roleLabel"
                class="mx-2 w-fit rounded-full border border-success/40 bg-success/15 px-3 py-0.5 text-[10.5px] font-bold tracking-wider text-[#9ff0c6] uppercase group-data-[collapsible=icon]:hidden"
                data-test="role-badge"
            >
                {{ roleLabel }}
            </div>
        </SidebarHeader>

        <SidebarContent class="pt-2">
            <NavMain :groups="navigation" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
