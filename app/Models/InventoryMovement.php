<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryMovement extends Model
{
    protected $fillable = [
        'product_id',
        'type',
        'quantity',
        'reference_type',
        'reference_id',
        'reason',
        'notes',
        'created_by',
    ];

    protected $appends = [
        'title',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Human readable title for Filament UI:
     * "[Product Name] - [Type] (#ID)"
     */
    public function getTitleAttribute(): string
    {
        $productName = $this->product?->name ?? __('inventory.unknown_product');

        $type = (string) ($this->type ?? '');
        $typeLabel = $type !== '' ? $type : __('inventory.unknown_type');

        return sprintf('%s - %s (#%d)', $productName, $typeLabel, $this->id);
    }
}

