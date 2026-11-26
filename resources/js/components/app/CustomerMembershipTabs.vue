<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChartPie, Contact, Wallet } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { usePermission } from '@/composables/usePermission';
import { analytics } from '@/routes/communities';
import { index as directory } from '@/routes/customer-directory';
import { index as members } from '@/routes/members';
defineProps<{
    active: 'directory' | 'customers' | 'members' | 'communities' | 'analytics';
}>();
const { can } = usePermission();
</script>
<template>
    <nav
        class="flex w-fit max-w-full flex-wrap gap-1 rounded-xl border bg-card p-1"
        aria-label="Member dan komunitas"
    >
        <Button
            v-if="can('customer.view') || can('community.view')"
            as-child
            :variant="
                ['directory', 'customers', 'communities'].includes(active)
                    ? 'default'
                    : 'ghost'
            "
        >
            <Link :href="directory().url"><Contact /> Daftar member</Link>
        </Button>
        <Button
            v-if="can('member.view')"
            as-child
            :variant="active === 'members' ? 'default' : 'ghost'"
        >
            <Link :href="members().url"><Wallet /> Iuran personal</Link>
        </Button>
        <Button
            v-if="can('community.analytics')"
            as-child
            :variant="active === 'analytics' ? 'default' : 'ghost'"
        >
            <Link :href="analytics().url"><ChartPie /> Analisa komunitas</Link>
        </Button>
    </nav>
</template>
