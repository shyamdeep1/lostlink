<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ItemStatus;
use App\Enums\ItemType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'category_id',
        'type',
        'title',
        'description',
        'location',
        'lat',
        'lng',
        'date_occurred',
        'status',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'type' => ItemType::class,
        'status' => ItemStatus::class,
        'date_occurred' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ItemImage::class);
    }

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }
}
