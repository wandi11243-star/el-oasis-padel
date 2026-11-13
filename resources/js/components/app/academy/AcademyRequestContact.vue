<script setup lang="ts">
import { MessageCircle } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { AcademyRequest } from './types';
defineProps<{ contact: AcademyRequest['whatsapp_contact'] }>();
</script>

<template>
    <template v-if="contact">
        <Button v-if="contact.url" as-child size="sm" variant="outline">
            <a
                :href="contact.url"
                target="_blank"
                rel="noopener noreferrer"
                aria-label="Buka draf penawaran WhatsApp calon murid; pesan belum dikirim"
                title="Buka draf penawaran, periksa dan kirim melalui WhatsApp"
            >
                <MessageCircle class="size-4" /> WhatsApp
            </a>
        </Button>
        <span v-else class="text-xs text-muted-foreground">{{
            contact.hint
        }}</span>
    </template>
</template>
