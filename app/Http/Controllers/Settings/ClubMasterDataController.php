<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Models\Court;
use App\Models\CourtBlock;
use App\Models\Holiday;
use App\Models\Reservation;
use App\Models\TransactionCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * M11 — CRUD sederhana master data: lapangan, hari libur, kategori transaksi.
 * Semua route di bawah middleware `can:settings.operational`.
 * Perubahan tercatat otomatis lewat LogsActivity di masing-masing model.
 */
class ClubMasterDataController extends Controller
{
    // ---------- Lapangan ----------

    public function storeCourt(Request $request): RedirectResponse
    {
        Court::query()->create($this->courtData($request) + [
            'sort_order' => (int) Court::query()->max('sort_order') + 1,
        ]);

        return $this->ok(__('Lapangan ditambahkan.'));
    }

    public function updateCourt(Request $request, Court $court): RedirectResponse
    {
        $court->update($this->courtData($request, $court));

        return $this->ok(__('Lapangan diperbarui.'));
    }

    public function destroyCourt(Court $court): RedirectResponse
    {
        if (Reservation::withTrashed()->where('court_id', $court->id)->exists()
            || CourtBlock::query()->where('court_id', $court->id)->exists()) {
            throw ValidationException::withMessages([
                'court' => __('Lapangan punya riwayat reservasi atau blokir — nonaktifkan saja.'),
            ]);
        }

        $court->delete();

        return $this->ok(__('Lapangan dihapus.'));
    }

    // ---------- Hari libur ----------

    public function storeHoliday(Request $request): RedirectResponse
    {
        Holiday::query()->create($request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'unique:holidays,date'],
            'name' => ['required', 'string', 'max:100'],
        ], ['date.unique' => __('Tanggal ini sudah terdaftar sebagai hari libur.')]));

        return $this->ok(__('Hari libur ditambahkan.'));
    }

    public function destroyHoliday(Holiday $holiday): RedirectResponse
    {
        $holiday->delete();

        return $this->ok(__('Hari libur dihapus.'));
    }

    // ---------- Kategori transaksi ----------

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'type' => ['required', Rule::enum(TransactionType::class)],
        ]);

        $base = Str::slug($data['name'], '_') ?: 'kategori';
        $slug = $base;
        for ($i = 2; TransactionCategory::query()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}_{$i}";
        }

        TransactionCategory::query()->create($data + [
            'slug' => $slug,
            'is_system' => false,
            'sort_order' => (int) TransactionCategory::query()->max('sort_order') + 1,
        ]);

        return $this->ok(__('Kategori ditambahkan.'));
    }

    public function updateCategory(Request $request, TransactionCategory $category): RedirectResponse
    {
        $category->update($request->validate([
            'name' => ['required', 'string', 'max:60'],
        ]));

        return $this->ok(__('Kategori diperbarui.'));
    }

    public function destroyCategory(TransactionCategory $category): RedirectResponse
    {
        if ($category->is_system) {
            throw ValidationException::withMessages(['category' => __('Kategori sistem tidak bisa dihapus.')]);
        }

        if ($category->transactions()->exists()) {
            throw ValidationException::withMessages(['category' => __('Kategori sudah dipakai transaksi.')]);
        }

        $category->delete();

        return $this->ok(__('Kategori dihapus.'));
    }

    /**
     * @return array{name: string, type: string|null, is_active: bool}
     */
    private function courtData(Request $request, ?Court $court = null): array
    {
        /** @var array{name: string, type: string|null, is_active: bool} $data */
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('courts', 'name')->ignore($court?->id)],
            'type' => ['nullable', 'string', 'max:30'],
            'is_active' => ['required', 'boolean'],
        ]);

        return $data;
    }

    private function ok(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
