<script setup lang="ts">
import { computed } from 'vue';
import { MessageCircle } from '@lucide/vue';
import { useScheduleClock } from '@/composables/useScheduleClock';
const props = defineProps<{ reservationId: number }>();
const clock = useScheduleClock();
const contact = computed(() => clock?.phase(props.reservationId)?.contact);
</script>
<template>
    <a
        v-if="contact?.url"
        :href="contact.url"
        target="_blank"
        rel="noopener noreferrer"
        class="inline-flex items-center gap-1 rounded-md border border-emerald-300 bg-white px-2 py-1 text-[11px] font-semibold text-emerald-800 hover:bg-emerald-50"
        aria-label="Buka chat WhatsApp pelanggan; pesan belum dikirim"
        @click.stop
        ><MessageCircle class="size-3.5" /> WhatsApp</a
    >
    <span
        v-else-if="contact"
        class="text-[10px] text-muted-foreground"
        :title="contact.hint ?? undefined"
        >Nomor WA belum valid</span
    >
</template>
