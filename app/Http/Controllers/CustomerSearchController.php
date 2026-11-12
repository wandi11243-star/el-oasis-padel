<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Pencarian pelanggan untuk combobox di form booking/member (F1-05).
 */
class CustomerSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $term = trim($request->string('q')->toString());

        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $phone = Customer::normalizePhone($term);

        $customers = Customer::query()
            ->where(fn ($q) => $q
                ->where('name', 'like', "%{$term}%")
                ->when($phone !== null && strlen($phone) >= 4, fn ($q2) => $q2->orWhere('phone', 'like', "%{$phone}%")))
            ->withCount('reservations')
            ->orderByDesc('reservations_count')
            ->limit(8)
            ->get(['id', 'name', 'phone']);

        return response()->json($customers->map(fn (Customer $c) => [
            'id' => $c->id,
            'name' => $c->name,
            'phone' => $c->phone,
            'reservations_count' => $c->reservations_count,
        ]));
    }
}
