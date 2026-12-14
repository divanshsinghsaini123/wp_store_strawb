<?php
declare(strict_types=1);

namespace SmacksSI\Queue;

if (!defined('ABSPATH')) { exit; }


use SmacksSI\Adapters\CsvAdapter;
use SmacksSI\Importer\FieldMapper;
use SmacksSI\Importer\ImportRepository;
use SmacksSI\Importer\WooCommerceWriter;
use SmacksSI\Importer\WordPressWriter;
use SmacksSI\Importer\MediaWriter;
use SmacksSI\Model\Product;
use SmacksSI\Model\Post;
use SmacksSI\Model\Media;

/**
 * Background processing via Action Scheduler.
 * Dispatches each row to the right writer based on the import's content_type.
 */
final class QueueManager
{
    public const HOOK_PROCESS_BATCH = 'smackssi/process_batch';
    public const HOOK_PROCESS_DELETE_BATCH = 'smackssi/process_delete_batch';
    public const HOOK_FINALIZE_DELETE = 'smackssi/finalize_delete';

    /** Default rows-per-batch. Per-import setting overrides this. */
    public const DEFAULT_BATCH_SIZE = 50;
    /** Sanity bounds - users picking values outside this get clamped. */
    public const MIN_BATCH_SIZE = 1;
    public const MAX_BATCH_SIZE = 1000;

    /**
     * Resolve the batch size to use for a given import. Reads
     * settings.batch_size if present; otherwise reads the global
     * last-used default; finally falls back to DEFAULT_BATCH_SIZE.
     * Clamped to [MIN, MAX].
     */
    public static function resolveBatchSize(?array $importSettings = null): int
    {
        $size = null;
        if (is_array($importSettings) && isset($importSettings['batch_size'])) {
            $size = (int) $importSettings['batch_size'];
        }
        if ($size === null || $size <= 0) {
            $globalDefault = (int) get_option('smackssi_default_batch_size', 0);
            if ($globalDefault > 0) {
                $size = $globalDefault;
            }
        }
        if ($size === null || $size <= 0) {
            $size = self::DEFAULT_BATCH_SIZE;
        }
        return max(self::MIN_BATCH_SIZE, min(self::MAX_BATCH_SIZE, $size));
    }

    public function register(): void
    {
        add_action(self::HOOK_PROCESS_BATCH, [$this, 'processBatch'], 10, 2);
        add_action(self::HOOK_PROCESS_DELETE_BATCH, [$this, 'processDeleteBatch'], 10, 1);
        add_action(self::HOOK_FINALIZE_DELETE, [$this, 'finalizeDelete'], 10, 1);
    }

    public function processDeleteBatch(int $import_id): void
    {
        (new \SmacksSI\Importer\ImportCanceller())->processDeleteBatch($import_id);
    }

    public function finalizeDelete(int $import_id): void
    {
        (new \SmacksSI\Importer\ImportCanceller())->finalizeRemove($import_id);
    }

    public function enqueueImport(int $import_id): void
    {
        if (function_exists('smackssi_log')) smackssi_log("enqueueImport({$import_id})");

        $repo = new ImportRepository();
        $import = $repo->getImport($import_id);
        if (!$import) {
            if (function_exists('smackssi_log')) smackssi_log("Import {$import_id} not found");
            return;
        }

        $total = (int) $import['total_rows'];
        if ($total === 0) {
            $repo->updateImport($import_id, ['status' => 'completed']);
            return;
        }

        if (!function_exists('as_schedule_single_action')) {
            if (function_exists('smackssi_log')) smackssi_log('ERROR: Action Scheduler missing');
            $repo->updateImport($import_id, ['status' => 'failed']);
            return;
        }

        $repo->updateImport($import_id, ['status' => 'running']);
        $this->scheduleBatchesFrom($import_id, 0, $total, $import['settings'] ?? null);
    }

    /**
     * Schedule batches starting from a given row offset. Extracted so resume()
     * can re-enqueue remaining batches starting from where pause left off
     * (rather than re-running rows that already processed).
     */
    private function scheduleBatchesFrom(int $import_id, int $startOffset, int $total, $settings): void
    {
        $batchSize = self::resolveBatchSize($settings);
        $remaining = max(0, $total - $startOffset);
        $batches = (int) ceil($remaining / $batchSize);
        if (function_exists('smackssi_log')) {
            smackssi_log("Scheduling {$batches} batches (size={$batchSize}, startOffset={$startOffset})");
        }
        for ($i = 0; $i < $batches; $i++) {
            $offset = $startOffset + ($i * $batchSize);
            as_schedule_single_action(
                time() + $i,
                self::HOOK_PROCESS_BATCH,
                [$import_id, $offset],
                'simpleimport'
            );
        }
    }

