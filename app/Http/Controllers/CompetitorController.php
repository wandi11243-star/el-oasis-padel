<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Competitor;
use App\Models\Court;
use App\Models\PriceSlot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pendataan kompetitor padel di sekitar El Oasis (BR-127): lokasi, lapangan,
 * jam buka, harga per jam, fasilitas, dan kontak, dibandingkan dengan El Oasis.
 */
class CompetitorController extends Controller
{
    public function index(Request $request): Response
    {
        $order = array_flip(Competitor::STATUSES);

        $competitors = Competitor::query()->get()
            ->sortBy([
                fn (Competitor $a, Competitor $b): int => $order[$a->status] <=> $order[$b->status],
                fn (Competitor $a, Competitor $b): int => ($a->distance_km ?? PHP_FLOAT_MAX) <=> ($b->distance_km ?? PHP_FLOAT_MAX),
                fn (Competitor $a, Competitor $b): int => strcasecmp($a->name, $b->name),
            ])
            ->values()
            ->map(fn (Competitor $c): array => [
                'id' => $c->id,
                'name' => $c->name,
                'status' => $c->status,
                'area' => $c->area,
                'address' => $c->address,
                'maps_url' => $c->maps_url,
                'distance_km' => $c->distance_km,
                'courts_count' => $c->courts_count,
                'court_type' => $c->court_type,
                'open_time' => $c->open_time,
                'close_time' => $c->close_time,
                'offpeak_price' => $c->offpeak_price,
                'peak_price' => $c->peak_price,
                'facilities' => $c->facilities ?? [],
                'phone' => $c->phone,
                'instagram' => $c->instagram,
                'website' => $c->website,
                'opened_on' => $c->opened_on?->toDateString(),
                'checked_on' => $c->checked_on?->toDateString(),
                'membership_promos' => $c->membership_promos ?? [],
                'membership_coaches' => $c->membership_coaches ?? [],
                'notes' => $c->notes,
            ]);

        return Inertia::render('competitors/Index', [
            'competitors' => $competitors,
            'elOasis' => [
                'courts_count' => Court::query()->where('is_active', true)->count(),
                'offpeak_price' => PriceSlot::query()->min('weekday_price'),
                'peak_price' => PriceSlot::query()->max('weekend_price'),
            ],
            'can' => ['manage' => (bool) $request->user()?->can('competitor.manage')],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Competitor::query()->create($this->validated($request) + ['created_by' => $request->user()?->id]);

        return $this->toast(__('Kompetitor tersimpan.'));
    }

    public function update(Request $request, Competitor $competitor): RedirectResponse
    {
        $competitor->update($this->validated($request));

        return $this->toast(__('Data kompetitor diperbarui.'));
    }

    public function destroy(Competitor $competitor): RedirectResponse
    {
        $competitor->delete();

        return $this->toast(__('Kompetitor dihapus.'), 'info');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'status' => ['required', Rule::in(Competitor::STATUSES)],
            'area' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'maps_url' => ['nullable', 'url:https', 'max:500'],
            'distance_km' => ['nullable', 'numeric', 'between:0,999'],
            'courts_count' => ['nullable', 'integer', 'between:0,100'],
            'court_type' => ['nullable', Rule::in(Competitor::COURT_TYPES)],
            'open_time' => ['nullable', 'date_format:H:i'],
            'close_time' => ['nullable', 'date_format:H:i'],
            'offpeak_price' => ['nullable', 'integer', 'between:0,100000000'],
            'peak_price' => ['nullable', 'integer', 'between:0,100000000'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['string', 'distinct', Rule::in(Competitor::FACILITIES)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[+\d ().-]+$/'],
            'instagram' => ['nullable', 'string', 'max:150', 'regex:/^(@?[A-Za-z0-9_.]+|https:\/\/\S+)$/'],
            'website' => ['nullable', 'url:https', 'max:255'],
            'opened_on' => ['nullable', 'date_format:Y-m-d'],
            'checked_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'membership_promos' => ['sometimes', 'array', 'list'],
            'membership_promos.*' => ['required', 'string', 'max:2000'],
            'membership_coaches' => ['sometimes', 'array', 'list', 'max:20'],
            'membership_coaches.*.name' => ['required', 'string', 'max:100'],
            'membership_coaches.*.price_per_session' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ], [
            'phone.regex' => __('Nomor telepon hanya boleh berisi angka, spasi, +, -, titik, dan tanda kurung.'),
            'instagram.regex' => __('Isi Instagram dengan @namaakun atau tautan https.'),
            'maps_url.url' => __('Tautan Google Maps harus diawali https://.'),
            'website.url' => __('Website harus diawali https://.'),
        ], [
            'name' => 'nama tempat',
            'area' => 'kawasan',
            'address' => 'alamat',
            'maps_url' => 'tautan Google Maps',
            'distance_km' => 'jarak',
            'courts_count' => 'jumlah lapangan',
            'court_type' => 'jenis lapangan',
            'open_time' => 'jam buka',
            'close_time' => 'jam tutup',
            'offpeak_price' => 'harga jam sepi',
            'peak_price' => 'harga jam ramai',
            'phone' => 'nomor telepon',
            'opened_on' => 'tanggal buka',
            'checked_on' => 'tanggal dicek',
            'membership_promos' => 'daftar promo membership',
            'membership_promos.*' => 'promo membership',
            'membership_coaches' => 'daftar coach membership',
            'membership_coaches.*.name' => 'nama coach',
            'membership_coaches.*.price_per_session' => 'harga per sesi coach',
            'notes' => 'catatan',
        ]);

        $data['facilities'] = array_values($data['facilities'] ?? []);
        if (array_key_exists('membership_coaches', $data)) {
            // Bentuk tetap {name, price_per_session}; harga integer Rupiah atau null.
            $data['membership_coaches'] = array_map(fn (array $coach): array => [
                'name' => trim((string) $coach['name']),
                'price_per_session' => isset($coach['price_per_session']) ? (int) $coach['price_per_session'] : null,
            ], $data['membership_coaches'] ?? []);
        }

        return $data;
    }

    private function toast(string $message, string $type = 'success'): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return back();
    }
}
