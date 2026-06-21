<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Request;

class AuditService
{
    /**
     * Log an audit entry for an entity.
     */
    public function log(Model $entity, string $action, ?array $oldValues = null, ?array $newValues = null): AuditLog
    {
        $user = auth()->user();

        $entityType = get_class($entity);

        // Get entity ID - handle if model has been saved or not
        $entityId = $entity->getKey() ?? ($newValues['id'] ?? null);

        return AuditLog::create([
            'user_type' => $user ? get_class($user) : null,
            'user_id' => $user?->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }

    /**
     * Log creation of a new entity.
     */
    public function logCreated(Model $entity, ?array $values = null): AuditLog
    {
        return $this->log($entity, 'created', null, $values ?? $entity->toArray());
    }

    /**
     * Log update of an entity.
     */
    public function logUpdated(Model $entity, ?array $oldValues = null, ?array $newValues = null): AuditLog
    {
        return $this->log($entity, 'updated', $oldValues, $newValues ?? $entity->toArray());
    }

    /**
     * Log deletion of an entity.
     */
    public function logDeleted(Model $entity, ?array $values = null): AuditLog
    {
        return $this->log($entity, 'deleted', $values ?? $entity->toArray(), null);
    }

    /**
     * Log view action (read-only, doesn't modify model).
     */
    public function logViewed(Model $entity): AuditLog
    {
        return $this->log($entity, 'viewed', null, null);
    }

    /**
     * Get logs for a specific entity.
     */
    public function getLogsForEntity(string $entityType, int $entityId)
    {
        return AuditLog::forEntity($entityType, $entityId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get logs by a specific user.
     */
    public function getLogsByUser(int $userId, ?string $from = null, ?string $to = null)
    {
        return AuditLog::byUser($userId)
            ->dateRange($from, $to)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get logs by entity type.
     */
    public function getLogsByEntityType(string $entityType, ?string $from = null, ?string $to = null)
    {
        return AuditLog::entityType($entityType)
            ->dateRange($from, $to)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get recent audit activity summary.
     */
    public function getRecentActivity(?int $limit = 50)
    {
        return AuditLog::orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }
}