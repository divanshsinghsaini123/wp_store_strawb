<?php
declare(strict_types=1);

namespace SmacksSI\Adapters;

if (!defined('ABSPATH')) { exit; }


/**
 * CSV source adapter.
 *
 * Handles:
 * - Encoding detection (UTF-8, UTF-16, Windows-1252, ISO-8859-1) with BOM stripping
 * - Delimiter auto-detection (comma, semicolon, tab, pipe)
 * - Quoted fields and embedded newlines
 * - Streaming (does NOT load whole file into memory)
 *
 * Built on PHP's native fgetcsv which handles RFC 4180 correctly.
 */
final class CsvAdapter implements SourceAdapterInterface
{
    private string $file_path;
    /** @var resource|null */
    private $handle = null;
    private string $delimiter = ',';
    private string $encoding = 'UTF-8';
    /** @var string[] */
    private array $headers = [];
    private int $total_rows = 0;
    private int $data_start_byte = 0;

    public function __construct(string $file_path)
    {
        if (!file_exists($file_path)) {
            throw new SourceException(esc_html("CSV file not found: {$file_path}"));
        }
        if (!is_readable($file_path)) {
            throw new SourceException(esc_html("CSV file not readable: {$file_path}"));
        }
        $this->file_path = $file_path;
    }

    public function open(): void
    {
        // Detect encoding from BOM and first chunk
        $this->encoding = $this->detectEncoding();

        // Detect delimiter from first line
        $this->delimiter = $this->detectDelimiter();

        // Streaming reads via fopen/fread/fclose are required here:
        // WP_Filesystem reads files into memory in full, which would break
        // the plugin's ability to import huge CSV files (potentially millions
        // of rows / hundreds of MB). The path was validated by wp_handle_upload()
        // before reaching this point.
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
        $this->handle = fopen($this->file_path, 'rb');
        if ($this->handle === false) {
            throw new SourceException(esc_html("Cannot open CSV: {$this->file_path}"));
        }

        // Skip BOM if present
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
        $bom = fread($this->handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($this->handle);
        }

        // Read headers
        $row = fgetcsv($this->handle, 0, $this->delimiter, '"', '\\');
        if ($row === false) {
            throw new SourceException(esc_html('CSV is empty or unreadable'));
        }
        $this->headers = array_map([$this, 'normalizeCell'], $row);
        $this->data_start_byte = (int) ftell($this->handle);

        // Count rows (without loading them)
        $this->total_rows = $this->countDataRows();
    }

    public function close(): void
    {
        if (is_resource($this->handle)) {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
            fclose($this->handle);
            $this->handle = null;
        }
    }

    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function getSampleRows(int $count = 5): array
    {
        return $this->readRange(0, $count);
    }

    public function getTotalRows(): int
    {
        return $this->total_rows;
    }

    public function readRange(int $offset, int $limit): array
    {
        if (!is_resource($this->handle)) {
            throw new SourceException(esc_html('CSV not opened. Call open() first.'));
        }

        // Seek to start of data
        fseek($this->handle, $this->data_start_byte);

        $rows = [];
        $current = 0;
        $collected = 0;

        while (($row = fgetcsv($this->handle, 0, $this->delimiter, '"', '\\')) !== false) {
            if ($current >= $offset && $collected < $limit) {
                $rows[] = $this->mapRowToAssoc($row);
                $collected++;
                if ($collected >= $limit) {
                    break;
                }
            }
            $current++;
        }

        return $rows;
    }

    /**
     * Map a numerically-indexed CSV row to an associative array using headers.
     */
    private function mapRowToAssoc(array $row): array
    {
        $assoc = [];
        foreach ($this->headers as $i => $header) {
            $assoc[$header] = isset($row[$i]) ? $this->normalizeCell($row[$i]) : '';
        }
        return $assoc;
    }

    private function normalizeCell(string $value): string
    {
        // Convert to UTF-8 if needed
        if ($this->encoding !== 'UTF-8') {
            $converted = @iconv($this->encoding, 'UTF-8//IGNORE', $value);
            if ($converted !== false) {
                $value = $converted;
            }
        }
        return trim($value);
    }

    private function detectEncoding(): string
    {
        $sample = file_get_contents($this->file_path, false, null, 0, 4096);
        if ($sample === false) {
            return 'UTF-8';
        }

        // BOM detection
        if (strpos($sample, "\xEF\xBB\xBF") === 0) {
            return 'UTF-8';
        }
        if (strpos($sample, "\xFF\xFE") === 0 || strpos($sample, "\xFE\xFF") === 0) {
            return 'UTF-16';
        }

        // Heuristic: try mb_detect_encoding
        if (function_exists('mb_detect_encoding')) {
            $detected = mb_detect_encoding(
                $sample,
                ['UTF-8', 'Windows-1252', 'ISO-8859-1', 'ASCII'],
                true
            );
            if ($detected !== false) {
                return $detected;
            }
        }

        return 'UTF-8';
    }

    private function detectDelimiter(): string
    {
        $sample = file_get_contents($this->file_path, false, null, 0, 4096);
        if ($sample === false) {
            return ',';
        }

        // Strip BOM for analysis
        $sample = preg_replace('/^\xEF\xBB\xBF/', '', $sample);

        $first_line = strtok($sample, "\n\r");
        if ($first_line === false) {
            return ',';
        }

        $candidates = [',', ';', "\t", '|'];
        $best_count = 0;
        $best = ',';

        foreach ($candidates as $delim) {
            $count = substr_count($first_line, $delim);
            if ($count > $best_count) {
                $best_count = $count;
                $best = $delim;
            }
        }

        return $best;
    }

    private function countDataRows(): int
    {
        $count = 0;
        $current_pos = ftell($this->handle);
        fseek($this->handle, $this->data_start_byte);

        while (fgetcsv($this->handle, 0, $this->delimiter, '"', '\\') !== false) {
            $count++;
        }

        fseek($this->handle, $current_pos);
        return $count;
    }
}
