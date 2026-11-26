<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    BarChart3,
    CalendarDays,
    ClipboardList,
    ExternalLink,
    MapPin,
    MessageCircle,
    Shield,
    Users,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import ViewToggle from '@/components/app/ViewToggle.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import { useInitials } from '@/composables/useInitials';
import { formatDate } from '@/lib/format';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import CustomerCombobox from '@/components/app/CustomerCombobox.vue';
import CustomerMembershipTabs from '@/components/app/CustomerMembershipTabs.vue';
import CommunityAnalyticsCharts from '@/components/app/communities/CommunityAnalyticsCharts.vue';
import CommunityPlaySummary from '@/components/app/communities/CommunityPlaySummary.vue';
import type { CommunityAnalytics } from '@/types/community-analytics';
import CommunityProfile from '@/components/app/communities/CommunityProfile.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { communitySocial, communityWhatsApp } from '@/lib/community-links';
import { usePermission } from '@/composables/usePermission';
import { customerSearch, destroy, index } from '@/routes/communities';
import { index as plays } from '@/routes/communities/plays';
import * as contactRoutes from '@/routes/communities/contacts';
import * as memberRoutes from '@/routes/communities/members';
import * as officerRoutes from '@/routes/communities/officers';

type Officer = {
    id: number;
    name: string;
    role: string | null;
    phone?: string | null;
    instagram: string | null;
    leader_of: number | null;
    customer_id: number | null;
    customer_name: string | null;
};
type Member = {
    id: number;
    customer_id: number;
    name: string;
    joined_on: string | null;
    notes: string | null;
};
type Contact = {
    id: number;
    contacted_on: string;
    channel: string;
    summary: string;
    staff_name: string | null;
    contacted_by: number | null;
    next_action: string | null;
    next_action_on: string | null;
    next_action_done: boolean;
};

const props = defineProps<{
    community?: NonNullable<
        InstanceType<typeof CommunityProfile>['$props']['community']
    >;
    picName?: string | null;
    statuses: string[];
    users: { id: number; name: string }[];
    officers?: Officer[];
    cities?: string[];
    summary?: CommunityAnalytics | null;
    playCount?: number;
    contactCount?: number | null;
    backUrl?: string | null;
    updateUrl?: string | null;
    members?: Member[];
    contacts?: Contact[];
}>();

const { can } = usePermission();
const { getInitials } = useInitials();
const section = ref(props.summary ? 'Analisa' : 'Profil');
const sections = computed(() => [
    ...(props.summary
        ? [{ value: 'Analisa', label: 'Analisa', icon: BarChart3 }]
        : []),
    { value: 'Profil', label: 'Profil', icon: ClipboardList },
    { value: 'Pengurus', label: 'Pengurus', icon: Shield },
    { value: 'Anggota', label: 'Anggota', icon: Users },
    ...(can('community.contact')
        ? [
              {
                  value: 'Catatan & follow-up',
                  label: 'Catatan & follow-up',
                  icon: MessageCircle,
              },
          ]
        : []),
]);
const leader = computed(() =>
    props.officers?.find(
        (officer) => officer.leader_of === props.community?.id,
    ),
);
const instagram = computed(() =>
    communitySocial(props.community?.instagram, 'instagram'),
);
const whatsapp = computed(
    () =>
        communityWhatsApp(leader.value?.phone) ??
        (props.community?.wa_group_url?.startsWith('https://')
            ? props.community.wa_group_url
            : null),
);
const officerId = ref<number | null>(null);
const memberId = ref<number | null>(null);
const officerCustomer = ref('');
const memberName = ref('');
const officerForm = useForm({
    name: '',
    role: '',
    phone: '',
    instagram: '',
    is_leader: false,
    customer_id: null as number | null,
});
const memberForm = useForm({
    customer_id: null as number | null,
    joined_on: '',
    notes: '',
});
const today = new Intl.DateTimeFormat('sv-SE', {
    timeZone: 'Asia/Jakarta',
}).format(new Date());
const editingContact = ref<number | null>(null);
const contactForm = useForm({
    contacted_on: today,
    contacted_by: null as number | null,
    channel: 'whatsapp',
    summary: '',
    next_action: '',
    next_action_on: '',
});
const channels = {
    whatsapp: 'WhatsApp',
    instagram: 'Instagram',
    telepon: 'Telepon',
    langsung: 'Langsung',
};

