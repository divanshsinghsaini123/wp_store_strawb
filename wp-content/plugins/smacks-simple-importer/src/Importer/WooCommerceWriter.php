<?php
declare(strict_types=1);

namespace SmacksSI\Importer;

if (!defined('ABSPATH')) { exit; }


use SmacksSI\Model\Product as ProductModel;

/**
 * Writes a Product model to WooCommerce using native WC_Product CRUD classes.
 *
 * Critical: we use the CRUD classes, NOT direct wp_posts/wp_postmeta writes.
 * CRUD respects all WC and plugin hooks (subscriptions, multilingual, SEO, etc.)
 * and stays compatible with HPOS and future WC architecture changes.
 *
 * Handles simple WooCommerce products.
 */
final class WooCommerceWriter
{
    /**
     * Create or update a product. Returns the WC product ID.
     * Idempotent by SKU - if SKU exists, updates instead of creating a duplicate.
     */
    public function write(ProductModel $product_model): int
    {
        if (!$product_model->isValid()) {
            throw new \InvalidArgumentException(
                esc_html('Invalid product: ' . implode(', ', $product_model->getValidationErrors()))
            );
        }

        // Resolve existing record. If the QueueManager has already done the
        // match resolution (via the user-chosen match key) it sets $product_model->existing_id;
        // honor that. Otherwise fall back to legacy SKU-based auto-match.
        $existing_id = 0;
        if ($product_model->existing_id > 0 && get_post($product_model->existing_id)) {
            $existing_id = $product_model->existing_id;
        } elseif ($product_model->sku !== '') {
            $existing_id = (int) wc_get_product_id_by_sku($product_model->sku);
        }

        if ($existing_id > 0) {
            $wc_product = wc_get_product($existing_id);
            if (!$wc_product instanceof \WC_Product_Simple) {
                // If somehow the existing record is a different type, coerce
                // to simple. This keeps the import predictable for the free
                // tier which only handles simple products.
                wp_set_object_terms($existing_id, 'simple', 'product_type');
                $wc_product = new \WC_Product_Simple($existing_id);
            }
        } else {
            $wc_product = new \WC_Product_Simple();
        }

        // Core fields
        $wc_product->set_name($product_model->name);
        $wc_product->set_status($product_model->status);

        if ($product_model->description !== '') {
            $wc_product->set_description($product_model->description);
        }
        if ($product_model->short_description !== '') {
            $wc_product->set_short_description($product_model->short_description);
        }
        if ($product_model->sku !== '') {
            $wc_product->set_sku($product_model->sku);
        }

        // Pricing
        if ($product_model->regular_price !== null) {
            $wc_product->set_regular_price($product_model->regular_price);
        }
        if ($product_model->sale_price !== null) {
            $wc_product->set_sale_price($product_model->sale_price);
        }

        // Stock
        $wc_product->set_manage_stock($product_model->manage_stock);
        if ($product_model->manage_stock && $product_model->stock_quantity !== null) {
            $wc_product->set_stock_quantity($product_model->stock_quantity);
        }
        $wc_product->set_stock_status($product_model->stock_status);

        // Categories
        if (!empty($product_model->categories)) {
            $category_ids = $this->getOrCreateTerms($product_model->categories, 'product_cat');
            $wc_product->set_category_ids($category_ids);
        }

        // Tags
        if (!empty($product_model->tags)) {
            $tag_ids = $this->getOrCreateTerms($product_model->tags, 'product_tag');
            $wc_product->set_tag_ids($tag_ids);
        }

        // Brands - delayed until after product is saved (need a post ID for wp_set_object_terms)
        // We'll attach them after $wc_product->save() below.

        // Attributes (non-variation product properties, e.g. "Brand: Nike",
        // "Material: Cotton") - displayed on the product page as additional info.
        if (!empty($product_model->attributes)) {
            $wc_attributes = $this->buildWcAttributes($product_model->attributes);
            $wc_product->set_attributes($wc_attributes);
        }

        // Save the product
        $product_id = $wc_product->save();

        if ($product_id === 0) {
            throw new \RuntimeException(esc_html('WooCommerce returned 0 when saving product'));
        }

        // Images
        if (!empty($product_model->images)) {
            $this->attachImages($product_id, $product_model->images);
        }

        // Brands - written after save because we need the product ID for wp_set_object_terms.
        // Auto-detects which brand plugin/taxonomy is active and writes accordingly.
        if (!empty($product_model->brands)) {
            $this->attachBrands($product_id, $product_model->brands, $wc_product);
        }

        // Custom meta (Yoast SEO fields, user-defined meta:foo mappings, etc.)
        if (!empty($product_model->meta) && is_array($product_model->meta)) {
            foreach ($product_model->meta as $key => $value) {
                if ($value === null || $value === '') continue;
                update_post_meta($product_id, $key, $value);
            }
        }

        return $product_id;
    }

