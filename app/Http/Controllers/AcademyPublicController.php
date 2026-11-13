<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Academy\SubmitAcademyInquiry;
use App\Services\Academy\PublicAcademyCatalogue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AcademyPublicController extends Controller
{
    public function index(PublicAcademyCatalogue $catalogue): Response|RedirectResponse
    {
        if (config('website.enabled')) {
            return redirect()->away(rtrim((string) config('website.url'), '/').'/#academy');
        }

        return Inertia::render('academy/Public', $catalogue->data());
    }

    public function store(Request $request, SubmitAcademyInquiry $submit): RedirectResponse
    {
        $submit->handle($request->all());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengajuan diterima. Admin Academy akan menghubungi Anda.']);

        return back()->with('academy_inquiry_sent', true);
    }
}
