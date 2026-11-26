<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    CalendarDays,
    CircleDollarSign,
    Clock,
    MapPin,
    Tags,
    TrendingUp,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import ViewToggle from '@/components/app/ViewToggle.vue';
import SectionHeading from '@/components/app/SectionHeading.vue';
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
            icon: Clock,
            show: props.can.operational,
        },
        {
            value: 'courts',
            label: 'Lapangan',
            icon: MapPin,
            show: props.can.operational,
        },
        {
            value: 'tariffs',
            label: 'Tarif',
            icon: CircleDollarSign,
            show: props.can.operational,
        },
        {
            value: 'holidays',
            label: 'Hari Libur',
            icon: CalendarDays,
            show: props.can.operational,
        },
        {
            value: 'categories',
            label: 'Kategori',
            icon: Tags,
            show: props.can.operational,
        },
        {
            value: 'investment',
            label: 'Investasi & Target',
            icon: TrendingUp,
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
const tab = ref(initialTab);
const current = computed(
    () =>
        tabs.value.find((entry) => entry.value === tab.value) ?? tabs.value[0],
);
</script>

<template>
    <Head title="Pengaturan" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <PageHeader
            title="Pengaturan"
            description="Tarif, lapangan, jam operasional, investasi & target"
        />

        <ViewToggle v-model="tab" :options="tabs" label="Bagian pengaturan" />
        <div v-if="current" class="space-y-4">
            <SectionHeading :title="current.label" :icon="current.icon" />

            <div v-if="current.value === 'operational'">
                <OperationalTab
                    :settings="settings"
                    :can-revenue-recognition="can.revenueRecognition"
                />
            </div>
            <div v-if="current.value === 'courts'">
                <CourtsTab :courts="courts" :blocks="courtBlocks" />
            </div>
            <div v-if="current.value === 'tariffs'">
                <PriceSlotsTab
                    :slots="priceSlots"
                    :open-hour="settings.open_hour"
                    :close-hour="settings.close_hour"
                />
            </div>
            <div v-if="current.value === 'holidays'">
                <HolidaysTab :holidays="holidays" />
            </div>
            <div v-if="current.value === 'categories'">
                <CategoriesTab :categories="categories" />
            </div>
            <div v-if="current.value === 'investment'">
                <InvestmentTab :settings="settings" />
            </div>
        </div>
    </div>
</template>
