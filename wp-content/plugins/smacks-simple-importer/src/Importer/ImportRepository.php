<?php
declare(strict_types=1);

namespace SmacksSI\Importer;

if (!defined('ABSPATH')) { exit; }


/**
 * Data access layer for the plugin's custom tables.
 * Centralized so we can swap implementations or add caching later.
 */
final class ImportRepository
{
    private string $imports_table;
    private string $idmap_table;
    private string $log_table;
    private \wpdb $db;

    public function __construct()
    {
        global $wpdb;
        $this->db = $wpdb;
        $this->imports_table = $wpdb->prefix . 'smackssi_imports';
        $this->idmap_table = $wpdb->prefix . 'smackssi_id_map';
        $this->log_table = $wpdb->prefix . 'smackssi_log';
    }

    public function createImport(array $data): int
    {
        $now = current_time('mysql');
        $this->db->insert($this->imports_table, [
            'status' => $data['status'] ?? 'pending',
            'content_type' => $data['content_type'] ?? 'product',
            'cpt_slug' => $data['cpt_slug'] ?? null,
            'source_type' => $data['source_type'] ?? 'csv',
            'source_file' => $data['source_file'] ?? null,
            'mapping' => isset($data['mapping']) ? wp_json_encode($data['mapping']) : null,
            'settings' => isset($data['settings']) ? wp_json_encode($data['settings']) : null,
            'total_rows' => $data['total_rows'] ?? 0,
            'name' => $data['name'] ?? null,
            'parent_import_id' => $data['parent_import_id'] ?? null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        return (int) $this->db->insert_id;
    }

    public function getImport(int $id): ?array
    {
        $row = $this->db->get_row(
            $this->db->prepare("SELECT * FROM {$this->imports_table} WHERE id = %d", $id),
            ARRAY_A
        );
        if (!$row) return null;
        $row['mapping'] = $this->safeJsonDecode($row['mapping']);
        $row['settings'] = $this->safeJsonDecode($row['settings']);
        return $row;
    }

    public function listImports(int $limit = 20): array
    {
        // Records with status='deleted' are tombstones from a deletion that
        // finished (or failed mid-way). They should never appear in the list.
        // We also opportunistically purge them so they don't pile up.
        $this->db->query(
            "DELETE FROM {$this->imports_table} WHERE status = 'deleted'"
        );

        $rows = $this->db->get_results(
            $this->db->prepare("SELECT * FROM {$this->imports_table} WHERE status != 'deleted' ORDER BY id DESC LIMIT %d", $limit),
            ARRAY_A
        ) ?: [];

        // Build a quick index of id -> row so we can resolve parent names
        // without a second query.
        $byId = [];
        foreach ($rows as $r) { $byId[(int) $r['id']] = $r; }

        // Decorate each row with derived display fields the UI needs:
        //   role:           'original' | 'reimport'
        //   parent_name:    when reimport, the parent's display name
        //   entity_count:   how many entities this import currently OWNS in id_map
        //                   (matters for delete UX: 0 = remove from history only,
        //                    >0 = warn that products will be deleted too)
        foreach ($rows as &$row) {
            $row['mapping'] = $this->safeJsonDecode($row['mapping']);
            $row['settings'] = $this->safeJsonDecode($row['settings']);
            $row['parent_import_id'] = isset($row['parent_import_id']) ? (int) $row['parent_import_id'] : null;
            if ($row['parent_import_id'] === 0) $row['parent_import_id'] = null;

            $row['role'] = $row['parent_import_id'] ? 'reimport' : 'original';

            $parentName = null;
            if ($row['parent_import_id'] && isset($byId[$row['parent_import_id']])) {
                $p = $byId[$row['parent_import_id']];
                $parentName = !empty($p['name']) ? $p['name'] : ('Import #' . $p['id']);
            }
            $row['parent_name'] = $parentName;

            $row['entity_count'] = (int) $this->db->get_var($this->db->prepare(
                "SELECT COUNT(*) FROM {$this->idmap_table} WHERE import_id = %d",
                (int) $row['id']
            ));
        }
        return $rows;
    }

    /**
     * Decode a JSON column, returning [] for null / empty / invalid JSON.
     * Prevents bad stored data from breaking endpoints.
     */
    private function safeJsonDecode($value): array
    {
        if ($value === null || $value === '') return [];
        if (!is_string($value)) return [];
        $decoded = json_decode($value, true);
        if (json_last_error() !== JSON_ERROR_NONE) return [];
        return is_array($decoded) ? $decoded : [];
    }

    public function updateImport(int $id, array $data): void
    {
        $data['updated_at'] = current_time('mysql');
        if (isset($data['mapping']) && is_array($data['mapping'])) {
            $data['mapping'] = wp_json_encode($data['mapping']);
        }
        if (isset($data['settings']) && is_array($data['settings'])) {
            $data['settings'] = wp_json_encode($data['settings']);
        }
        $this->db->update($this->imports_table, $data, ['id' => $id]);
    }

    public function incrementCounter(int $import_id, string $field, int $by = 1): void
    {
        $field = in_array($field, ['processed_rows', 'success_rows', 'updated_rows', 'skipped_rows', 'failed_rows'], true)
            ? $field : null;
        if ($field === null) return;

        $this->db->query($this->db->prepare(
            "UPDATE {$this->imports_table} SET {$field} = {$field} + %d, updated_at = %s WHERE id = %d",
            $by, current_time('mysql'), $import_id
        ));
    }

    public function recordMapping(int $import_id, string $source_id, int $wc_product_id): void
    {
        // ON DUPLICATE KEY UPDATE so re-runs work idempotently.
        // We also overwrite import_id so the most recent import that touched
        // this entity becomes the "owner" - matters for the reimport history
        // chain. When the user deletes an import, only entities that import
        // currently owns get cleaned up.
        $this->db->query($this->db->prepare(
            "INSERT INTO {$this->idmap_table}
            (import_id, source_identifier, wc_product_id, created_at)
            VALUES (%d, %s, %d, %s)
            ON DUPLICATE KEY UPDATE wc_product_id = VALUES(wc_product_id), import_id = VALUES(import_id)",
            $import_id, $source_id, $wc_product_id, current_time('mysql')
        ));
    }

    public function findMappedProduct(string $source_id): ?int
    {
        $id = $this->db->get_var($this->db->prepare(
            "SELECT wc_product_id FROM {$this->idmap_table} WHERE source_identifier = %s LIMIT 1",
            $source_id
        ));
        return $id ? (int) $id : null;
    }

    public function log(int $import_id, int $row_num, string $level, string $message, ?array $row_data = null, ?int $wc_product_id = null): void
    {
        // Defensive: ensure strings are valid UTF-8 and reasonable length so the
        // JSON response to /imports/N/log never fails to serialize.
        $message = $this->sanitizeForStorage($message, 1000);

        $encodedRowData = null;
        if ($row_data !== null) {
            $cleaned = $this->sanitizeArrayForStorage($row_data);
            $encoded = wp_json_encode($cleaned);
            // wp_json_encode returns false on failure - fall back to a safe placeholder
            $encodedRowData = $encoded !== false ? $encoded : '{"_error":"could not encode row data"}';
        }

        $this->db->insert($this->log_table, [
            'import_id' => $import_id,
            'row_num' => $row_num,
            'log_level' => $level,
            'message' => $message,
            'row_data' => $encodedRowData,
            'wc_product_id' => $wc_product_id,
            'created_at' => current_time('mysql'),
        ]);
    }

    /**
     * Get log entries for an import.
     *
     * @param int $import_id
     * @param int $limit     Max number of entries to return
     * @param int $since_id  Only return entries with id > this value (for streaming).
     *                       Pass 0 to return the most recent N entries (default behavior).
     * @return array Each entry has id, log_level, message, row_num, wc_product_id, created_at
     */
    public function getLog(int $import_id, int $limit = 100, int $since_id = 0): array
    {
        if ($since_id > 0) {
            // Streaming mode: return entries ADDED after the last one we've seen,
            // oldest first so client can append in display order.
            $rows = $this->db->get_results(
                $this->db->prepare(
                    "SELECT * FROM {$this->log_table}
                     WHERE import_id = %d AND id > %d
                     ORDER BY id ASC LIMIT %d",
                    $import_id, $since_id, $limit
                ),
                ARRAY_A
            ) ?: [];
        } else {
            // Initial load: return most recent N entries, newest first.
            $rows = $this->db->get_results(
                $this->db->prepare(
                    "SELECT * FROM {$this->log_table} WHERE import_id = %d ORDER BY id DESC LIMIT %d",
                    $import_id, $limit
                ),
                ARRAY_A
            ) ?: [];
        }

        // Defensive: re-sanitize string fields on read in case bad bytes slipped
        // in from older versions of the plugin or external writes.
        foreach ($rows as &$row) {
            if (isset($row['message'])) {
                $row['message'] = $this->sanitizeForStorage((string) $row['message'], 1000);
            }
            if (isset($row['log_level'])) {
                $row['log_level'] = $this->sanitizeForStorage((string) $row['log_level'], 20);
            }
        }
        return $rows;
    }

    /**
     * Make a string safe to JSON-encode: force UTF-8, strip control characters,
     * cap length so a single log entry can't blow up the response.
     */
    private function sanitizeForStorage(string $s, int $maxLen = 1000): string
    {
        // Convert to UTF-8, replacing invalid sequences with "?"
        if (function_exists('mb_convert_encoding')) {
            $s = mb_convert_encoding($s, 'UTF-8', 'UTF-8');
        }
        // Strip control characters except tab and newline
        $s = preg_replace('/[\x00-\x08\x0B-\x1F\x7F]/u', '', $s);
        if ($s === null) $s = '';
        // Cap length
        if (strlen($s) > $maxLen) {
            $s = substr($s, 0, $maxLen) . '...';
        }
        return $s;
    }

    /**
     * Recursively sanitize an array's string values.
     */
    private function sanitizeArrayForStorage(array $arr): array
    {
        $out = [];
        foreach ($arr as $k => $v) {
            $key = is_string($k) ? $this->sanitizeForStorage($k, 100) : $k;
            if (is_string($v)) {
                $out[$key] = $this->sanitizeForStorage($v, 500);
            } elseif (is_array($v)) {
                $out[$key] = $this->sanitizeArrayForStorage($v);
            } else {
                $out[$key] = $v;
            }
        }
        return $out;
    }

    /**
     * Get every wc_product_id (or post ID for posts/media) created by an import.
     * Used by the "delete imported entities" flow.
     *
     * @return int[]
     */
    public function getImportedEntityIds(int $import_id): array
    {
        $rows = $this->db->get_col(
            $this->db->prepare(
                "SELECT wc_product_id FROM {$this->idmap_table} WHERE import_id = %d",
                $import_id
            )
        );
        return array_map('intval', $rows ?: []);
    }

    /**
     * Delete the import record and its associated log + mapping rows.
     * Does NOT delete the actual products/posts created - that's the caller's choice.
     */
    public function deleteImport(int $import_id): void
    {
        $this->db->delete($this->idmap_table, ['import_id' => $import_id], ['%d']);
        $this->db->delete($this->log_table, ['import_id' => $import_id], ['%d']);
        $this->db->delete($this->imports_table, ['id' => $import_id], ['%d']);
    }

    /**
     * Remove just the mapping rows (used after deleting entities so re-imports
     * create fresh rather than trying to update non-existent IDs).
     */
    public function clearMappings(int $import_id): void
    {
        $this->db->delete($this->idmap_table, ['import_id' => $import_id], ['%d']);
    }

    /**
     * Read a batch of entity IDs for the deletion worker.
     * Returns wc_product_ids that haven't been deleted yet.
     *
     * @return int[]
     */
    public function getEntityIdBatch(int $import_id, int $limit): array
    {
        $rows = $this->db->get_col($this->db->prepare(
            "SELECT wc_product_id FROM {$this->idmap_table} WHERE import_id = %d LIMIT %d",
            $import_id, $limit
        ));
        return array_map('intval', $rows ?: []);
    }

    /**
     * Delete a single mapping row by source identifier.
     * Used by the delete worker after successfully removing the entity.
     */
    public function deleteMapping(int $import_id, int $wc_product_id): void
    {
        $this->db->delete($this->idmap_table, [
            'import_id' => $import_id,
            'wc_product_id' => $wc_product_id,
        ], ['%d', '%d']);
    }

    /**
     * Count remaining (undeleted) entity mappings for an import.
     */
    public function countRemainingEntities(int $import_id): int
    {
        return (int) $this->db->get_var($this->db->prepare(
            "SELECT COUNT(*) FROM {$this->idmap_table} WHERE import_id = %d",
            $import_id
        ));
    }
}