function editOfficer(officer?: Officer): void {
    officerId.value = officer?.id ?? null;
    officerCustomer.value = officer?.customer_name ?? '';
    officerForm.clearErrors();
    Object.assign(officerForm, {
        name: officer?.name ?? '',
        role: officer?.role ?? '',
        phone: officer?.phone ?? '',
        instagram: officer?.instagram ?? '',
        is_leader: officer?.leader_of != null,
        customer_id: officer?.customer_id ?? null,
    });
}

function editMember(member?: Member): void {
    memberId.value = member?.id ?? null;
    memberName.value = member?.name ?? '';
    memberForm.clearErrors();
    Object.assign(memberForm, {
        customer_id: member?.customer_id ?? null,
        joined_on: member?.joined_on ?? '',
        notes: member?.notes ?? '',
    });
}

function saveOfficer(id: number): void {
    const options = { preserveScroll: true, onSuccess: () => editOfficer() };
    if (officerId.value === null) {
        officerForm.post(officerRoutes.store(id).url, options);
    } else {
        officerForm.put(
            officerRoutes.update({ community: id, officer: officerId.value })
                .url,
            options,
        );
    }
}

function saveMember(id: number): void {
    const options = { preserveScroll: true, onSuccess: () => editMember() };
    if (memberId.value === null) {
        memberForm.post(memberRoutes.store(id).url, options);
    } else {
        memberForm.put(
            memberRoutes.update({ community: id, member: memberId.value }).url,
            options,
        );
    }
}

function editContact(contact?: Contact): void {
    editingContact.value = contact?.id ?? null;
    contactForm.resetAndClearErrors();
    if (!contact) return;
    Object.assign(contactForm, {
        contacted_on: contact.contacted_on,
        contacted_by: contact.contacted_by,
        channel: contact.channel,
        summary: contact.summary,
        next_action: contact.next_action ?? '',
        next_action_on: contact.next_action_on ?? '',
    });
}

function saveContact(id: number): void {
    const options = { preserveScroll: true, onSuccess: () => editContact() };
    if (editingContact.value === null)
        contactForm.post(contactRoutes.store(id).url, options);
    else
        contactForm.put(
            contactRoutes.update({
                community: id,
                contact: editingContact.value,
            }).url,
            options,
        );
}

const removal = ref<{ url: string; label: string } | null>(null);
const removing = ref(false);
function remove(): void {
    if (!removal.value) return;
    removing.value = true;
    router.delete(removal.value.url, {
        preserveScroll: true,
        onSuccess: () => {
            removal.value = null;
        },
        onFinish: () => {
            removing.value = false;
        },
    });
}
</script>

