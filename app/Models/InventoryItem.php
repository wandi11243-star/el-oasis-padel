<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property int $id
 * @property string $name
 * @property string $category
 * @property string $unit
 * @property string|null $location
 * @property int $available_quantity
 * @property int $damaged_quantity
 * @property int $minimum_quantity
 * @property bool $is_active
 * @property string|null $notes
 */
class InventoryItem extends Model
{
    use LogsActivity;

    protected $fillable = ['name', 'category', 'unit', 'location', 'minimum_quantity', 'notes', 'is_active'];

    protected function casts(): array
    {
        return ['available_quantity' => 'integer', 'damaged_quantity' => 'integer', 'minimum_quantity' => 'integer', 'is_active' => 'boolean'];
    }

    /**
     * Keadaan stok untuk tampilan (BR-116), mengikuti "stok rendah" BR-96.
     *
     * @return 'inactive'|'out'|'low'|'ok'
     */
    public function stockState(): string
    {
        return match (true) {
            ! $this->is_active => 'inactive',
            $this->available_quantity > $this->minimum_quantity => 'ok',
            $this->available_quantity === 0 => 'out',
            default => 'low',
        };
    }

    /** @return HasMany<InventoryMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('inventory')->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
