<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemImage extends Model
{
    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'path',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
