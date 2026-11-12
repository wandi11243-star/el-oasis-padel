<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import PageHeader from '@/components/app/PageHeader.vue';
import CategoriesTab from '@/components/app/club-settings/CategoriesTab.vue';
import CourtsTab from '@/components/app/club-settings/CourtsTab.vue';
import HolidaysTab from '@/components/app/club-settings/HolidaysTab.vue';
import InvestmentTab from '@/components/app/club-settings/InvestmentTab.vue';
import OperationalTab from '@/components/app/club-settings/OperationalTab.vue';
import PriceSlotsTab from '@/components/app/club-settings/PriceSlotsTab.vue';
import type {
    CategoryRow,
    ClubSettingsForm,
    CourtRow,
    HolidayRow,
    PriceSlotRow,
} from '@/components/app/club-settings/types';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { show } from '@/routes/club-settings';
import type { CourtBlockRow } from '@/types/court-block';

const props = defineProps<{
    settings: ClubSettingsForm;
    courts: CourtRow[];
    courtBlocks: CourtBlockRow[];
    priceSlots: PriceSlotRow[];
    holidays: HolidayRow[];
    categories: CategoryRow[];
    can: {
        operational: boolean;
        investment: boolean;
        revenueRecognition: boolean;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Pengaturan', href: show() }],
    },
});

const tabs = computed(() =>
    [
        {
            value: 'operational',
            label: 'Operasional',
            show: props.can.operational,
        },
        { value: 'courts', label: 'Lapangan', show: props.can.operational },
        { value: 'tariffs', label: 'Tarif', show: props.can.operational },
        { value: 'holidays', label: 'Hari Libur', show: props.can.operational },
        { value: 'categories', label: 'Kategori', show: props.can.operational },
        {
            value: 'investment',
            label: 'Investasi & Target',
            show: props.can.investment,
        },
    ].filter((t) => t.show),
);

const initialTab = (() => {
    const fromUrl =
        typeof window !== 'undefined'
            ? new URLSearchParams(window.location.search).get('tab')
            : null;

    return tabs.value.some((t) => t.value === fromUrl)
        ? (fromUrl as string)
        : (tabs.value[0]?.value ?? 'operational');
})();
</script>

<template>
    <Head title="Pengaturan" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <PageHeader
            title="Pengaturan"
            description="Tarif, lapangan, jam operasional, investasi & target"
        />

        <Tabs :default-value="initialTab" class="gap-4">
            <TabsList class="h-auto flex-wrap justify-start">
                <TabsTrigger v-for="t in tabs" :key="t.value" :value="t.value">
                    {{ t.label }}
                </TabsTrigger>
            </TabsList>

            <TabsContent v-if="can.operational" value="operational">
                <OperationalTab
                    :settings="settings"
                    :can-revenue-recognition="can.revenueRecognition"
                />
            </TabsContent>
            <TabsContent v-if="can.operational" value="courts">
                <CourtsTab :courts="courts" :blocks="courtBlocks" />
            </TabsContent>
            <TabsContent v-if="can.operational" value="tariffs">
                <PriceSlotsTab
                    :slots="priceSlots"
                    :open-hour="settings.open_hour"
                    :close-hour="settings.close_hour"
                />
            </TabsContent>
            <TabsContent v-if="can.operational" value="holidays">
                <HolidaysTab :holidays="holidays" />
            </TabsContent>
            <TabsContent v-if="can.operational" value="categories">
                <CategoriesTab :categories="categories" />
            </TabsContent>
            <TabsContent v-if="can.investment" value="investment">
                <InvestmentTab :settings="settings" />
            </TabsContent>
        </Tabs>
    </div>
</template>
