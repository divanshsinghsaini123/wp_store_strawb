<?php
declare(strict_types=1);

namespace SmacksSI\Importer;

if (!defined('ABSPATH')) { exit; }


/**
 * Cancel / delete operations.
 *
 * Three flows:
 *   - cancel: stop a running import (immediate, no batching needed)
 *   - deleteRecord: remove just the history row (immediate)
 *   - startDeleteWithEntities: queues batch jobs to delete entities, returns immediately
 *
 * The "delete with entities" path mirrors the import path - it batches work
 * through Action Scheduler so the UI can poll for progress instead of staring
 * at a spinner. Each batch deletes 50 entities.
 */
final class ImportCanceller
{
    /** Per-batch entity count for deletion */
    public const DELETE_BATCH_SIZE = 50;

    private ImportRepository $repo;

    public function __construct()
    {
        $this->repo = new ImportRepository();
    }

    public function cancel(int $import_id): bool
    {
        $import = $this->repo->getImport($import_id);
        if (!$import) return false;

        if (function_exists('as_unschedule_all_actions')) {
            as_unschedule_all_actions(
                \SmacksSI\Queue\QueueManager::HOOK_PROCESS_BATCH,
                null,
                'simpleimport'
            );
        }

        $this->repo->updateImport($import_id, ['status' => 'cancelled']);

        if (function_exists('smackssi_log')) {
            smackssi_log("Cancelled import #{$import_id}");
        }
        return true;
    }

    public function deleteRecord(int $import_id): bool
    {
        $import = $this->repo->getImport($import_id);
        if (!$import) return false;

        if ($import['status'] === 'running' || $import['status'] === 'pending') {
            $this->cancel($import_id);
        }

        if (!empty($import['source_file']) && file_exists($import['source_file'])) {
            wp_delete_file($import['source_file']);
        }

        $this->repo->deleteImport($import_id);

        if (function_exists('smackssi_log')) {
            smackssi_log("Deleted import record #{$import_id}");
        }
        return true;
    }

    /**
     * Start the entity-deletion process. Queues batch jobs, returns immediately.
     * The caller (UI) should poll the import record for progress.
     *
     * Returns the total number of entities scheduled for deletion.
     */
    public function startDeleteWithEntities(int $import_id): int
    {
        $import = $this->repo->getImport($import_id);
        if (!$import) return 0;

        // Cancel first if still running
        if ($import['status'] === 'running' || $import['status'] === 'pending') {
            $this->cancel($import_id);
        }

        $total = $this->repo->countRemainingEntities($import_id);

        if ($total === 0) {
            // Nothing to delete - just remove the record
            $this->deleteRecord($import_id);
            return 0;
        }

        if (!function_exists('as_schedule_single_action')) {
            // No Action Scheduler - fall back to inline (rare, but handle it)
            if (function_exists('smackssi_log')) {
                smackssi_log('Action Scheduler missing - falling back to inline delete');
            }
            $this->deleteAllInline($import_id, $import['content_type'] ?? 'product');
            return $total;
        }

        // Mark the import as "deleting" and reuse total/processed counters for progress
        $this->repo->updateImport($import_id, [
            'status' => 'deleting',
            'total_rows' => $total,
            'processed_rows' => 0,
            'success_rows' => 0,
            'failed_rows' => 0,
        ]);

        // Schedule batches
        $batches = (int) ceil($total / self::DELETE_BATCH_SIZE);
        for ($i = 0; $i < $batches; $i++) {
            as_schedule_single_action(
                time() + $i,
                \SmacksSI\Queue\QueueManager::HOOK_PROCESS_DELETE_BATCH,
                [$import_id],
                'simpleimport'
            );
        }

        if (function_exists('smackssi_log')) {
            smackssi_log("Scheduled deletion of {$total} entities from import #{$import_id} ({$batches} batches)");
        }

        return $total;
    }

