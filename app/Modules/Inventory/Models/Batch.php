<?php

namespace App\Modules\Inventory\Models;

use App\Modules\Inventory\Enums\BatchStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property int $item_id
 * @property Carbon|null $manufacture_date
 * @property Carbon|null $expiry_date
 * @property BatchStatus $status
 */
class Batch extends Model
{
    protected $fillable = ['code', 'item_id', 'manufacture_date', 'expiry_date', 'status'];

    protected function casts(): array
    {
        return [
            'manufacture_date' => 'date',
            'expiry_date' => 'date',
            'status' => BatchStatus::class,
        ];
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
