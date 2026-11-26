<?php

declare(strict_types=1);

namespace App\Services\Customers;

use App\Models\Customer;
use App\Models\Member;
use App\Models\MembershipPeriod;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Data tampilan "Member & Komunitas" (BR-115): angka ringkasan, keadaan iuran
 * personal, dan keterangan tambahan untuk kartu. Hanya membaca; setiap bagian
 * diisi bila pemanggil menyatakan penggunanya berizin.
 */
final class MemberDirectoryService
{
    /** Iuran yang berakhir dalam rentang ini ditandai "jatuh tempo". */
    public const int DUE_SOON_DAYS = 7;

    public function __construct(private readonly CustomerActivityService $activity) {}

    /**
     * Angka ringkasan; null berarti pengguna tidak boleh melihatnya.
     *
     * @return array{personal_members: int|null, active_dues: int|null, due_soon: int|null, active_communities: int|null}
     */
    public function kpis(bool $members, bool $communities): array
    {
        // One person can have several member records; the latest end date counts.
        $latest = fn () => DB::query()->fromSub(
            DB::table('members')->groupBy('customer_id')->selectRaw('customer_id, MAX(end_date) as end_date'),
            'latest',
        );

        return [
            'personal_members' => $members ? $latest()->count() : null,
            'active_dues' => $members ? $latest()->where('end_date', '>=', $this->today())->count() : null,
            'due_soon' => $members ? $latest()
                ->where('end_date', '>=', $this->today())
                ->where('end_date', '<', today()->addDays(self::DUE_SOON_DAYS + 1)->toDateString())->count() : null,
            'active_communities' => $communities
                ? DB::table('communities')->whereNull('deleted_at')->where('status', 'aktif')->count()
                : null,
        ];
    }

    /** @return 'active'|'due_soon'|'expired'|'none' */
    public function duesState(?string $endDate): string
    {
        if ($endDate === null) {
            return 'none';
        }

        $end = substr($endDate, 0, 10);

        return match (true) {
            $end < $this->today() => 'expired',
            $end <= today()->addDays(self::DUE_SOON_DAYS)->toDateString() => 'due_soon',
            default => 'active',
        };
    }

    /**
     * Lengkapi satu halaman direktori tanpa query per baris.
     *
     * @param  array<int, stdClass>  $rows  baris gabungan {id, name, kind, city, status}
     * @param  array{customers: bool, members: bool, communities: bool, contacts: bool}  $can
     * @return list<array<string, mixed>>
     */
    public function describe(array $rows, array $can): array
    {
        $ids = fn (string $kind): array => array_values(array_map(
            fn (stdClass $row): int => (int) $row->id,
            array_filter($rows, fn (stdClass $row): bool => $row->kind === $kind),
        ));
        $people = $this->people($ids('personal'), $can);
        $groups = $this->communityFacts($ids('community'), $can['contacts']);

        return array_values(array_map(fn (stdClass $row): array => [
            'id' => (int) $row->id,
            'name' => (string) $row->name,
            'kind' => (string) $row->kind,
            'city' => $row->city === '' ? null : $row->city,
            'status' => $row->status,
        ] + ($row->kind === 'personal' ? $people[(int) $row->id] : $groups[(int) $row->id]), $rows));
    }

    /**
     * Jumlah anggota, main 30 hari terakhir, ketua, dan PIC per komunitas.
     * Nama PIC (akun staf) hanya untuk pengelola atau pencatat kontak.
     *
     * @param  list<int>  $communityIds
     * @return array<int, array{member_count: int, plays_30_days: int, leader_name: string|null, pic_name: string|null}>
     */
    public function communityFacts(array $communityIds, bool $withPic): array
    {
        if ($communityIds === []) {
            return [];
        }

        $members = DB::table('community_members')->whereIn('community_id', $communityIds)
            ->groupBy('community_id')->selectRaw('community_id, COUNT(*) as total')->pluck('total', 'community_id');
        $wib = now('Asia/Jakarta');
        $plays = DB::table('community_plays')->whereIn('community_id', $communityIds)
            ->where('played_on', '>=', $wib->copy()->subDays(29)->toDateString())
            ->where('played_on', '<', $wib->copy()->addDay()->toDateString())
            ->groupBy('community_id')->selectRaw('community_id, COUNT(*) as total')->pluck('total', 'community_id');
        $leaders = DB::table('community_officers')->whereIn('leader_of', $communityIds)->pluck('name', 'leader_of');
        $pics = $withPic
            ? DB::table('communities')->join('users', 'users.id', '=', 'communities.pic_user_id')
                ->whereIn('communities.id', $communityIds)->pluck('users.name', 'communities.id')
            : collect();

        $facts = [];
        foreach ($communityIds as $id) {
            $facts[$id] = [
                'member_count' => (int) ($members[$id] ?? 0),
                'plays_30_days' => (int) ($plays[$id] ?? 0),
                'leader_name' => $leaders[$id] ?? null,
                'pic_name' => $pics[$id] ?? null,
            ];
        }

        return $facts;
    }

