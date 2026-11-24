<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Community extends Model
{
    use SoftDeletes;

    public const array STATUSES = ['prospek', 'aktif', 'jarang', 'nonaktif'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'routine_days' => 'array',
            'usual_venues' => 'array',
            'needs' => 'array',
        ];
    }
}
