<?php

declare(strict_types=1);

namespace App\Services\Academy;

use App\Models\AcademyPackage;
use App\Models\AcademyProgram;
use App\Models\AcademySetting;

final class PublicAcademyCatalogue
{
    /** @return array<string, mixed> */
    public function data(): array
    {
        return [
            'settings' => AcademySetting::query()->find(1)?->only(['tagline', 'address', 'instagram', 'policies']),
            'programs' => AcademyProgram::query()->where('is_active', true)->get(['id', 'name', 'audience', 'focus', 'is_active']),
            'packages' => AcademyPackage::query()->where('is_active', true)->where(fn ($query) => $query->whereNull('program_id')->orWhereIn('program_id', AcademyProgram::query()->where('is_active', true)->select('id')))->get(['id', 'name', 'kind', 'sessions', 'makeup_quota', 'price', 'description']),
        ];
    }
}
