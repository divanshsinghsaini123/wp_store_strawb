<?php
declare(strict_types=1);

namespace SmacksSI\Model;

if (!defined('ABSPATH')) { exit; }


/**
 * Canonical model for WordPress posts, pages, and custom post types.
 * One model serves all three because they share the same underlying structure
 * (wp_posts table). The post_type field differentiates them.
 */
final class Post
{
    public string $post_type = 'post'; // 'post', 'page', or a CPT slug
    public string $title = '';
    public string $content = '';
    public string $excerpt = '';
    public string $status = 'publish';
    public string $slug = '';

    /**
     * If set (>0), the writer should update this existing post rather than
     * running its own slug-based match. Used when the QueueManager has already
     * resolved the existing record via the user-chosen match key.
     */
    public int $existing_id = 0;

    public ?string $author = null;     // Username or numeric ID
    public ?string $date = null;       // ISO-ish date, parsed flexibly

    public ?int $parent_id = null;     // For pages
    public ?string $parent_slug = null; // Alternative: parent by slug
    public ?string $template = null;   // Page template
    public ?int $menu_order = null;

    public ?string $featured_image = null; // URL

    /** @var string[] Category names (for posts and CPTs that support category) */
    public array $categories = [];

    /** @var string[] Tag names */
    public array $tags = [];

    /**
     * Custom taxonomies for CPTs.
     * Shape: ['taxonomy_slug' => ['term1', 'term2']]
     * @var array<string, string[]>
     */
    public array $taxonomies = [];

    /**
     * Arbitrary post meta (custom fields).
     * Shape: ['meta_key' => 'meta_value']
     * @var array<string, string|null>
     */
    public array $meta = [];

    /**
     * Stable source identifier for idempotent re-imports.
     * Falls back through: explicit identifier → slug → title hash
     */
    public string $source_identifier_override = '';

    public function getSourceIdentifier(): string
    {
        if ($this->source_identifier_override !== '') {
            return $this->source_identifier_override;
        }
        if ($this->slug !== '') {
            return $this->post_type . ':' . $this->slug;
        }
        return $this->post_type . ':' . md5($this->title);
    }

    public function isValid(): bool
    {
        return $this->title !== '' || $this->content !== '';
    }

    public function getValidationErrors(): array
    {
        $errors = [];
        if ($this->title === '' && $this->content === '') {
            $errors[] = 'Title or content is required';
        }
        if ($this->post_type === '') {
            $errors[] = 'Post type is required';
        }
        return $errors;
    }
}
