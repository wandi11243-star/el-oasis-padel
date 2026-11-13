<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { usePermission } from '@/composables/usePermission';
import { index as customers } from '@/routes/customers';
import { index as members } from '@/routes/members';
defineProps<{ active: 'customers' | 'members' }>();
const { can } = usePermission();
</script>
<template>
    <div class="flex flex-wrap gap-2">
        <Button
            v-if="can('customer.view')"
            as-child
            :variant="active === 'customers' ? 'default' : 'outline'"
            ><a :href="customers().url">Data pelanggan</a></Button
        ><Button
            v-if="can('member.view')"
            as-child
            :variant="active === 'members' ? 'default' : 'outline'"
            ><a :href="members().url">Membership & iuran</a></Button
        >
        <p class="w-full text-xs text-muted-foreground">
            Member memakai profil pelanggan yang sama. Murid Academy dikelola
            terpisah.
        </p>
    </div>
</template>
