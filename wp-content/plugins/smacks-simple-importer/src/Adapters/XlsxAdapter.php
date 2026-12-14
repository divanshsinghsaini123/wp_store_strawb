<?php
declare(strict_types=1);

namespace SmacksSI\Adapters;

if (!defined('ABSPATH')) { exit; }


/**
 * Native XLSX adapter - no external dependencies.
 *
 * XLSX is a ZIP archive containing XML files. We extract two:
 *   - xl/sharedStrings.xml (string table)
 *   - xl/worksheets/sheet1.xml (cell data referring to the string table by index)
 *
 * Handles:
 *   - Inline strings and shared strings (the two common cell types)
 *   - Numeric cells (including dates as Excel serial numbers)
 *   - Formula cells (reads the cached calculated value)
 *   - Empty cells / gaps in columns
 *
 * Does NOT handle:
 *   - Multiple sheets (always uses the first)
 *   - Merged cells (reads value from top-left, leaves others blank)
 *   - Charts / pivots (irrelevant for import)
 *   - .xls (older OLE format) - use XLSX only
 *
 * For tougher spreadsheets, swap in PhpSpreadsheet later via composer.
 */
final class XlsxAdapter implements SourceAdapterInterface
{
    private string $file_path;
    /** @var string[] Shared strings table */
    private array $sharedStrings = [];
    /** @var string[][] Cached row data once parsed */
    private array $rows = [];
    /** @var string[] */
    private array $headers = [];
    private bool $opened = false;

    public function __construct(string $file_path)
    {
        if (!file_exists($file_path)) {
            throw new SourceException(esc_html("XLSX file not found: {$file_path}"));
        }
        $this->file_path = $file_path;
    }

    public function open(): void
    {
        if ($this->opened) return;

        if (!class_exists('ZipArchive')) {
            throw new SourceException(esc_html('ZipArchive PHP extension required for XLSX parsing'));
        }

        $zip = new \ZipArchive();
        if ($zip->open($this->file_path) !== true) {
            throw new SourceException(esc_html('Could not open XLSX file (invalid or corrupted)'));
        }

        // Load shared strings (optional - cells can also be inline strings)
        $sharedStringsXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedStringsXml !== false) {
            $this->parseSharedStrings($sharedStringsXml);
        }

        // Find first sheet - workbook.xml lists sheets in order
        $sheetPath = 'xl/worksheets/sheet1.xml';
        $sheetXml = $zip->getFromName($sheetPath);
        if ($sheetXml === false) {
            // Try alternative paths
            for ($i = 1; $i <= 5; $i++) {
                $candidate = 'xl/worksheets/sheet' . $i . '.xml';
                $sheetXml = $zip->getFromName($candidate);
                if ($sheetXml !== false) break;
            }
        }
        $zip->close();

        if ($sheetXml === false) {
            throw new SourceException(esc_html('No worksheet found in XLSX file'));
        }

        $this->parseSheet($sheetXml);
        $this->opened = true;
    }

    public function close(): void
    {
        // No persistent resources to close
        $this->opened = false;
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
        return count($this->rows);
    }

    public function readRange(int $offset, int $limit): array
    {
        $out = [];
        $slice = array_slice($this->rows, $offset, $limit);
        foreach ($slice as $row) {
            $assoc = [];
            foreach ($this->headers as $i => $h) {
                $assoc[$h] = isset($row[$i]) ? trim($row[$i]) : '';
            }
            $out[] = $assoc;
        }
        return $out;
    }

    private function parseSharedStrings(string $xml): void
    {
        // Use SimpleXML; namespace handling is straightforward
        $doc = @simplexml_load_string($xml);
        if ($doc === false) return;

        foreach ($doc->si as $si) {
            // Simple <t> element OR rich text with multiple <r><t> children
            $text = '';
            if (isset($si->t)) {
                $text = (string) $si->t;
            } elseif (isset($si->r)) {
                foreach ($si->r as $r) {
                    if (isset($r->t)) $text .= (string) $r->t;
                }
            }
            $this->sharedStrings[] = $text;
        }
    }

    private function parseSheet(string $xml): void
    {
        $doc = @simplexml_load_string($xml);
        if ($doc === false) {
            throw new SourceException(esc_html('Could not parse XLSX worksheet XML'));
        }

        $sheetData = $doc->sheetData;
        if (!isset($sheetData)) return;

        $allRows = [];
        $maxCols = 0;

        foreach ($sheetData->row as $rowNode) {
            $row = [];
            foreach ($rowNode->c as $cellNode) {
                // Cell reference like "A1", "B1" - extract column letter
                $ref = (string) $cellNode['r'];
                $col = $this->refToCol($ref);

                $type = (string) ($cellNode['t'] ?? '');
                $value = '';

                if ($type === 's') {
                    // Shared string - value is an index into sharedStrings
                    $idx = (int) $cellNode->v;
                    $value = $this->sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    // Inline string
                    if (isset($cellNode->is->t)) {
                        $value = (string) $cellNode->is->t;
                    }
                } elseif ($type === 'b') {
                    // Boolean
                    $value = (string) $cellNode->v === '1' ? 'true' : 'false';
                } elseif ($type === 'str') {
                    // Formula result as string
                    $value = (string) $cellNode->v;
                } else {
                    // Numeric or formula with numeric result
                    $value = (string) $cellNode->v;
                }

                $row[$col] = $value;
                if ($col + 1 > $maxCols) $maxCols = $col + 1;
            }
            $allRows[] = $row;
        }

        if (empty($allRows)) {
            return;
        }

        // First row = headers
        $headerRow = array_shift($allRows);
        for ($i = 0; $i < $maxCols; $i++) {
            $h = isset($headerRow[$i]) ? trim($headerRow[$i]) : '';
            if ($h === '') $h = 'col_' . ($i + 1);
            $this->headers[] = $h;
        }

        // Skip fully empty rows (common when Excel saves trailing blank rows)
        foreach ($allRows as $r) {
            $hasContent = false;
            foreach ($r as $v) {
                if (trim($v) !== '') { $hasContent = true; break; }
            }
            if (!$hasContent) continue;

            // Normalize to a 0-indexed array with empties for missing cells
            $normalized = [];
            for ($i = 0; $i < count($this->headers); $i++) {
                $normalized[$i] = isset($r[$i]) ? (string) $r[$i] : '';
            }
            $this->rows[] = $normalized;
        }
    }

    /**
     * Convert an Excel cell reference (e.g. "A1", "AB42") to a 0-indexed column number.
     */
    private function refToCol(string $ref): int
    {
        $col = 0;
        $len = strlen($ref);
        for ($i = 0; $i < $len; $i++) {
            $ch = $ref[$i];
            if ($ch < 'A' || $ch > 'Z') break;
            $col = $col * 26 + (ord($ch) - ord('A') + 1);
        }
        return $col - 1;
    }
}
