<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ChatRoomType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatRoom extends Model
{
    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'type',
        'item_id',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'type' => ChatRoomType::class,
    ];

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'room_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
