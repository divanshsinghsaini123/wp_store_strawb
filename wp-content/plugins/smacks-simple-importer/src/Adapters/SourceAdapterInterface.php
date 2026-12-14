<?php
declare(strict_types=1);

namespace SmacksSI\Adapters;

if (!defined('ABSPATH')) { exit; }


/**
 * Common interface for all source adapters.
 *
 * CSV, Excel, JSON, Shopify - they all implement this so the importer
 * doesn't care where data comes from. The MVP only ships CsvAdapter,
 * but the interface is the same for Phase 1 (Excel/JSON/Sheets) and
 * Phase 2 (Shopify).
 */
interface SourceAdapterInterface
{
    /**
     * Open the source. Throws SourceException on failure.
     */
    public function open(): void;

    /**
     * Close the source and release resources.
     */
    public function close(): void;

    /**
     * Get column headers from the source.
     * For CSV: the first row. For JSON: the keys of the first object.
     *
     * @return string[]
     */
    public function getHeaders(): array;

    /**
     * Get a sample of rows for the field-mapper preview.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getSampleRows(int $count = 5): array;

    /**
     * Total number of rows (best effort - may be 0 if streaming).
     */
    public function getTotalRows(): int;

    /**
     * Read a specific range of rows. Used by the queue to process in batches.
     *
     * @return array<int, array<string, mixed>>
     */
    public function readRange(int $offset, int $limit): array;
}
