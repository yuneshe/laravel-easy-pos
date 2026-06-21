<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class AuditLog extends Model
{
    protected $fillable = [
        'user_type',
        'user_id',
        'action',
        'entity_type',
        'entity_id',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    protected $appends = [
        'user_name',
        'entity_name',
        'changes_summary',
    ];

    public function getChangesSummaryAttribute(): ?string
    {
        $old = $this->old_values;
        $new = $this->new_values;

        if (!$old && !$new) {
            return null;
        }

        // For created: show new values
        if ($this->action === 'created' && $new) {
            return $this->formatValues($new);
        }

        // For deleted: show old values
        if ($this->action === 'deleted' && $old) {
            return $this->formatValues($old);
        }

        // For updated: show changed fields
        if ($this->action === 'updated' && $old && $new) {
            $changes = [];
            foreach ($new as $key => $newValue) {
                if (isset($old[$key]) && $old[$key] !== $newValue) {
                    $oldVal = is_array($old[$key]) ? json_encode($old[$key]) : (string) $old[$key];
                    $newVal = is_array($newValue) ? json_encode($newValue) : (string) $newValue;
                    $changes[] = "{$key}: {$oldVal} → {$newVal}";
                }
            }
            return empty($changes) ? null : implode(', ', $changes);
        }

        return null;
    }

    protected function formatValues(array $values): string
    {
        $display = [];
        foreach ($values as $key => $value) {
            // Skip common unnecessary fields
            if (in_array($key, ['updated_at', 'created_at', 'password', 'remember_token'])) {
                continue;
            }
            $display[] = "{$key}: " . (is_array($value) ? json_encode($value) : $value);
        }
        return implode(', ', $display);
    }

    public function getUser()
    {
        try {
            $type = $this->user_type;
            if ($type && $this->user_id) {
                return $type::find($this->user_id);
            }
        } catch (\Throwable $e) {
            // Ignore
        }
        return null;
    }

    public function getUserNameAttribute()
    {
        $user = $this->getUser();
        return $user ? $user->name ?? $user->email ?? 'Unknown' : 'System';
    }

    public function getEntityNameAttribute()
    {
        $type = class_basename($this->entity_type);
        $id = $this->entity_id;

        if (!$type || !$id) {
            return "{$this->entity_type} #{$this->entity_id}";
        }

        // Try to load entity and get name based on type
        try {
            $model = $this->entity_type::find($id);
            if (!$model) {
                return "{$type} #{$id}";
            }

            if ($type === 'Order') {
                return "Order #{$id} ({$model->total_price})";
            }
            if ($type === 'Product') {
                return $model->name ?? "Product #{$id}";
            }
            if ($type === 'Customer') {
                return "{$model->first_name} {$model->last_name}";
            }
            if ($type === 'InventoryMovement') {
                return "{$model->product?->name} - {$model->type}";
            }

            return "{$type} #{$id}";
        } catch (\Throwable $e) {
            return "{$type} #{$id}";
        }
    }

    public function getEntity()
    {
        try {
            $type = $this->entity_type;
            if ($type && $this->entity_id) {
                return $type::find($this->entity_id);
            }
        } catch (\Throwable $e) {
            // Ignore
        }
        return null;
    }

    public function scopeForEntity(Builder $query, string $entityType, int $entityId)
    {
        return $query->where('entity_type', $entityType)
            ->where('entity_id', $entityId);
    }

    public function scopeByUser(Builder $query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeEntityType(Builder $query, string $entityType)
    {
        return $query->where('entity_type', $entityType);
    }

    public function scopeActions(Builder $query, array $actions)
    {
        return $query->whereIn('action', $actions);
    }

    public function scopeDateRange(Builder $query, ?string $from, ?string $to)
    {
        return $query->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to));
    }

    public static function getActionLabel(string $action): string
    {
        return match ($action) {
            'created' => 'Created',
            'updated' => 'Updated',
            'deleted' => 'Deleted',
            'viewed' => 'Viewed',
            default => ucfirst($action),
        };
    }

    public static function getEntityTypes(): array
    {
        return [
            'App\Models\Order' => 'Orders',
            'App\Models\Product' => 'Products',
            'App\Models\Customer' => 'Customers',
            'App\Models\InventoryMovement' => 'Inventory',
        ];
    }
}