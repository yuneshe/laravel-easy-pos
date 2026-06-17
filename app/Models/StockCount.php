<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockCount extends Model
{
    protected $fillable = [
        'product_id',
        'counted_at',
        'system_quantity',
        'counted_quantity',
        'variance_quantity',
        'reason',
        'approved_by',
        'created_by',
    ];

    protected $appends = [
        'title',
    ];

    protected $casts = [
        'counted_at' => 'datetime',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Human readable title for Filament UI:
     * "Count #ID - [Product Name] - [yyyy-mm-dd]"
     */
    public function getTitleAttribute(): string
    {
        $productName = $this->product?->name ?? __('inventory.unknown_product');

        $date = $this->counted_at?->format('Y-m-d');
        $date = $date ?: __('inventory.unknown_date');

        return sprintf('Count #%d - %s - %s', $this->id, $productName, $date);
    }
}