    /**
     * Re-enqueue remaining batches for a paused import. Called from
     * /imports/:id/resume. Assumes status was 'paused' and that processed_rows
     * accurately reflects where pause left off (which it does since pause is
     * cooperative - in-flight batches finish before the next one sees paused).
     */
    public function resumeImport(int $import_id): bool
    {
        $repo = new ImportRepository();
        $import = $repo->getImport($import_id);
        if (!$import) return false;
        if ($import['status'] !== 'paused') return false;

        $total = (int) $import['total_rows'];
        $processed = (int) ($import['processed_rows'] ?? 0);
        if ($processed >= $total) {
            // Nothing left to do - finalize as completed
            $repo->updateImport($import_id, ['status' => 'completed']);
            return true;
        }

        $repo->updateImport($import_id, ['status' => 'running']);

        // Snap startOffset to the next batch boundary at/after processed_rows.
        // Since batches process N rows at a time, processed_rows should already
        // be on a boundary, but we floor to be safe.
        $batchSize = self::resolveBatchSize($import['settings'] ?? null);
        $startOffset = (int) (floor($processed / $batchSize) * $batchSize);
        // If processed_rows mid-batch (shouldn't happen but defensive), start
        // from the next boundary so we don't reprocess rows.
        if ($processed > $startOffset && $processed < $startOffset + $batchSize) {
            $startOffset = $startOffset + $batchSize;
        }

        $this->scheduleBatchesFrom($import_id, $startOffset, $total, $import['settings'] ?? null);
        if (function_exists('smackssi_log')) {
            smackssi_log("Resumed import #{$import_id} from offset {$startOffset} ({$processed}/{$total} done)");
        }
        return true;
    }

    public function processBatch(int $import_id, int $offset): void
    {
        $repo = new ImportRepository();
        $import = $repo->getImport($import_id);
        if (!$import || $import['status'] === 'cancelled') return;

        // Pause check: if the user paused this import, the AS job that was
        // scheduled when the import started still fires (we can't un-schedule
        // it cheaply). Exit cleanly without processing - resume() will
        // re-enqueue the remaining batches from processed_rows.
        if ($import['status'] === 'paused') {
            if (function_exists('smackssi_log')) {
                smackssi_log("Skipping batch for import #{$import_id} at offset {$offset} (paused)");
            }
            return;
        }

        try {
            $batchSize = self::resolveBatchSize($import['settings'] ?? null);
            $adapter = \SmacksSI\Adapters\AdapterFactory::fromFile($import['source_file']);
            $adapter->open();
            $rows = $adapter->readRange($offset, $batchSize);

            $contentType = $import['content_type'] ?? 'product';
            $cptSlug = $import['cpt_slug'] ?? null;
            $mapper = new FieldMapper($contentType, $import['mapping']);
            $settings = is_array($import['settings'] ?? null) ? $import['settings'] : [];

            // Update-mode settings: how does this run handle rows that match
            // existing records?
            //   import_mode  - one of ImportMode constants
            //   match_key    - which field to match on (sku, slug, title, id, url)
            // Defaults preserve previous behavior (auto-detect existing by SKU
            // for products) for backward compatibility with imports started
            // before this column existed.
            $importMode = $settings['import_mode'] ?? \SmacksSI\Importer\ImportMode::UPDATE_INSERT;
            $matchKey   = $settings['match_key']   ?? self::defaultMatchKey($contentType);

            foreach ($rows as $index => $row) {
                $rowNum = $offset + $index + 1;
                $this->processRow($repo, $mapper, $contentType, $cptSlug, $import_id, $rowNum, $row, $importMode, $matchKey);
            }

            $adapter->close();

            $updated = $repo->getImport($import_id);
            if ($updated && (int) $updated['processed_rows'] >= (int) $updated['total_rows']) {
                $repo->updateImport($import_id, ['status' => 'completed']);
                // After completion, detect whether this run was actually a
                // reimport of a prior import (i.e. updated records that an
                // earlier import created). If so, link it as a child.
                $this->finalizeReimportLinkage($repo, $import_id);
            }
        } catch (\Throwable $e) {
            $repo->log($import_id, $offset, 'error', 'Batch failed: ' . $e->getMessage());
        }
    }

