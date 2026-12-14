<?php
declare(strict_types=1);

namespace SmacksSI\Adapters;

if (!defined('ABSPATH')) { exit; }


/**
 * XML source adapter.
 *
 * Most product/post XML feeds look like:
 *
 *   <products>
 *     <product>
 *       <name>X</name>
 *       <sku>A-1</sku>
 *       <price>10.00</price>
 *     </product>
 *     <product>...</product>
 *   </products>
 *
 * We auto-detect the repeating element: walk the tree and find the deepest
 * element with the most repeated children. That becomes the "item" element.
 * Each child element of one item becomes a field; attributes become fields
 * prefixed with @.
 *
 * For each item, fields are:
 *   - Child element text content: <name>X</name>           -> field "name"
 *   - Element attributes: <product sku="A-1">              -> field "@sku"
 *   - Nested element text:  <pricing><regular>10</regular> -> field "pricing.regular"
 *
 * This handles the common case without XPath. Power users with weird formats
 * can still preprocess to CSV. Full XPath support is planned for a future release.
 */
final class XmlAdapter implements SourceAdapterInterface
{
    private string $file_path;
    /** @var array<int, array<string, string>> */
    private array $rows = [];
    /** @var string[] */
    private array $headers = [];
    private string $itemElementName = '';
    private bool $opened = false;

    public function __construct(string $file_path)
    {
        if (!file_exists($file_path)) {
            throw new SourceException(esc_html("XML file not found: {$file_path}"));
        }
        $this->file_path = $file_path;
    }

    public function open(): void
    {
        if ($this->opened) return;

        // Suppress libxml errors so we can fail cleanly with a useful message
        $previous = libxml_use_internal_errors(true);
        $xml = @simplexml_load_file($this->file_path);
        if ($xml === false) {
            $errors = libxml_get_errors();
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
            $msg = !empty($errors) ? trim($errors[0]->message) : 'Invalid XML';
            throw new SourceException(esc_html('Could not parse XML: ' . $msg));
        }
        libxml_use_internal_errors($previous);

        // Find the repeating element
        $itemNodes = $this->findRepeatingItems($xml);
        if (empty($itemNodes)) {
            throw new SourceException(esc_html('Could not find a repeating element in the XML. Expected something like <products><product>...</product><product>...</product></products>'));
        }

        // Extract fields from each item
        $allKeys = [];
        $rawRows = [];
        foreach ($itemNodes as $node) {
            $flat = $this->flattenElement($node);
            $rawRows[] = $flat;
            foreach (array_keys($flat) as $k) {
                $allKeys[$k] = true;
            }
        }

        $this->headers = array_keys($allKeys);

        // Build aligned rows
        foreach ($rawRows as $r) {
            $row = [];
            foreach ($this->headers as $h) {
                $row[$h] = isset($r[$h]) ? $r[$h] : '';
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

    public function getItemElementName(): string
    {
        return $this->itemElementName;
    }

    /**
     * Walk the tree to find the element whose name repeats most often as a child
     * of the same parent. That's almost certainly the "item" element.
     *
     * @return \SimpleXMLElement[]
     */
    private function findRepeatingItems(\SimpleXMLElement $root): array
    {
        $bestCount = 0;
        $bestName = '';
        $bestParent = null;

        $this->walkForRepetition($root, $bestCount, $bestName, $bestParent);

        if ($bestParent === null || $bestName === '') {
            // Fallback: maybe the root itself contains a single repeating element
            // (very common): just take the direct children
            $children = [];
            foreach ($root->children() as $child) {
                $children[] = $child;
            }
            if (count($children) > 1) {
                $this->itemElementName = $children[0]->getName();
                return $children;
            }
            // Or root has one wrapper child, look inside it
            if (count($children) === 1) {
                $inner = [];
                foreach ($children[0]->children() as $c) $inner[] = $c;
                if (count($inner) > 0) {
                    $this->itemElementName = $inner[0]->getName();
                    return $inner;
                }
            }
            return [];
        }

        $this->itemElementName = $bestName;

        // Collect all $bestName children of $bestParent
        $items = [];
        foreach ($bestParent->children() as $child) {
            if ($child->getName() === $bestName) {
                $items[] = $child;
            }
        }
        return $items;
    }

    /**
     * Recursive walker that tracks which (parent, child-name) pair has the most
     * repetitions across the document.
     */
    private function walkForRepetition(
        \SimpleXMLElement $node,
        int &$bestCount,
        string &$bestName,
        ?\SimpleXMLElement &$bestParent
    ): void {
        // Count children by name
        $counts = [];
        $children = [];
        foreach ($node->children() as $child) {
            $name = $child->getName();
            if (!isset($counts[$name])) $counts[$name] = 0;
            $counts[$name]++;
            $children[] = $child;
        }

        // If a child name repeats more than the current best, update
        foreach ($counts as $name => $count) {
            if ($count > $bestCount && $count > 1) {
                $bestCount = $count;
                $bestName = $name;
                $bestParent = $node;
            }
        }

        // Recurse into children (depth-limited to avoid weird deep XML)
        foreach ($children as $child) {
            $this->walkForRepetition($child, $bestCount, $bestName, $bestParent);
        }
    }

    /**
     * Flatten an item element into a key-value array.
     * - Child elements become keys (text content as value)
     * - Attributes become @attrname keys
     * - Nested elements use dot notation
     * - Repeating children of the same name get joined with pipe
     */
    private function flattenElement(\SimpleXMLElement $node, string $prefix = '', int $depth = 0): array
    {
        $out = [];

        // Attributes
        foreach ($node->attributes() as $attrName => $attrValue) {
            $key = ($prefix === '' ? '@' : $prefix . '.@') . $attrName;
            $out[$key] = (string) $attrValue;
        }

        // Children - group by name to detect repetition
        $byName = [];
        foreach ($node->children() as $child) {
            $name = $child->getName();
            if (!isset($byName[$name])) $byName[$name] = [];
            $byName[$name][] = $child;
        }

        foreach ($byName as $name => $nodes) {
            $keyBase = $prefix === '' ? $name : $prefix . '.' . $name;

            if (count($nodes) === 1) {
                $child = $nodes[0];
                // Has its own children? Recurse (depth-limited)
                if (count($child->children()) > 0 && $depth < 2) {
                    $out = array_merge($out, $this->flattenElement($child, $keyBase, $depth + 1));
                } else {
                    $out[$keyBase] = trim((string) $child);
                    // Attributes on this single child
                    foreach ($child->attributes() as $attrName => $attrValue) {
                        $out[$keyBase . '.@' . $attrName] = (string) $attrValue;
                    }
                }
            } else {
                // Repeating element - join values with pipe (mirrors CSV multi-value)
                $values = [];
                foreach ($nodes as $n) {
                    $values[] = trim((string) $n);
                }
                $out[$keyBase] = implode('|', $values);
            }
        }

        // If the node itself has text content and no useful children, use that
        $directText = trim((string) $node);
        if ($directText !== '' && empty($out) && $prefix === '') {
            $out['_value'] = $directText;
        }

        return $out;
    }
}
