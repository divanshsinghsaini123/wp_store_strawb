<?php
declare(strict_types=1);

namespace SmacksSI\Importer;

if (!defined('ABSPATH')) { exit; }


use SmacksSI\Model\Post as PostModel;

/**
 * Writes a Post model to WordPress (posts, pages, or CPTs).
 * Uses wp_insert_post / wp_update_post - the WordPress-blessed API
 * that fires all expected hooks for plugins like SEO, multilingual, etc.
 */
final class WordPressWriter
{
    /**
     * Create or update a post. Returns the post ID.
     * Idempotent by slug+post_type - if a post with the same slug and type exists, updates it.
     */
    public function write(PostModel $post): int
    {
        if (!$post->isValid()) {
            throw new \InvalidArgumentException(
                esc_html('Invalid post: ' . implode(', ', $post->getValidationErrors()))
            );
        }

        // Verify the post type is registered
        if (!post_type_exists($post->post_type)) {
            throw new \RuntimeException(esc_html("Post type '{$post->post_type}' is not registered"));
        }

        // Resolve existing record. If the QueueManager has already done the
        // match resolution (via the user-chosen match key) it sets $post->existing_id;
        // we honor that. Otherwise fall back to legacy slug-based auto-match.
        $existing_id = 0;
        if ($post->existing_id > 0 && get_post($post->existing_id)) {
            $existing_id = $post->existing_id;
        } elseif ($post->slug !== '') {
            $existing = get_page_by_path($post->slug, OBJECT, $post->post_type);
            if ($existing) {
                $existing_id = (int) $existing->ID;
            }
        }

        $post_data = [
            'post_type'    => $post->post_type,
            'post_title'   => $post->title,
            'post_content' => $post->content,
            'post_excerpt' => $post->excerpt,
            'post_status'  => $this->normalizeStatus($post->status),
        ];

        if ($post->slug !== '') {
            $post_data['post_name'] = sanitize_title($post->slug);
        }

        if ($post->author !== null && $post->author !== '') {
            $author_id = $this->resolveAuthor($post->author);
            if ($author_id > 0) {
                $post_data['post_author'] = $author_id;
            }
        }

        if ($post->date !== null && $post->date !== '') {
            $ts = strtotime($post->date);
            if ($ts !== false) {
                $post_data['post_date'] = gmdate('Y-m-d H:i:s', $ts);
                $post_data['post_date_gmt'] = gmdate('Y-m-d H:i:s', $ts);
            }
        }

        if ($post->menu_order !== null) {
            $post_data['menu_order'] = $post->menu_order;
        }

        if ($post->parent_id !== null) {
            $post_data['post_parent'] = $post->parent_id;
        } elseif ($post->parent_slug !== null && $post->parent_slug !== '') {
            $parent = get_page_by_path($post->parent_slug, OBJECT, $post->post_type);
            if ($parent) {
                $post_data['post_parent'] = (int) $parent->ID;
            }
        }

        if ($existing_id > 0) {
            $post_data['ID'] = $existing_id;
            $result = wp_update_post($post_data, true);
        } else {
            $result = wp_insert_post($post_data, true);
        }

        if (is_wp_error($result)) {
            throw new \RuntimeException(esc_html('wp_insert_post failed: ' . $result->get_error_message()));
        }
        $post_id = (int) $result;
        if ($post_id === 0) {
            throw new \RuntimeException(esc_html('wp_insert_post returned 0'));
        }

        // Page template (pages only)
        if ($post->template !== null && $post->template !== '' && $post->post_type === 'page') {
            update_post_meta($post_id, '_wp_page_template', $post->template);
        }

        // Categories (only if post type supports it)
        if (!empty($post->categories) && taxonomy_exists('category')) {
            $cat_ids = $this->getOrCreateTerms($post->categories, 'category');
            wp_set_object_terms($post_id, $cat_ids, 'category');
        }

        // Tags
        if (!empty($post->tags) && taxonomy_exists('post_tag')) {
            wp_set_object_terms($post_id, $post->tags, 'post_tag');
        }

        // Custom taxonomies
        foreach ($post->taxonomies as $tax_slug => $terms) {
            if (!taxonomy_exists($tax_slug)) continue;
            $term_ids = $this->getOrCreateTerms($terms, $tax_slug);
            wp_set_object_terms($post_id, $term_ids, $tax_slug);
        }

        // Featured image
        if ($post->featured_image !== null && $post->featured_image !== '') {
            $att_id = $this->sideloadImage($post->featured_image, $post_id);
            if ($att_id > 0) {
                set_post_thumbnail($post_id, $att_id);
            }
        }

        // Arbitrary meta
        foreach ($post->meta as $key => $value) {
            if ($key === '' || $value === null) continue;
            update_post_meta($post_id, $key, $value);
        }

        return $post_id;
    }

    private function normalizeStatus(string $status): string
    {
        $status = strtolower(trim($status));
        $allowed = ['publish', 'draft', 'pending', 'private', 'future'];
        if (in_array($status, $allowed, true)) return $status;
        if (in_array($status, ['published', '1', 'true', 'yes', 'active'], true)) return 'publish';
        if (in_array($status, ['0', 'false', 'no', 'inactive'], true)) return 'draft';
        return 'publish';
    }

    private function resolveAuthor(string $author): int
    {
        if (is_numeric($author)) {
            $user = get_userdata((int) $author);
            return $user ? (int) $user->ID : 0;
        }
        $user = get_user_by('login', $author) ?: get_user_by('email', $author) ?: get_user_by('slug', $author);
        return $user ? (int) $user->ID : 0;
    }

    /**
     * @param string[] $names
     * @return int[]
     */
    private function getOrCreateTerms(array $names, string $taxonomy): array
    {
        $ids = [];
        foreach ($names as $name) {
            $name = trim((string) $name);
            if ($name === '') continue;

            // Support "Parent > Child" for hierarchical taxonomies
            if (is_taxonomy_hierarchical($taxonomy) && strpos($name, '>') !== false) {
                $parts = array_map('trim', explode('>', $name));
                $parent_id = 0;
                $term_id = 0;
                foreach ($parts as $part) {
                    if ($part === '') continue;
                    $term_id = $this->getOrCreateTerm($part, $taxonomy, $parent_id);
                    $parent_id = $term_id;
                }
                if ($term_id > 0) $ids[] = $term_id;
            } else {
                $term_id = $this->getOrCreateTerm($name, $taxonomy);
                if ($term_id > 0) $ids[] = $term_id;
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
            $existing = get_term_by('slug', sanitize_title($name), $taxonomy);
            return $existing ? (int) $existing->term_id : 0;
        }
        return (int) $result['term_id'];
    }

    private function sideloadImage(string $url, int $parent_id): int
    {
        if (!filter_var($url, FILTER_VALIDATE_URL)) return 0;

        if (!function_exists('media_sideload_image')) {
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';
        }

        // Dedup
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
}
