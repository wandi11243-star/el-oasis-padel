<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\LegacyImportRunFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** @property int $id */
class LegacyImportRun extends Model
{
    /** @use HasFactory<LegacyImportRunFactory> */
    use HasFactory;

    protected $fillable = ['source', 'sha256', 'user_id', 'summary'];

    protected function casts(): array
    {
        return ['summary' => 'array'];
    }
}
