<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
        'target_role' => 'string',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true)
                     ->where(function ($q) {
                         $q->whereNull('starts_at')
                           ->whereNull('ends_at')
                           ->orWhere('starts_at', '<=', now())
                           ->where('ends_at', '>=', now());
                     });
    }
}