<template>
    <Head :title="community?.name ?? 'Tambah komunitas'" />
    <div class="space-y-5 p-4 sm:p-6">
        <PageHeader v-if="!community" title="Tambah komunitas" />
        <CustomerMembershipTabs active="communities" />
        <Button as-child variant="outline" size="sm"
            ><Link :href="backUrl ?? index().url"
                >Kembali ke {{ backUrl ? 'Daftar member' : 'Komunitas' }}</Link
            ></Button
        >

        <header
            v-if="community"
            class="flex flex-wrap items-start gap-4 rounded-xl border bg-card p-4 sm:p-5"
        >
            <span
                class="grid size-16 shrink-0 place-items-center rounded-2xl bg-brand-gradient text-xl font-bold text-white"
                aria-hidden="true"
                >{{ getInitials(community.name) }}</span
            >
            <div class="min-w-0 flex-1">
                <h1 class="text-xl font-bold break-words">
                    {{ community.name }}
                </h1>
                <div
                    class="mt-2 flex flex-wrap items-center gap-2 text-sm text-muted-foreground"
                >
                    <span class="inline-flex items-center gap-1"
                        ><MapPin class="size-4" />{{ community.city }}</span
                    >
                    <StatusBadge
                        class="capitalize"
                        :label="community.status"
                        :color="
                            community.status === 'aktif' ? 'success' : 'muted'
                        "
                    />
                </div>
                <dl
                    v-if="leader || picName"
                    class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-sm"
                >
                    <div v-if="leader">
                        <dt class="text-xs text-muted-foreground">Ketua</dt>
                        <dd class="font-medium break-words">
                            {{ leader.name }}
                        </dd>
                    </div>
                    <div v-if="picName">
                        <dt class="text-xs text-muted-foreground">PIC</dt>
                        <dd class="font-medium break-words">{{ picName }}</dd>
                    </div>
                </dl>
            </div>
            <div class="flex w-full flex-wrap gap-2">
                <Button v-if="whatsapp" as-child size="sm" variant="outline"
                    ><a
                        :href="whatsapp"
                        target="_blank"
                        rel="noopener noreferrer"
                        ><MessageCircle /> WhatsApp</a
                    ></Button
                >
                <Button v-if="instagram" as-child size="sm" variant="outline"
                    ><a
                        :href="instagram"
                        target="_blank"
                        rel="noopener noreferrer"
                        ><ExternalLink /> Instagram</a
                    ></Button
                >
                <Button as-child size="sm" variant="outline"
                    ><Link :href="plays(community.id).url"
                        ><CalendarDays /> Riwayat & catat main</Link
                    ></Button
                >
            </div>
        </header>
        <ViewToggle
            v-if="community"
            v-model="section"
            :options="sections"
            label="Bagian komunitas"
        />

        <CommunityPlaySummary
            v-if="section === 'Analisa' && summary"
            :row="summary"
        />
        <CommunityAnalyticsCharts
            v-if="section === 'Analisa' && summary?.total"
            :rows="[summary]"
            :show-comparison="false"
            single-community
        />
        <CommunityProfile
            v-if="section === 'Profil'"
            :key="community?.id ?? 'new'"
            :community="community"
            :update-url="updateUrl"
            :cities="cities"
            :statuses="statuses"
            :users="users"
            :editable="can('community.manage')"
        />

        <template v-if="community">
            <section v-if="section === 'Pengurus'" class="space-y-4">
                <ul
                    v-if="officers?.length"
                    class="grid gap-3 md:grid-cols-2 xl:grid-cols-3"
                >
                    <li
                        v-for="officer in officers"
                        :key="officer.id"
                        class="flex flex-wrap items-start gap-3 rounded-lg border bg-card p-3"
                    >
                        <div class="flex min-w-0 flex-1 items-start gap-2">
                            <span
                                class="grid size-9 shrink-0 place-items-center rounded-full bg-info-soft text-xs font-bold text-info"
                                aria-hidden="true"
                                >{{ getInitials(officer.name) }}</span
                            >
                            <div class="min-w-0 break-words">
                                <p class="font-medium">
                                    {{ officer.name }}
                                    <span
                                        v-if="officer.leader_of"
                                        class="text-sm text-muted-foreground"
                                        >· Ketua</span
                                    >
                                </p>
                                <p v-if="officer.role">{{ officer.role }}</p>
                                <p
                                    v-if="officer.customer_name"
                                    class="text-sm text-muted-foreground"
                                >
                                    Profil pelanggan ·
                                    {{ officer.customer_name }}
                                </p>
                                <p v-if="officer.phone" class="text-sm">
                                    <Button
                                        v-if="communityWhatsApp(officer.phone)"
                                        as-child
                                        variant="outline"
                                        size="sm"
                                        class="mt-1"
                                    >
                                        <a
                                            :href="
                                                communityWhatsApp(
                                                    officer.phone,
                                                ) ?? undefined
                                            "
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            ><MessageCircle />
                                            {{ officer.phone }}</a
                                        >
                                    </Button>
                                    <span v-else>{{ officer.phone }}</span>
                                </p>
                                <p v-if="officer.instagram" class="text-sm">
                                    <Button
                                        v-if="
                                            communitySocial(
                                                officer.instagram,
                                                'instagram',
                                            )
                                        "
                                        as-child
                                        variant="outline"
                                        size="sm"
                                        class="mt-1"
                                    >
                                        <a
                                            :href="
                                                communitySocial(
                                                    officer.instagram,
                                                    'instagram',
                                                ) ?? undefined
                                            "
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            ><ExternalLink />
                                            {{ officer.instagram }}</a
                                        >
                                    </Button>
                                    <span v-else>{{ officer.instagram }}</span>
                                </p>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <Button
                                v-if="can('community.manage')"
                                size="sm"
                                variant="outline"
                                @click="editOfficer(officer)"
                                >Ubah</Button
                            >
                            <Button
                                v-if="can('community.delete')"
                                size="sm"
                                variant="outline"
                                @click="
                                    removal = {
                                        url: officerRoutes.destroy({
                                            community: community.id,
                                            officer: officer.id,
                                        }).url,
                                        label: officer.name,
                                    }
                                "
                                >Hapus</Button
                            >
                        </div>
                    </li>
                </ul>
                <p v-else class="text-sm text-muted-foreground">
                    Belum ada pengurus.
                </p>
                <form
                    v-if="can('community.manage')"
                    class="grid gap-3 rounded-lg border bg-card p-4 sm:grid-cols-2"
                    @submit.prevent="saveOfficer(community.id)"
                >
                    <h2 class="font-semibold sm:col-span-2">
                        {{
                            officerId === null
                                ? 'Tambah pengurus'
                                : 'Ubah pengurus'
                        }}
                    </h2>
                    <label class="grid gap-1 text-sm"
                        >Nama<Input v-model="officerForm.name" required
                    /></label>
                    <label class="grid gap-1 text-sm"
                        >Jabatan<Input v-model="officerForm.role"
                    /></label>
                    <label class="grid gap-1 text-sm"
                        >Nomor WhatsApp<Input
                            v-model="officerForm.phone"
                            type="tel"
                    /></label>
                    <label class="grid gap-1 text-sm"
                        >Instagram<Input v-model="officerForm.instagram"
                    /></label>
                    <div class="grid gap-1 text-sm">
                        <label for="officer-customer"
                            >Profil pelanggan (opsional)</label
                        >
                        <CustomerCombobox
                            id="officer-customer"
                            v-model:customer-id="officerForm.customer_id"
                            v-model:name="officerCustomer"
                            :search-url="customerSearch().url"
                        />
                    </div>
                    <label class="flex items-center gap-2 text-sm"
                        ><input
                            v-model="officerForm.is_leader"
                            type="checkbox"
                        />
                        Ketua komunitas</label
                    >
                    <div class="space-y-2 sm:col-span-2">
                        <InputError
                            v-for="(message, key) in officerForm.errors"
                            :key="key"
                            :message="message"
                        />
                        <Button type="submit" :disabled="officerForm.processing"
                            >Simpan pengurus</Button
                        >
                        <Button
                            v-if="officerId !== null"
                            type="button"
                            class="ml-2"
                            variant="outline"
                            @click="editOfficer()"
                            >Batal</Button
                        >
                    </div>
                </form>
            </section>

            <section v-if="section === 'Anggota'" class="space-y-4">
                <ul
                    v-if="members?.length"
                    class="grid gap-3 md:grid-cols-2 xl:grid-cols-3"
                >
                    <li
                        v-for="member in members"
                        :key="member.id"
                        class="flex flex-wrap items-start gap-3 rounded-lg border bg-card p-3"
                    >
                        <div class="flex min-w-0 flex-1 items-start gap-2">
                            <span
                                class="grid size-9 shrink-0 place-items-center rounded-full bg-info-soft text-xs font-bold text-info"
                                aria-hidden="true"
                                >{{ getInitials(member.name) }}</span
                            >
                            <div class="min-w-0 break-words">
                                <p class="font-medium">{{ member.name }}</p>
                                <p
                                    v-if="member.joined_on"
                                    class="text-sm text-muted-foreground"
                                >
                                    {{ member.joined_on }}
                                </p>
                                <p
                                    v-if="member.notes"
                                    class="text-sm whitespace-pre-wrap"
                                >
                                    {{ member.notes }}
                                </p>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <Button
                                v-if="can('community.manage')"
                                size="sm"
                                variant="outline"
                                @click="editMember(member)"
                                >Ubah</Button
                            >
                            <Button
                                v-if="can('community.delete')"
                                size="sm"
                                variant="outline"
                                @click="
                                    removal = {
                                        url: memberRoutes.destroy({
                                            community: community.id,
                                            member: member.id,
                                        }).url,
                                        label: member.name,
                                    }
                                "
                                >Keluarkan</Button
                            >
                        </div>
                    </li>
                </ul>
                <p v-else class="text-sm text-muted-foreground">
                    Belum ada anggota.
                </p>
                <form
                    v-if="can('community.manage')"
                    class="grid gap-3 rounded-lg border bg-card p-4 sm:grid-cols-2"
                    @submit.prevent="saveMember(community.id)"
                >
                    <h2 class="font-semibold sm:col-span-2">
                        {{
                            memberId === null
                                ? 'Tambah anggota'
                                : 'Ubah anggota'
                        }}
                    </h2>
                    <div class="grid gap-1 text-sm">
                        <label for="member-customer"
                            >Pilih pelanggan atau member</label
                        >
                        <CustomerCombobox
                            id="member-customer"
                            v-model:customer-id="memberForm.customer_id"
                            v-model:name="memberName"
                            :search-url="customerSearch().url"
                            :disabled="memberId !== null"
                        />
                    </div>
                    <label class="grid gap-1 text-sm"
                        >Tanggal bergabung<Input
                            v-model="memberForm.joined_on"
                            type="date"
                    /></label>
                    <label class="grid gap-1 text-sm sm:col-span-2"
                        >Catatan<Textarea v-model="memberForm.notes"
                    /></label>
                    <div class="space-y-2 sm:col-span-2">
                        <InputError
                            v-for="(message, key) in memberForm.errors"
                            :key="key"
                            :message="message"
                        />
                        <Button
                            type="submit"
                            :disabled="
                                memberForm.processing ||
                                memberForm.customer_id === null
                            "
                            >Simpan anggota</Button
                        >
                        <Button
                            v-if="memberId !== null"
                            type="button"
                            class="ml-2"
                            variant="outline"
                            @click="editMember()"
                            >Batal</Button
                        >
                    </div>
                </form>
            </section>

            <section
                v-if="
                    section === 'Catatan & follow-up' &&
                    can('community.contact')
                "
                class="space-y-4"
            >
                <ol
                    v-if="contacts?.length"
                    class="ml-2 space-y-3 border-l pl-4"
                >
                    <li
                        v-for="contact in contacts"
                        :key="contact.id"
                        class="relative space-y-2 rounded-lg border bg-card p-3 break-words"
                    >
                        <p class="text-sm text-muted-foreground">
                            {{ formatDate(contact.contacted_on) }} ·
                            {{
                                channels[
                                    contact.channel as keyof typeof channels
                                ]
                            }}<span v-if="contact.staff_name">
                                · {{ contact.staff_name }}</span
                            >
                        </p>
                        <p class="whitespace-pre-wrap">{{ contact.summary }}</p>
                        <span
                            class="absolute top-4 -left-[21px] size-2.5 rounded-full border-2 border-card bg-info"
                            aria-hidden="true"
                        />
                        <StatusBadge
                            v-if="
                                !contact.next_action_done &&
                                contact.next_action_on &&
                                contact.next_action_on <= today
                            "
                            label="Follow-up jatuh tempo"
                            color="warning"
                        />
                        <p v-if="contact.next_action" class="text-sm">
                            {{ contact.next_action }} ·
                            {{
                                contact.next_action_done
                                    ? 'Selesai'
                                    : contact.next_action_on
                            }}
                        </p>
                        <div class="flex flex-wrap gap-2">
                            <Button
                                v-if="
                                    contact.next_action &&
                                    !contact.next_action_done
                                "
                                size="sm"
                                variant="outline"
                                @click="
                                    router.post(
                                        contactRoutes.complete({
                                            community: community.id,
                                            contact: contact.id,
                                        }).url,
                                        {},
                                        { preserveScroll: true },
                                    )
                                "
                                >Tandai selesai</Button
                            >
                            <Button
                                size="sm"
                                variant="outline"
                                @click="editContact(contact)"
                                >Ubah</Button
                            >

                            <Button
                                v-if="can('community.delete')"
                                size="sm"
                                variant="outline"
                                @click="
                                    removal = {
                                        url: contactRoutes.destroy({
                                            community: community.id,
                                            contact: contact.id,
                                        }).url,
                                        label: 'catatan kontak',
                                    }
                                "
                                >Hapus</Button
                            >
                        </div>
                    </li>
                </ol>
                <p v-else class="text-sm text-muted-foreground">
                    Belum ada catatan kontak.
                </p>
                <form
                    class="grid gap-3 rounded-lg border bg-card p-4 sm:grid-cols-2"
                    @submit.prevent="saveContact(community.id)"
                >
                    <h2 class="font-semibold sm:col-span-2">
                        {{
                            editingContact === null
                                ? 'Catat kontak'
                                : 'Ubah catatan kontak'
                        }}
                    </h2>
                    <label class="grid gap-1 text-sm"
                        >Tanggal kontak<Input
                            v-model="contactForm.contacted_on"
                            type="date"
                            required
                    /></label>
                    <label class="grid gap-1 text-sm"
                        >Channel<select
                            v-model="contactForm.channel"
                            class="h-9 rounded-md border bg-background px-3"
                        >
                            <option
                                v-for="(label, value) in channels"
                                :key="value"
                                :value="value"
                            >
                                {{ label }}
                            </option>
                        </select></label
                    >
                    <label class="grid gap-1 text-sm"
                        >Dihubungi oleh
                        <select
                            v-model="contactForm.contacted_by"
                            class="h-9 rounded-md border bg-background px-3"
                        >
                            <option :value="null">
                                {{
                                    editingContact === null
                                        ? 'Saya'
                                        : 'Tidak ditentukan'
                                }}
                            </option>
                            <option
                                v-for="user in users"
                                :key="user.id"
                                :value="user.id"
                            >
                                {{ user.name }}
                            </option>
                        </select>
                    </label>
                    <label class="grid gap-1 text-sm sm:col-span-2"
                        >Ringkasan<Textarea
                            v-model="contactForm.summary"
                            required
                    /></label>
                    <label class="grid gap-1 text-sm"
                        >Tindak lanjut<Input v-model="contactForm.next_action"
                    /></label>
                    <label class="grid gap-1 text-sm"
                        >Tanggal tindak lanjut<Input
                            v-model="contactForm.next_action_on"
                            type="date"
                            :required="Boolean(contactForm.next_action)"
                    /></label>
                    <div class="space-y-2 sm:col-span-2">
                        <InputError
                            v-for="(message, key) in contactForm.errors"
                            :key="key"
                            :message="message"
                        />
                        <Button
                            v-if="editingContact !== null"
                            type="button"
                            variant="outline"
                            @click="editContact()"
                            >Batal ubah</Button
                        >
                        <Button type="submit" :disabled="contactForm.processing"
                            >Simpan catatan</Button
                        >
                    </div>
                </form>
            </section>

            <Button
                v-if="section === 'Profil' && can('community.delete')"
                variant="destructive"
                @click="
                    removal = {
                        url: destroy(community.id).url,
                        label: [
                            community.name,
                            playCount !== undefined
                                ? playCount + ' riwayat main'
                                : '',
                            contactCount != null
                                ? contactCount + ' catatan kontak'
                                : '',
                        ]
                            .filter(Boolean)
                            .join(' · '),
                    }
                "
                >Arsipkan komunitas</Button
            >
        </template>

        <ConfirmDialog
            :open="removal !== null"
            title="Hapus dari daftar?"
            :description="removal?.label"
            :processing="removing"
            destructive
            @update:open="
                (open) => {
                    if (!open) removal = null;
                }
            "
            @confirm="remove"
        />
    </div>
</template>