    /**
     * Detect which brand taxonomy is registered on this site and write the brand
     * terms there. Falls back to a local "Brand" attribute if no taxonomy is found.
     *
     * Detection priority (highest first):
     *   1. product_brand  - native WooCommerce brands (WC 9.4+, Nov 2024)
     *   2. pwb-brand      - Perfect Brands for WooCommerce
     *   3. yith_product_brand - YITH WooCommerce Brands Add-On
     *   4. berocket_brand - WooCommerce Brands by BeRocket
     *   5. (fallback)     - local "Brand" attribute on the product itself
     *
     * @param string[] $brands
     */
    private function attachBrands(int $product_id, array $brands, \WC_Product $wc_product): void
    {
        $candidates = ['product_brand', 'pwb-brand', 'yith_product_brand', 'berocket_brand'];
        $taxonomy = null;
        foreach ($candidates as $tax) {
            if (taxonomy_exists($tax)) { $taxonomy = $tax; break; }
        }

        if ($taxonomy !== null) {
            $term_ids = $this->getOrCreateTerms($brands, $taxonomy);
            if (!empty($term_ids)) {
                wp_set_object_terms($product_id, $term_ids, $taxonomy);
            }
            return;
        }

        // Fallback: add a local "Brand" attribute so the data is still visible
        // on the product page even without a brand plugin.
        $existing = $wc_product->get_attributes();
        $brand_attr = new \WC_Product_Attribute();
        $brand_attr->set_id(0);
        $brand_attr->set_name('Brand');
        $brand_attr->set_options($brands);
        $brand_attr->set_position(count($existing));
        $brand_attr->set_visible(true);
        $brand_attr->set_variation(false);
        $existing[] = $brand_attr;
        $wc_product->set_attributes($existing);
        $wc_product->save();
    }


    /**
     * Build the array of WC_Product_Attribute objects from internal attribute arrays.
     * Each input entry has keys: name, values, visible, variation.
     * Aggregates entries with the same name into a single attribute with merged values.
     *
     * @param array<int, array{name: string, values: string[], visible: bool, variation: bool}> $attrs
     * @return \WC_Product_Attribute[]
     */
    private function buildWcAttributes(array $attrs): array
    {
        // Group by name
        $grouped = [];
        foreach ($attrs as $a) {
            if (!is_array($a)) continue;
            $name = isset($a['name']) ? (string) $a['name'] : '';
            if ($name === '') continue;
            if (!isset($grouped[$name])) {
                $grouped[$name] = [
                    'values'    => [],
                    'variation' => !empty($a['variation']),
                    'visible'   => !isset($a['visible']) || $a['visible'] === true,
                ];
            }
            $values = $a['values'] ?? [];
            if (!is_array($values)) $values = [$values];
            foreach ($values as $v) {
                $v = trim((string) $v);
                if ($v !== '' && !in_array($v, $grouped[$name]['values'], true)) {
                    $grouped[$name]['values'][] = $v;
                }
            }
        }

        $out = [];
        $position = 0;
        foreach ($grouped as $name => $info) {
            $attr = new \WC_Product_Attribute();
            $tax = 'pa_' . sanitize_title($name);

            if (taxonomy_exists($tax)) {
                // Global attribute - reference by taxonomy
                $term_ids = $this->getOrCreateTerms($info['values'], $tax);
                $attr->set_id(wc_attribute_taxonomy_id_by_name($tax));
                $attr->set_name($tax);
                $attr->set_options($term_ids);
            } else {
                // Local attribute - just a name + values
                $attr->set_id(0);
                $attr->set_name(ucfirst($name));
                $attr->set_options($info['values']);
            }
            $attr->set_position($position++);
            $attr->set_visible($info['visible']);
            $attr->set_variation($info['variation']);
            $out[] = $attr;
        }
        return $out;
    }