    /**
     * Keadaan iuran dan riwayat periodenya untuk profil satu orang.
     *
     * @return array{state: string, end_date: string|null, periods: list<array{id: int, period_start: string, period_end: string, amount: int, kind: string, is_paid: bool}>}
     */
    public function dues(Customer $customer): array
    {
        $end = $customer->members()->max('end_date');
        $end = $end === null ? null : substr((string) $end, 0, 10);

        $periods = MembershipPeriod::query()
            ->whereIn('member_id', Member::query()->where('customer_id', $customer->id)->select('id'))
            ->orderByDesc('period_start')->orderByDesc('id')->get()
            ->map(fn (MembershipPeriod $period): array => [
                'id' => $period->id,
                'period_start' => $period->period_start->toDateString(),
                'period_end' => $period->period_end->toDateString(),
                'amount' => $period->amount,
                'kind' => $period->kind,
                'is_paid' => $period->is_paid,
            ])->values()->all();

        return ['state' => $this->duesState($end), 'end_date' => $end, 'periods' => array_values($periods)];
    }

    /**
     * Komunitas yang diikuti tiap pelanggan.
     *
     * @param  list<int>  $customerIds
     * @return array<int, list<array{id: int, name: string, status: string}>>
     */
    public function communitiesOf(array $customerIds): array
    {
        $out = [];
        $rows = DB::table('community_members')
            ->join('communities', 'communities.id', '=', 'community_members.community_id')
            ->whereNull('communities.deleted_at')->whereIn('community_members.customer_id', $customerIds)
            ->orderBy('communities.name')->orderBy('communities.id')
            ->get(['community_members.customer_id', 'communities.id', 'communities.name', 'communities.status']);

        foreach ($rows as $row) {
            $out[(int) $row->customer_id][] = ['id' => (int) $row->id, 'name' => (string) $row->name, 'status' => (string) $row->status];
        }

        return $out;
    }

    /**
     * @param  list<int>  $customerIds
     * @param  array{customers: bool, members: bool, communities: bool, contacts: bool}  $can
     * @return array<int, array{phone: string|null, communities: list<string>, dues: array{state: string, end_date: string|null}|null, last_visit: string|null}>
     */
    private function people(array $customerIds, array $can): array
    {
        if ($customerIds === []) {
            return [];
        }

        $phones = Customer::query()->whereIn('id', $customerIds)->pluck('phone', 'id');
        $ends = $can['members']
            ? DB::table('members')->whereIn('customer_id', $customerIds)->groupBy('customer_id')
                ->selectRaw('customer_id, MAX(end_date) as end_date')->pluck('end_date', 'customer_id')
            : null;
        $communities = $can['communities'] ? $this->communitiesOf($customerIds) : [];
        $visits = $this->activity->forCustomers($customerIds);

        $people = [];
        foreach ($customerIds as $id) {
            $end = $ends[$id] ?? null;
            $end = $end === null ? null : substr((string) $end, 0, 10);
            $people[$id] = [
                'phone' => $phones[$id] ?? null,
                'communities' => array_column($communities[$id] ?? [], 'name'),
                'dues' => $ends === null ? null : ['state' => $this->duesState($end), 'end_date' => $end],
                'last_visit' => $visits[$id]['last_visit'] ?? null,
            ];
        }

        return $people;
    }

    private function today(): string
    {
        return today()->toDateString();
    }
}
