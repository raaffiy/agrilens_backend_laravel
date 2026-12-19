<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Module extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'image',
        'title',
        'category',
        'short_desc',
        'long_desc',
        'benefits',
        'planting_steps',
        'care_tips',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
