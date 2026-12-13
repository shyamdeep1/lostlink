<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ClaimStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Claim extends Model
{
    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'claimant_id',
        'message',
        'status',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'status' => ClaimStatus::class,
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function claimant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'claimant_id');
    }
}
