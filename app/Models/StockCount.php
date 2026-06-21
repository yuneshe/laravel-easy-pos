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
        'counted_by',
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

    protected static function booted()
    {
        static::creating(function (StockCount $stockCount) {
            // Auto-calculate system_quantity from inventory_movements ledger
            $stock = \Illuminate\Support\Facades\DB::table('inventory_movements')
                ->where('product_id', $stockCount->product_id)
                ->selectRaw("
                    SUM(
                        CASE
                            WHEN type = 'inbound' THEN quantity
                            WHEN type = 'outbound' THEN -quantity
                            WHEN type = 'adjustment' THEN quantity
                            ELSE 0
                        END
                    ) as current_stock
                ")
                ->value('current_stock');

            $stockCount->system_quantity = (float) ($stock ?? 0);

            // Auto-calculate variance only if counted_quantity is provided
            if ($stockCount->counted_quantity !== null) {
                $stockCount->variance_quantity = $stockCount->counted_quantity - $stockCount->system_quantity;
            }
        });

        static::updating(function (StockCount $stockCount) {
            // Recalculate variance if counted_quantity changed
            if ($stockCount->isDirty('counted_quantity')) {
                // Recalculate system_quantity from ledger
                $stock = \Illuminate\Support\Facades\DB::table('inventory_movements')
                    ->where('product_id', $stockCount->product_id)
                    ->selectRaw("
                        SUM(
                            CASE
                                WHEN type = 'inbound' THEN quantity
                                WHEN type = 'outbound' THEN -quantity
                                WHEN type = 'adjustment' THEN quantity
                                ELSE 0
                            END
                        ) as current_stock
                    ")
                    ->value('current_stock');

                $stockCount->system_quantity = (float) ($stock ?? 0);
                $stockCount->variance_quantity = $stockCount->counted_quantity - $stockCount->system_quantity;
            }
        });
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