    /**
     * Called once after an import completes. If this run updated records that
     * earlier imports created, find the most common prior owner and label this
     * run as a "reimport of" that import in the UI.
     *
     * Note: ownership transfer happens automatically per-row via
     * ImportRepository::recordMapping() (which overwrites import_id on the
     * id_map UNIQUE key). We just need to *detect* who used to own and link.
     *
     * To detect the prior owners we look at the import LOG, which records
     * which products this run touched along with their entity IDs. We then
     * look those IDs up in id_map - if they're still in id_map under this
     * import_id (because we just claimed them), we need to look at the import
     * log of OTHER imports to see which ones logged the same wc_product_id.
     */
    private function finalizeReimportLinkage(ImportRepository $repo, int $import_id): void
    {
        global $wpdb;
        $imports_table = $wpdb->prefix . 'smackssi_imports';
        $log_table     = $wpdb->prefix . 'smackssi_log';

        $import = $repo->getImport($import_id);
        if (!$import) return;

        $updated = (int) ($import['updated_rows'] ?? 0);
        if ($updated === 0) {
            // Pure insert run - no prior import was reimported. Default name
            // "Original Import" via the UI.
            return;
        }

        // Find entity IDs this import touched (from its log)
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $entityIds = $wpdb->get_col($wpdb->prepare(
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            "SELECT DISTINCT wc_product_id FROM {$log_table}
             WHERE import_id = %d AND wc_product_id IS NOT NULL AND wc_product_id > 0",
            $import_id
        ));
        if (empty($entityIds)) return;

        // For each touched entity, find which earlier imports also logged it.
        // Pick the most-common one as the canonical parent.
        $placeholders = implode(',', array_fill(0, count($entityIds), '%d'));
        $params = array_merge([$import_id], $entityIds);
        // phpcs:disable PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $parentCandidates = $wpdb->get_col($wpdb->prepare(
            "SELECT import_id FROM {$log_table}
             WHERE import_id != %d AND wc_product_id IN ({$placeholders})
             AND wc_product_id IS NOT NULL",
            $params
        ));
        // phpcs:enable PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

        if (empty($parentCandidates)) return;

        $counts = array_count_values(array_map('intval', $parentCandidates));
        arsort($counts);
        $parentId = (int) array_key_first($counts);

        // Verify the parent import still exists (could've been deleted)
        // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $parentExists = (int) $wpdb->get_var($wpdb->prepare(
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            "SELECT id FROM {$imports_table} WHERE id = %d",
            $parentId
        ));
        if ($parentExists === 0) return;

        $repo->updateImport($import_id, ['parent_import_id' => $parentId]);

        if (function_exists('smackssi_log')) {
            smackssi_log("Linked import #{$import_id} as reimport of #{$parentId}");
        }
    }

    private function processRow(
        ImportRepository $repo,
        FieldMapper $mapper,
        string $contentType,
        ?string $cptSlug,
        int $import_id,
        int $row_num,
        array $row,
        string $importMode = \SmacksSI\Importer\ImportMode::UPDATE_INSERT,
        string $matchKey = 'sku'
    ): void {
        try {
            $model = $mapper->map($row);

            if (!$model->isValid()) {
                $repo->log($import_id, $row_num, 'warning',
                    'Skipped: ' . implode(', ', $model->getValidationErrors()), $row);
                $repo->incrementCounter($import_id, 'processed_rows');
                $repo->incrementCounter($import_id, 'failed_rows');
                return;
            }

            // Match-existing-record decision.
            //
            // For products/posts/pages/CPTs: look up by the user-chosen match key.
            //   - Found AND mode is INSERT_ONLY -> skip the row.
            //   - Not found AND mode is UPDATE_SKIP -> skip the row.
            //   - Otherwise: set $existingId on the model so writer updates the right one.
            //
            // For media: no match logic at the queue level; MediaWriter handles its own.
            $existingId = 0;
            if ($contentType === 'media') {
                // Media: detect existing by source_url meta so the counter is accurate.
                // MediaWriter does its own match-and-update (independent of this signal),
                // but the queue's $wasUpdate flag relies on $existingId being set.
                if (!empty($model->url)) {
                    global $wpdb;
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                    $existingId = (int) $wpdb->get_var($wpdb->prepare(
                        "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_smackssi_source_url' AND meta_value = %s LIMIT 1",
                        $model->url
                    ));
                }
            } else {
                $matchValue = $this->resolveMatchValue($model, $row, $contentType, $matchKey, $mapper);
                if ($matchValue !== '') {
                    $existingId = \SmacksSI\Importer\RecordMatcher::findExisting(
                        $contentType, $matchKey, $matchValue, $cptSlug
                    );
                }

                if ($existingId > 0 && $importMode === \SmacksSI\Importer\ImportMode::INSERT_ONLY) {
                    $repo->log($import_id, $row_num, 'info',
                        "Skipped: existing record #{$existingId} matched by {$matchKey} (insert-only mode)", null, $existingId);
                    $repo->incrementCounter($import_id, 'processed_rows');
                    $repo->incrementCounter($import_id, 'skipped_rows');
                    return;
                }
                if ($existingId === 0 && $importMode === \SmacksSI\Importer\ImportMode::UPDATE_SKIP) {
                    $repo->log($import_id, $row_num, 'info',
                        "Skipped: no existing record matched by {$matchKey}={$matchValue} (update-only mode)", $row);
                    $repo->incrementCounter($import_id, 'processed_rows');
                    $repo->incrementCounter($import_id, 'skipped_rows');
                    return;
                }

                // Tell the writer to update the resolved record specifically.
                // This lets the user pick any match key (slug, title, id, ...)
                // and have the writer update the right record, regardless of
                // what fields the model carries.
                if ($existingId > 0) {
                    if ($model instanceof Product) {
                        $model->existing_id = $existingId;
                    } elseif ($model instanceof Post) {
                        $model->existing_id = $existingId;
                    }
                }
            }

            // Dispatch to the right writer
            if ($model instanceof Product) {
                $writer = new WooCommerceWriter();
                $entity_id = $writer->write($model);
                $name = $model->name;
            } elseif ($model instanceof Post) {
                // Set post_type based on content type / CPT slug
                if ($contentType === 'page') {
                    $model->post_type = 'page';
                } elseif ($contentType === 'cpt' && $cptSlug) {
                    $model->post_type = $cptSlug;
                } else {
                    $model->post_type = 'post';
                }
                $writer = new WordPressWriter();
                $entity_id = $writer->write($model);
                $name = $model->title;
            } elseif ($model instanceof Media) {
                $writer = new MediaWriter();
                $entity_id = $writer->write($model);
                $name = $model->title !== '' ? $model->title : basename($model->url);
            } else {
                throw new \RuntimeException('Unknown model type');
            }

            $repo->recordMapping($import_id, $model->getSourceIdentifier(), $entity_id);
            $wasUpdate = ($existingId > 0);
            $verb = $wasUpdate ? 'Updated' : 'Imported';
            $repo->log($import_id, $row_num, 'info', $verb . ': ' . $name, null, $entity_id);
            if (function_exists('smackssi_log')) {
                smackssi_log("Row {$row_num} {$verb}: " . get_class($model) . " -> #{$entity_id} ({$name})");
            }
            $repo->incrementCounter($import_id, 'processed_rows');
            $repo->incrementCounter($import_id, $wasUpdate ? 'updated_rows' : 'success_rows');
        } catch (\Throwable $e) {
            $repo->log($import_id, $row_num, 'error', $e->getMessage(), $row);
            if (function_exists('smackssi_log')) {
                smackssi_log("Row {$row_num} ERROR: " . $e->getMessage() . " | trace: " . $e->getFile() . ':' . $e->getLine());
            }
            $repo->incrementCounter($import_id, 'processed_rows');
            $repo->incrementCounter($import_id, 'failed_rows');
        }
    }

    /**
     * The default match key for a given content type when the user doesn't
     * explicitly pick one. Mirrors the defaults shown in the UI dropdown.
     */
    private static function defaultMatchKey(string $contentType): string
    {
        switch ($contentType) {
            case 'product': return 'sku';
            case 'media':   return 'url';
            case 'post':
            case 'page':
            case 'cpt':
            default:
                return 'slug';
        }
    }

    /**
     * Pull the match value from the row given the chosen match key.
     * For products, the match key 'sku' reads model->sku (already expression-rendered).
     * For posts, 'slug' / 'title' read those model fields. We fall back to the raw
     * row when the model doesn't carry the field directly.
     */
    private function resolveMatchValue($model, array $row, string $contentType, string $matchKey, FieldMapper $mapper): string
    {
        // Products
        if ($model instanceof Product) {
            switch ($matchKey) {
                case 'sku':   return $model->sku;
                case 'name':  return $model->name;
                case 'slug':  return $model->slug ?? '';
                case 'id':    return $model->existing_id ?? '';
            }
        }
        // Posts/pages/CPTs
        if ($model instanceof Post) {
            switch ($matchKey) {
                case 'slug':  return $model->slug ?? '';
                case 'title': return $model->title ?? '';
                case 'id':    return $model->existing_id ?? '';
            }
        }
        return '';
    }
}
