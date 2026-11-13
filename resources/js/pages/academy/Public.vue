<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ArrowUpRight } from '@lucide/vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Button } from '@/components/ui/button';
import AcademyPublicContent from '@/components/app/website/AcademyPublicContent.vue';
import { login } from '@/routes';
import type {
    Workspace,
    Package,
    Program,
} from '@/components/app/academy/types';
const props = defineProps<{
    settings: Pick<
        NonNullable<Workspace['settings']>,
        'tagline' | 'address' | 'instagram' | 'policies'
    > | null;
    programs: Pick<
        Program,
        'id' | 'name' | 'audience' | 'focus' | 'is_active'
    >[];
    packages: Pick<
        Package,
        | 'id'
        | 'name'
        | 'kind'
        | 'sessions'
        | 'makeup_quota'
        | 'price'
        | 'description'
    >[];
}>();
</script>
<template>
    <Head title="El Oasis Academy" />
    <div class="min-h-screen bg-background text-foreground">
        <header class="border-b bg-card">
            <div
                class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-5 py-4"
            >
                <a href="#" class="flex items-center gap-3"
                    ><AppLogoIcon class="size-10" />
                    <div>
                        <b
                            class="text-[12px] font-semibold tracking-[0.2em] text-[#1b6fd8]"
                            >EL OASIS</b
                        >
                        <p
                            class="text-[21px] leading-tight font-extrabold tracking-[0.14em] text-[#123f70] dark:text-[#a9d4ff]"
                        >
                            ACADEMY
                        </p>
                    </div></a
                ><Button as-child variant="outline"
                    ><a :href="login({ query: { portal: 'academy' } }).url"
                        >Masuk Academy <ArrowUpRight class="size-4" /></a
                ></Button>
            </div>
        </header>
        <AcademyPublicContent v-bind="props" />
    </div>
</template>
