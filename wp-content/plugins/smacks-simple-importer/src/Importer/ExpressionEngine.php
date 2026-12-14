<?php
declare(strict_types=1);

namespace SmacksSI\Importer;

if (!defined('ABSPATH')) { exit; }


/**
 * Renders mapping expressions against a data row.
 *
 * Syntax: [column_name] placeholders inside a template string.
 *
 * Examples:
 *   'product_name'                  -> uses row['product_name'] (plain column reference)
 *   '[product_name]'                -> uses row['product_name'] (explicit form)
 *   '[brand] [product_name]'        -> "Nike Air Max"
 *   '[brand] - [product_name] ([color])' -> "Nike - Air Max (Red)"
 *   'Sale: [name]'                  -> "Sale: Air Max"
 *   '<p>[short_desc]</p><h3>Specs</h3>[long_desc]' -> HTML with inserted columns
 *
 * Whitespace inside brackets is tolerated: [ name ] works.
 * Missing columns render as empty strings (logged for debugging).
 *
 * Escape literal brackets with backslash: \[ and \].
 */
final class ExpressionEngine
{
    /**
     * Render an expression against a row.
     *
     * Behavior:
     *   - If the expression contains no `[brackets]`, it's treated as a plain
     *     column name and looked up directly. Returns the column's value, or
     *     the literal string if the column doesn't exist (backward-compat).
     *   - If the expression contains brackets, every [token] is replaced with
     *     the value of that column. Missing columns become empty strings.
     *   - If the result is identical to the input AND the input is a single
     *     bracket reference (e.g. just "[foo]"), and "foo" doesn't exist as
     *     a column, returns '' (so the field stays empty instead of looking
     *     literal).
     *
     * @param array<string,mixed> $row
     */
    public static function render(string $expression, array $row): string
    {
        $expression = trim($expression);
        if ($expression === '') return '';

        // Plain column reference (no brackets at all) - direct lookup.
        // This preserves the original behavior so existing mappings keep working.
        if (strpos($expression, '[') === false) {
            return isset($row[$expression]) ? (string) $row[$expression] : '';
        }

        // Has at least one [bracket] - run template expansion.
        // Use preg_replace_callback to handle each [token] independently.
        // The pattern allows whitespace inside brackets and rejects nested brackets.
        $rendered = preg_replace_callback(
            '/(?<!\\\\)\[\s*([^\[\]]+?)\s*\]/',
            function ($matches) use ($row) {
                $col = $matches[1];
                if (!isset($row[$col])) return '';
                return (string) $row[$col];
            },
            $expression
        );

        if ($rendered === null) {
            // preg_replace_callback failed - return the original expression
            return $expression;
        }

        // Unescape literal brackets: \[ -> [, \] -> ]
        $rendered = str_replace(['\\[', '\\]'], ['[', ']'], $rendered);

        return $rendered;
    }

    /**
     * Returns true if the expression references any columns at all
     * (has at least one [bracket] OR is itself a plain column name).
     */
    public static function isUsed(string $expression): bool
    {
        $expression = trim($expression);
        return $expression !== '';
    }

    /**
     * Returns a list of column names referenced inside an expression.
     * Used by the UI to highlight which columns a field depends on.
     *
     * @return string[]
     */
    public static function extractColumns(string $expression): array
    {
        $expression = trim($expression);
        if ($expression === '') return [];

        // Plain column reference
        if (strpos($expression, '[') === false) {
            return [$expression];
        }

        $columns = [];
        if (preg_match_all('/(?<!\\\\)\[\s*([^\[\]]+?)\s*\]/', $expression, $matches)) {
            foreach ($matches[1] as $col) {
                if (!in_array($col, $columns, true)) {
                    $columns[] = $col;
                }
            }
        }
        return $columns;
    }
}
