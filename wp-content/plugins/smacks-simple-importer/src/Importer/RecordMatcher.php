<?php
declare(strict_types=1);

namespace SmacksSI\Importer;

if (!defined('ABSPATH')) { exit; }


/**
 * Find an existing post / product matching a row's identifier.
 *
 * Used by the import writers in "update" mode to decide whether to insert a
 * new record or update an existing one. The match key (e.g. SKU for products,
 * slug for posts) is user-configurable in the mapping screen.
 *
 * Returns the matched entity ID, or 0 if no match.
 */
final class RecordMatcher
{
    /**
     * The set of fields we know how to match against. Each key maps to a method
     * that does the lookup. Keys are also what appears in the UI dropdown.
     */
    public const MATCH_KEYS_BY_TYPE = [
        'product' => ['sku', 'name', 'slug', 'id'],
        'post'    => ['slug', 'title', 'id'],
        'page'    => ['slug', 'title', 'id'],
        'cpt'     => ['slug', 'title', 'id'],
        'media'   => ['url', 'title', 'id'],
    ];

    /**
     * Look up an existing entity by match key/value for the given content type.
     *
     * @param string $contentType  'product' | 'post' | 'page' | 'cpt' | 'media'
     * @param string $matchKey     'sku' | 'slug' | 'title' | 'name' | 'url' | 'id'
     * @param string $value        The value from the source row
     * @param string|null $postType For 'cpt' content type, the actual CPT slug
     * @return int  Matched entity ID, or 0 if not found / invalid
     */
    public static function findExisting(string $contentType, string $matchKey, string $value, ?string $postType = null): int
    {
        $value = trim($value);
        if ($value === '') return 0;

        switch ($contentType) {
            case 'product':
                return self::findProduct($matchKey, $value);

            case 'post':
                return self::findPost($matchKey, $value, 'post');

            case 'page':
                return self::findPost($matchKey, $value, 'page');

            case 'cpt':
                return self::findPost($matchKey, $value, $postType ?: 'post');

            case 'media':
                return self::findMedia($matchKey, $value);
        }

        return 0;
    }

    private static function findProduct(string $matchKey, string $value): int
    {
        global $wpdb;

        switch ($matchKey) {
            case 'sku':
                if (function_exists('wc_get_product_id_by_sku')) {
                    $id = wc_get_product_id_by_sku($value);
                    return (int) $id;
                }
                // Fallback if WooCommerce isn't loaded for some reason
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $id = $wpdb->get_var($wpdb->prepare(
                    "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_sku' AND meta_value=%s LIMIT 1",
                    $value
                ));
                return (int) $id;

            case 'name':
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $id = $wpdb->get_var($wpdb->prepare(
                    "SELECT ID FROM {$wpdb->posts} WHERE post_type='product' AND post_title=%s AND post_status NOT IN ('trash','auto-draft') LIMIT 1",
                    $value
                ));
                return (int) $id;

            case 'slug':
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $id = $wpdb->get_var($wpdb->prepare(
                    "SELECT ID FROM {$wpdb->posts} WHERE post_type='product' AND post_name=%s AND post_status NOT IN ('trash','auto-draft') LIMIT 1",
                    sanitize_title($value)
                ));
                return (int) $id;

            case 'id':
                $id = (int) $value;
                if ($id > 0 && get_post($id) && get_post_type($id) === 'product') {
                    return $id;
                }
                return 0;
        }
        return 0;
    }

    private static function findPost(string $matchKey, string $value, string $postType): int
    {
        global $wpdb;

        switch ($matchKey) {
            case 'slug':
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $id = $wpdb->get_var($wpdb->prepare(
                    "SELECT ID FROM {$wpdb->posts} WHERE post_type=%s AND post_name=%s AND post_status NOT IN ('trash','auto-draft') LIMIT 1",
                    $postType,
                    sanitize_title($value)
                ));
                return (int) $id;

            case 'title':
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $id = $wpdb->get_var($wpdb->prepare(
                    "SELECT ID FROM {$wpdb->posts} WHERE post_type=%s AND post_title=%s AND post_status NOT IN ('trash','auto-draft') LIMIT 1",
                    $postType,
                    $value
                ));
                return (int) $id;

            case 'id':
                $id = (int) $value;
                if ($id > 0 && get_post($id) && get_post_type($id) === $postType) {
                    return $id;
                }
                return 0;
        }
        return 0;
    }

    private static function findMedia(string $matchKey, string $value): int
    {
        global $wpdb;

        switch ($matchKey) {
            case 'url':
                // We store the source URL in postmeta when we create an attachment;
                // that's the most reliable way to recognize a re-import of the same file.
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $id = $wpdb->get_var($wpdb->prepare(
                    "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_smackssi_source_url' AND meta_value=%s LIMIT 1",
                    $value
                ));
                return (int) $id;

            case 'title':
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $id = $wpdb->get_var($wpdb->prepare(
                    "SELECT ID FROM {$wpdb->posts} WHERE post_type='attachment' AND post_title=%s LIMIT 1",
                    $value
                ));
                return (int) $id;

            case 'id':
                $id = (int) $value;
                if ($id > 0 && get_post($id) && get_post_type($id) === 'attachment') {
                    return $id;
                }
                return 0;
        }
        return 0;
    }
}
