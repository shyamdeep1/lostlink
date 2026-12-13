<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

class Category extends Model
{
    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'icon',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    public function getDisplayNameAttribute(): string
    {
        $key = 'messages.categories.'.Str::slug($this->name, '_');

        return Lang::has($key) ? __($key) : $this->name;
    }
}
