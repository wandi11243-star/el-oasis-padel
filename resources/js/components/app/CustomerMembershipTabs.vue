<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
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
    <nav class="flex flex-wrap gap-2" aria-label="Pelanggan dan member">
        <Button
            v-if="can('customer.view') || can('community.view')"
            as-child
            :variant="
                ['directory', 'customers', 'communities'].includes(active)
                    ? 'default'
                    : 'outline'
            "
        >
            <Link :href="directory().url">Daftar member</Link>
        </Button>
        <Button
            v-if="can('member.view')"
            as-child
            :variant="active === 'members' ? 'default' : 'outline'"
        >
            <Link :href="members().url">Iuran personal</Link>
        </Button>
        <Button
            v-if="can('community.analytics')"
            as-child
            :variant="active === 'analytics' ? 'default' : 'outline'"
        >
            <Link :href="analytics().url">Analisa komunitas</Link>
        </Button>
    </nav>
</template>
