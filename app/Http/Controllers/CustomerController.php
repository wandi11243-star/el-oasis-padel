<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Services\Customers\CustomerMetricsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * M3 — Pelanggan (F1-05). No. HP dinormalisasi ke 08… & unik.
 */
class CustomerController extends Controller
{
    public function index(Request $request, CustomerMetricsService $metrics): Response
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $term = $filters['q'] ?? null;
        $phone = $term ? Customer::normalizePhone($term) : null;

        $customers = $metrics->query()
            ->when($term, fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")
                ->when($phone !== null && strlen($phone) >= 4, fn ($w2) => $w2->orWhere('phone', 'like', "%{$phone}%"))))
            ->orderBy('name')
            ->paginate(25)->withQueryString()
            ->through(fn (Customer $c): array => [
                'id' => $c->id,
                'name' => $c->name,
                'phone' => $c->phone,
                'email' => $c->email,
                'notes' => $c->notes,
                'reservations_count' => (int) $c->getAttribute('reservations_count'),
                'no_show_count' => (int) $c->getAttribute('no_show_count'),
                'total_spent' => (int) $c->getAttribute('total_spent'),
                'last_booking' => $c->getAttribute('last_booking'),
            ]);

        return Inertia::render('customers/Index', [
            'customers' => $customers,
            'filters' => $filters,
            'canManage' => (bool) $request->user()?->can('customer.manage'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Customer::query()->create($this->validated($request));

        return $this->toast(__('Pelanggan ditambahkan.'));
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $customer->update($this->validated($request, $customer));

        return $this->toast(__('Pelanggan diperbarui.'));
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        if ($customer->reservations()->withTrashed()->exists() || $customer->members()->exists()) {
            throw ValidationException::withMessages([
                'customer' => __('Pelanggan punya riwayat booking atau member dan tidak bisa dihapus.'),
            ]);
        }

        $customer->delete();

        return $this->toast(__('Pelanggan dihapus.'), 'info');
    }

    /**
     * @return array{name: string, phone: string|null, email: string|null, notes: string|null}
     */
    private function validated(Request $request, ?Customer $customer = null): array
    {
        $request->merge(['phone' => Customer::normalizePhone($request->string('phone')->toString() ?: null)]);

        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('customers', 'phone')->ignore($customer?->id)],
            'email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], ['phone.unique' => __('No. HP ini sudah terdaftar untuk pelanggan lain.')], ['name' => 'nama', 'phone' => 'no. HP']);

        return [
            'name' => $request->string('name')->trim()->toString(),
            'phone' => $request->input('phone'),
            'email' => $request->filled('email') ? $request->string('email')->toString() : null,
            'notes' => $request->filled('notes') ? $request->string('notes')->toString() : null,
        ];
    }

    private function toast(string $message, string $type = 'success'): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return back();
    }
}
