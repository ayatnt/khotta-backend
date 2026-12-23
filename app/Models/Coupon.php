<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'type', // 'percentage' أو 'fixed'
        'value',
        'min_total',
        'is_active',
        'expires_at',
        'usage_limit',
        'times_used',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'min_total' => 'decimal:2',
        'is_active' => 'boolean',
        'expires_at' => 'datetime',
        'times_used' => 'integer',
    ];

    // فحص شروط الكوبون
    public function isValidFor(float $subtotal): bool
    {
        if (!$this->is_active) return false;
        if ($this->expires_at && $this->expires_at->isPast()) return false;
        if ($this->usage_limit && $this->times_used >= $this->usage_limit) return false;
        if ($subtotal < $this->min_total) return false;
        return true;
    }
}