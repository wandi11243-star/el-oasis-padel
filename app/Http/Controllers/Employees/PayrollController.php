<?php

declare(strict_types=1);

namespace App\Http\Controllers\Employees;

use App\Actions\Payroll\RunPayroll;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PayrollController extends Controller
{
    public function store(Request $request, RunPayroll $action): RedirectResponse
    {
        $request->validate(['period' => ['required', 'date_format:Y-m']], [], ['period' => 'periode gaji']);
        /** @var User $by */
        $by = $request->user();
        $action->handle($request->string('period')->toString(), $by);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Gaji berhasil dicatat ke pengeluaran.']);

        return back();
    }
}
