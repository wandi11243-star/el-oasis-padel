import type { DuesState } from '@/lib/member-status';

type CommunityFacts = {
    member_count: number;
    plays_30_days: number;
    leader_name: string | null;
    pic_name: string | null;
};

/** Baris direktori gabungan; bentuknya ditentukan MemberDirectoryService. */
export type DirectoryEntry = {
    id: number;
    name: string;
    city: string | null;
    status: string | null;
} & (
    | {
          kind: 'personal';
          phone: string | null;
          communities: string[];
          dues: { state: DuesState; end_date: string | null } | null;
          last_visit: string | null;
      }
    | ({ kind: 'community' } & CommunityFacts)
);

export type ProfileDuesData = {
    state: DuesState;
    end_date: string | null;
    periods: {
        id: number;
        period_start: string;
        period_end: string;
        amount: number;
        kind: string;
        is_paid: boolean;
    }[];
};

export type DirectoryKpis = {
    personal_members: number | null;
    active_dues: number | null;
    due_soon: number | null;
    active_communities: number | null;
};