    /**
     * Process one batch of entity deletions. Called by Action Scheduler.
     */
    public function processDeleteBatch(int $import_id): void
    {
        $import = $this->repo->getImport($import_id);
        if (!$import) return;

        // Bail if user cancelled or status changed
        if ($import['status'] !== 'deleting') {
            if (function_exists('smackssi_log')) {
                smackssi_log("Delete batch skipped for #{$import_id}: status is {$import['status']}");
            }
            return;
        }

        $content_type = $import['content_type'] ?? 'product';
        $ids = $this->repo->getEntityIdBatch($import_id, self::DELETE_BATCH_SIZE);

        foreach ($ids as $id) {
            $ok = $this->deleteEntity($id, $content_type);
            // Remove the mapping row regardless of success (entity may already be gone)
            $this->repo->deleteMapping($import_id, $id);
            $this->repo->incrementCounter($import_id, 'processed_rows');
            if ($ok) {
                $this->repo->incrementCounter($import_id, 'success_rows');
            } else {
                $this->repo->incrementCounter($import_id, 'failed_rows');
            }
        }

        // Done? If no entities remain, finalize.
        $remaining = $this->repo->countRemainingEntities($import_id);
        if ($remaining === 0) {
            $this->finalizeDeletion($import_id);
        }
    }

    /**
     * Called when all delete batches are done.
     * Removes the source file, the import record itself, and the log.
     */
    private function finalizeDeletion(int $import_id): void
    {
        $import = $this->repo->getImport($import_id);
        if (!$import) return;

        if (!empty($import['source_file']) && file_exists($import['source_file'])) {
            wp_delete_file($import['source_file']);
        }

        // Mark completed (so the UI shows the final stats one more poll cycle)
        // before the record disappears
        $this->repo->updateImport($import_id, ['status' => 'deleted']);

        if (function_exists('smackssi_log')) {
            smackssi_log("Finalizing deletion of import #{$import_id}");
        }

        // Remove the record immediately. We previously scheduled a 5-second
        // delay via Action Scheduler so the UI could see the final state once
        // more, but that left orphaned records if AS jobs got lost (e.g. plugin
        // reinstall before the job fired). Direct removal is more reliable -
        // the UI will see the 404 on its next poll and drop the import from the list.
        $this->repo->deleteImport($import_id);
        if (function_exists('smackssi_log')) {
            smackssi_log("Removed import record #{$import_id}");
        }
    }

    /**
     * Called by Action Scheduler 5 seconds after deletion completes.
     * Wipes the import record so the list stops showing it.
     */
    public function finalizeRemove(int $import_id): void
    {
        $this->repo->deleteImport($import_id);
        if (function_exists('smackssi_log')) {
            smackssi_log("Removed import record #{$import_id}");
        }
    }

    /**
     * Fallback path: no Action Scheduler available, delete everything inline.
     */
    private function deleteAllInline(int $import_id, string $content_type): void
    {
        $ids = $this->repo->getImportedEntityIds($import_id);
        foreach ($ids as $id) {
            $this->deleteEntity($id, $content_type);
        }
        $import = $this->repo->getImport($import_id);
        if ($import && !empty($import['source_file']) && file_exists($import['source_file'])) {
            wp_delete_file($import['source_file']);
        }
        $this->repo->deleteImport($import_id);
    }

    private function deleteEntity(int $id, string $content_type): bool
    {
        if ($id <= 0) return false;

        // If the entity is already gone (e.g. a variation cascade-deleted when
        // its parent product was removed), count this as a successful deletion -
        // the desired end state (the entity not existing) is already met.
        if (!get_post($id)) {
            return true;
        }

        switch ($content_type) {
            case 'product':
                if (function_exists('wc_get_product')) {
                    $product = wc_get_product($id);
                    if ($product) {
                        // WC_Product::delete returns the id on success, 0/false on failure.
                        // A variable product's variations cascade-delete here.
                        $result = $product->delete(true);
                        return $result !== false && $result !== 0;
                    }
                }
                return (bool) wp_delete_post($id, true);

            case 'media':
                return (bool) wp_delete_attachment($id, true);

            case 'post':
            case 'page':
            case 'cpt':
            default:
                return (bool) wp_delete_post($id, true);
        }
    }
}
