<?php
declare(strict_types=1);

namespace SmacksSI\Importer;

if (!defined('ABSPATH')) { exit; }


/**
 * The three import behaviors the user can choose at start time.
 *
 *   INSERT_ONLY     : create new records only. If a row matches an existing
 *                     record by match-key, skip it (counted as skipped).
 *
 *   UPDATE_INSERT   : update if matched, insert if not. The recommended mode
 *                     for ongoing syncs against a supplier feed.
 *
 *   UPDATE_SKIP     : update if matched, skip if not. Useful for bulk-edit
 *                     workflows where you only want to touch known records.
 *
 * The match-key (sku, slug, title, id, url, etc.) is also chosen at start time
 * and is content-type-specific. See RecordMatcher::MATCH_KEYS_BY_TYPE.
 */
final class ImportMode
{
    public const INSERT_ONLY   = 'insert';
    public const UPDATE_INSERT = 'update_insert';
    public const UPDATE_SKIP   = 'update_skip';

    /**
     * Whether the given mode permits creating new records.
     */
    public static function allowsInsert(string $mode): bool
    {
        return $mode === self::INSERT_ONLY || $mode === self::UPDATE_INSERT;
    }

    /**
     * Whether the given mode permits updating existing records.
     */
    public static function allowsUpdate(string $mode): bool
    {
        return $mode === self::UPDATE_INSERT || $mode === self::UPDATE_SKIP;
    }

    /**
     * All valid mode values, in UI display order.
     *
     * @return array<int, array{value:string, label:string, description:string}>
     */
    public static function listModes(): array
    {
        return [
            [
                'value' => self::UPDATE_INSERT,
                'label' => 'Update existing, insert new (sync)',
                'description' => 'Match against existing records; update what matches, create what does not. Recommended for ongoing syncs.',
            ],
            [
                'value' => self::INSERT_ONLY,
                'label' => 'Insert new only',
                'description' => 'Create new records. Skip any row that matches an existing record (no overwriting).',
            ],
            [
                'value' => self::UPDATE_SKIP,
                'label' => 'Update existing only',
                'description' => 'Match against existing records; update what matches. Skip rows that have no existing record.',
            ],
        ];
    }
}
