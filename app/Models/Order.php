<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    public const GATES = [
        'gate_1',
        'gate_2',
        'gate_3',
        'indomaret_podomoro',
        'alfamidi_podomoro',
    ];

    public static function pickupPrefix(string $gateCode): string
    {
        return match ($gateCode) {
            'gate_1' => 'G1',
            'gate_2' => 'G2',
            'gate_3' => 'G3',
            'indomaret_podomoro' => 'IDM',
            'alfamidi_podomoro' => 'AFM',
            default => 'COD',
        };
    }

    protected $fillable = [
        'order_code',
        'buyer_id',
        'seller_id',
        'gate_code',
        'meetup_note',
        'pickup_code',
        'payment_method',
        'payment_status',
        'buyer_phone',
        'total_amount',
        'status',
        'notes',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(SellerProfile::class, 'seller_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}

