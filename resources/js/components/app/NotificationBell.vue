<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Bell } from '@lucide/vue';
import { onMounted, onUnmounted, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { index, read, readAll } from '@/routes/notifications';

type NotificationItem = {
    id: string;
    message: string;
    url: string;
    read: boolean;
    created_at: string | null;
};
const open = ref(false);
const items = ref<NotificationItem[]>([]);
const unread = ref(0);
const loading = ref(false);
const error = ref('');
let timer: ReturnType<typeof setInterval> | undefined;
let controller: AbortController | undefined;
let active = false;

async function refresh(): Promise<void> {
    if (!active) return;
    controller?.abort();
    const request = new AbortController();
    controller = request;
    loading.value = true;
    error.value = '';
    try {
        const response = await fetch(index.url(), {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
            signal: request.signal,
        });
        if (!response.ok) throw new Error('Gagal memuat notifikasi.');
        const data: { unread_count: number; items: NotificationItem[] } =
            await response.json();
        if (!request.signal.aborted) {
            unread.value = data.unread_count;
            items.value = data.items;
        }
    } catch {
        if (!request.signal.aborted)
            error.value = 'Notifikasi belum dapat dimuat. Coba lagi.';
    } finally {
        if (!request.signal.aborted) loading.value = false;
    }
}
function openNotification(item: NotificationItem): void {
    router.post(
        read.url(item.id),
        {},
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                open.value = false;
                window.location.assign(item.url);
            },
        },
    );
}
function markAll(): void {
    router.post(
        readAll.url(),
        {},
        {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {
                void refresh();
            },
        },
    );
}
onMounted(() => {
    active = true;
    void refresh();
    timer = setInterval(() => {
        void refresh();
    }, 60000);
});
watch(open, (value) => {
    if (value) void refresh();
});
onUnmounted(() => {
    active = false;
    clearInterval(timer);
    controller?.abort();
});
</script>

<template>
    <DropdownMenu v-model:open="open">
        <DropdownMenuTrigger as-child>
            <Button
                variant="ghost"
                size="icon"
                class="relative"
                :aria-label="`Notifikasi, ${unread} belum dibaca`"
            >
                <Bell class="size-5" />
                <span
                    v-if="unread"
                    class="absolute -top-1 -right-1 rounded-full bg-destructive px-1.5 text-[10px] leading-5 text-white"
                    >{{ unread > 99 ? '99+' : unread }}</span
                >
            </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent
            align="end"
            class="w-[min(24rem,calc(100vw-2rem))]"
        >
            <DropdownMenuLabel>Notifikasi</DropdownMenuLabel>
            <p class="px-2 pb-2 text-xs text-muted-foreground">
                {{ unread }} belum dibaca · 20 notifikasi relevan terbaru
            </p>
            <DropdownMenuSeparator />
            <div v-if="error" class="p-3 text-sm">
                <p>{{ error }}</p>
                <Button
                    variant="outline"
                    size="sm"
                    class="mt-2"
                    @click="refresh"
                    >Coba lagi</Button
                >
            </div>
            <p
                v-else-if="loading && !items.length"
                class="p-3 text-sm text-muted-foreground"
            >
                Memuat notifikasi…
            </p>
            <p
                v-else-if="!items.length"
                class="p-3 text-sm text-muted-foreground"
            >
                Belum ada notifikasi yang perlu ditindaklanjuti.
            </p>
            <div v-else class="max-h-80 overflow-y-auto">
                <DropdownMenuItem
                    v-for="item in items"
                    :key="item.id"
                    class="cursor-pointer items-start gap-2 py-3"
                    @select.prevent="openNotification(item)"
                >
                    <span
                        class="mt-1.5 size-2 shrink-0 rounded-full"
                        :class="item.read ? 'bg-transparent' : 'bg-primary'"
                    />
                    <div class="min-w-0">
                        <p
                            class="text-sm break-words"
                            :class="{ 'font-semibold': !item.read }"
                        >
                            {{ item.message }}
                        </p>
                        <p
                            v-if="item.created_at"
                            class="mt-1 text-xs text-muted-foreground"
                        >
                            {{
                                new Date(item.created_at).toLocaleString(
                                    'id-ID',
                                )
                            }}
                        </p>
                    </div>
                </DropdownMenuItem>
            </div>
            <DropdownMenuSeparator />
            <Button
                variant="ghost"
                class="w-full"
                :disabled="!unread"
                @click="markAll"
                >Tandai semua sudah dibaca</Button
            >
        </DropdownMenuContent>
    </DropdownMenu>
</template>
