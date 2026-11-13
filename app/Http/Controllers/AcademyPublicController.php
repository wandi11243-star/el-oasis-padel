<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Academy\SubmitAcademyInquiry;
use App\Models\AcademyPackage;
use App\Models\AcademyProgram;
use App\Models\AcademySetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AcademyPublicController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('academy/Public', [
            'settings' => AcademySetting::query()->find(1)?->only(['tagline', 'address', 'instagram', 'policies']),
            'programs' => AcademyProgram::query()->get(['id', 'name', 'audience', 'focus', 'is_active']),
            'packages' => AcademyPackage::query()->where('is_active', true)->get(['id', 'name', 'kind', 'sessions', 'makeup_quota', 'price', 'description']),
        ]);
    }

    public function store(Request $request, SubmitAcademyInquiry $submit): RedirectResponse
    {
        $submit->handle($request->all());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengajuan diterima. Admin Academy akan menghubungi Anda.']);

        return back()->with('academy_inquiry_sent', true);
    }
}
