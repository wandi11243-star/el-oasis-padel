<?php

declare(strict_types=1);

namespace App\Actions\Academy;

use App\Models\AcademyRequest;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class SubmitAcademyInquiry
{
    /**
     * Public inquiry never provisions a user or enrollment.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): AcademyRequest
    {
        $d = Validator::make($data, [
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^(?:\+?62|0)8[0-9\s-]{7,18}$/'],
            'experience' => ['required', 'string', 'max:255'],
            'package_id' => ['required', 'integer', Rule::exists('academy_packages', 'id')->where('is_active', true)],
        ])->validate();

        return AcademyRequest::query()->create($d + ['type' => 'prospect', 'status' => 'pending']);
    }
}
