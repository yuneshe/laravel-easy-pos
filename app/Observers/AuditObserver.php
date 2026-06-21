<?php

namespace App\Observers;

use App\Services\AuditService;
use App\Services\SyncService;
use Illuminate\Database\Eloquent\Model;

class AuditObserver
{
    public function __construct(
        protected AuditService $audit,
        protected SyncService $sync
    ) {}

    public function created(Model $model): void
    {
        $this->audit->logCreated($model);

        // Auto-sync orders when created (non-blocking)
        if ($model instanceof \App\Models\Order) {
            try {
                $this->sync->syncOrder($model);
            } catch (\Exception $e) {
                // Log but don't fail order creation
                \Illuminate\Support\Facades\Log::warning('Auto-sync failed: ' . $e->getMessage());
            }
        }
    }

    public function updated(Model $model): void
    {
        // Only log if there are actual changes
        if ($model->wasChanged()) {
            $oldValues = $model->getOriginal();
            $newValues = $model->getChanges();
            $this->audit->logUpdated($model, $oldValues, $newValues);
        }
    }

    public function deleted(Model $model): void
    {
        $this->audit->logDeleted($model);
    }

    public function retrieved(Model $model): void
    {
        // Uncomment to log views (can generate high volume)
        // $this->audit->logViewed($model);
    }
}