    /**
     * Sideload a single image for variations. Smaller helper since variations
     * only have one image, not a gallery.
     */
    private function sideloadImage(string $url, int $parent_id): int
    {
        if (!filter_var($url, FILTER_VALIDATE_URL)) return 0;
        if (!function_exists('media_sideload_image')) {
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';
        }
        // Dedupe by source URL
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_smackssi_source_url' AND meta_value = %s LIMIT 1",
            $url
        ));
        if ($existing) return (int) $existing;
        $id = media_sideload_image($url, $parent_id, null, 'id');
        if (is_wp_error($id)) return 0;
        update_post_meta((int) $id, '_smackssi_source_url', $url);
        return (int) $id;
    }

    /**
     * Get or create taxonomy terms by name. Handles nested categories
     * via the "Parent > Child" syntax.
     *
     * @param string[] $names
     * @return int[]
     */
    private function getOrCreateTerms(array $names, string $taxonomy): array
    {
        $ids = [];
        foreach ($names as $name) {
            $name = trim($name);
            if ($name === '') {
                continue;
            }

            // Support "Parent > Child" for nested categories
            if ($taxonomy === 'product_cat' && strpos($name, '>') !== false) {
                $parts = array_map('trim', explode('>', $name));
                $parent_id = 0;
                $term_id = 0;
                foreach ($parts as $part) {
                    if ($part === '') continue;
                    $term_id = $this->getOrCreateTerm($part, $taxonomy, $parent_id);
                    $parent_id = $term_id;
                }
                if ($term_id > 0) {
                    $ids[] = $term_id;
                }
            } else {
                $term_id = $this->getOrCreateTerm($name, $taxonomy);
                if ($term_id > 0) {
                    $ids[] = $term_id;
                }
            }
        }
        return $ids;
    }

    private function getOrCreateTerm(string $name, string $taxonomy, int $parent = 0): int
    {
        $existing = get_term_by('name', $name, $taxonomy);
        if ($existing && (int) $existing->parent === $parent) {
            return (int) $existing->term_id;
        }

        $result = wp_insert_term($name, $taxonomy, ['parent' => $parent]);
        if (is_wp_error($result)) {
            // Term might already exist with same name but different parent - try slug match
            $existing = get_term_by('slug', sanitize_title($name), $taxonomy);
            return $existing ? (int) $existing->term_id : 0;
        }
        return (int) $result['term_id'];
    }

    /**
     * Sideload images from URLs and attach them to the product.
     *
     * MVP: synchronous. Production: queue each image as a separate Action Scheduler job.
     */
    private function attachImages(int $product_id, array $image_urls): void
    {
        if (!function_exists('media_sideload_image')) {
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';
        }

        $attachment_ids = [];
        foreach ($image_urls as $url) {
            $url = trim($url);
            if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
                continue;
            }

            // Check if we've already sideloaded this URL (dedup)
            $existing = $this->findAttachmentByUrl($url);
            if ($existing > 0) {
                $attachment_ids[] = $existing;
                continue;
            }

            // Sideload
            $attachment_id = media_sideload_image($url, $product_id, null, 'id');
            if (is_wp_error($attachment_id)) {
                continue; // Skip failed images, don't fail the whole product
            }

            // Store source URL as meta for future dedup
            update_post_meta((int) $attachment_id, '_smackssi_source_url', $url);
            $attachment_ids[] = (int) $attachment_id;
        }

        if (empty($attachment_ids)) {
            return;
        }

        // First image becomes featured, rest go in gallery
        $featured_id = array_shift($attachment_ids);
        set_post_thumbnail($product_id, $featured_id);

        if (!empty($attachment_ids)) {
            update_post_meta($product_id, '_product_image_gallery', implode(',', $attachment_ids));
        }
    }

    private function findAttachmentByUrl(string $url): int
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $id = $wpdb->get_var($wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_smackssi_source_url' AND meta_value = %s LIMIT 1",
            $url
        ));
        return (int) ($id ?? 0);
    }
}
