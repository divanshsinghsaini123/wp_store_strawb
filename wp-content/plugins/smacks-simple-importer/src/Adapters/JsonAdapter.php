<?php
declare(strict_types=1);

namespace SmacksSI\Adapters;

/**
 * JSON source adapter.
 *
 * Supports three common shapes:
 *   1. Top-level array of objects:  [{"name": "X"}, {"name": "Y"}]
 *   2. Single key wrapping array:   {"products": [{"name": "X"}, ...]}
 *   3. JSON Lines (NDJSON):         {"name": "X"}\n{"name": "Y"}\n
 *
 * For shape 2, we auto-detect the wrapping key by looking for the first array
 * of objects at depth 1. Users with deeply-nested formats can put a dot path
 * in the settings later (not yet exposed in v0.1).
 *
 * For nested fields per row, we flatten one level: {"price":{"regular":10}}
 * becomes a column called "price.regular".
 */
final class JsonAdapter implements SourceAdapterInterface
{
    private string $file_path;
    /** @var array<int, array<string, string>> */
    private array $rows = [];
    /** @var string[] */
    private array $headers = [];
    private bool $opened = false;

    public function __construct(string $file_path)
    {
        if (!file_exists($file_path)) {
            throw new SourceException(esc_html("JSON file not found: {$file_path}"));
        }
        $this->file_path = $file_path;
    }

    public function open(): void
    {
        if ($this->opened) return;

        $raw = file_get_contents($this->file_path);
        if ($raw === false || $raw === '') {
            throw new SourceException(esc_html('JSON file is empty or unreadable'));
        }

        // Strip UTF-8 BOM if present
        if (strncmp($raw, "\xEF\xBB\xBF", 3) === 0) {
            $raw = substr($raw, 3);
        }

        // Try JSON Lines first - one JSON object per line
        $items = $this->tryJsonLines($raw);
        if ($items === null) {
            // Fall back to standard JSON parse
            $decoded = json_decode($raw, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new SourceException(esc_html('Could not parse JSON: ' . json_last_error_msg()));
            }
            $items = $this->extractArray($decoded);
        }

        if (empty($items)) {
            throw new SourceException(esc_html('No data array found in JSON file. Expected an array of objects.'));
        }

        // Build headers from union of keys across all rows (handles missing fields)
        $allKeys = [];
        foreach ($items as $item) {
            if (!is_array($item)) continue;
            $flat = $this->flatten($item);
            foreach (array_keys($flat) as $k) {
                if (!isset($allKeys[$k])) $allKeys[$k] = true;
            }
        }
        $this->headers = array_keys($allKeys);

        // Build rows aligned to headers
        foreach ($items as $item) {
            if (!is_array($item)) continue;
            $flat = $this->flatten($item);
            $row = [];
            foreach ($this->headers as $h) {
                $row[$h] = isset($flat[$h]) ? $this->toString($flat[$h]) : '';
            }
            $this->rows[] = $row;
        }

        $this->opened = true;
    }

    public function close(): void
    {
        $this->opened = false;
    }

    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function getSampleRows(int $count = 5): array
    {
        return array_slice($this->rows, 0, $count);
    }

    public function getTotalRows(): int
    {
        return count($this->rows);
    }

    public function readRange(int $offset, int $limit): array
    {
        return array_slice($this->rows, $offset, $limit);
    }

    /**
     * Try to parse as newline-delimited JSON. Returns null if not NDJSON.
     */
    private function tryJsonLines(string $raw): ?array
    {
        // Must start with `{` and have multiple lines, with no top-level brackets
        $trimmed = trim($raw);
        if ($trimmed === '' || $trimmed[0] !== '{') return null;

        $lines = preg_split('/\r\n|\r|\n/', $trimmed);
        if (count($lines) < 2) return null;

        $items = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') continue;
            $obj = json_decode($line, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                // Not NDJSON, abort
                return null;
            }
            if (is_array($obj)) $items[] = $obj;
        }
        return empty($items) ? null : $items;
    }

    /**
     * From a decoded JSON value, find the array of objects we should import.
     *
     * - If it's already an array of objects, return it.
     * - If it's an object, find the first value that's an array of objects.
     */
    private function extractArray($data): array
    {
        if (!is_array($data)) return [];

        // Numeric-keyed array of objects? Use it directly.
        if ($this->isListOfObjects($data)) {
            return $data;
        }

        // Associative - look for the first list-of-objects value
        foreach ($data as $key => $value) {
            if (is_array($value) && $this->isListOfObjects($value)) {
                return $value;
            }
        }

        return [];
    }

    private function isListOfObjects(array $arr): bool
    {
        if (empty($arr)) return false;
        // Must be numerically indexed AND first element must be an associative array
        if (!isset($arr[0])) return false;
        if (!is_array($arr[0])) return false;
        // Check that the first element is an object-like (has string keys)
        foreach ($arr[0] as $k => $_) {
            if (is_string($k)) return true;
        }
        return false;
    }

    /**
     * Flatten one level of nesting using dot notation:
     *   ['price' => ['regular' => 10]] -> ['price.regular' => 10]
     */
    private function flatten(array $row, string $prefix = '', int $depth = 0): array
    {
        $out = [];
        // Limit depth to avoid runaway recursion on deeply nested data
        if ($depth > 2) {
            // Collapse remaining structure into JSON string for that column
            $out[$prefix === '' ? '_value' : $prefix] = json_encode($row);
            return $out;
        }
        foreach ($row as $k => $v) {
            $key = $prefix === '' ? (string) $k : $prefix . '.' . $k;
            if (is_array($v)) {
                // If it's a numeric list, join scalars with a pipe (like CSV multi-value)
                if (isset($v[0])) {
                    $scalars = [];
                    foreach ($v as $item) {
                        if (is_scalar($item)) $scalars[] = (string) $item;
                    }
                    if (count($scalars) === count($v)) {
                        $out[$key] = implode('|', $scalars);
                        continue;
                    }
                }
                // Otherwise recurse one more level
                $out = array_merge($out, $this->flatten($v, $key, $depth + 1));
            } else {
                $out[$key] = $v;
            }
        }
        return $out;
    }

    /**
     * @param mixed $v
     */
    private function toString($v): string
    {
        if ($v === null) return '';
        if (is_bool($v)) return $v ? 'true' : 'false';
        if (is_array($v)) return json_encode($v);
        return (string) $v;
    }
}
