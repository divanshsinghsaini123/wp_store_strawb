<?php
declare(strict_types=1);

namespace SmacksSI\Importer;

if (!defined('ABSPATH')) { exit; }


use SmacksSI\Model\Product;
use SmacksSI\Model\Post;
use SmacksSI\Model\Media;

/**
 * Maps a source row (associative array) to an internal model
 * (Product, Post, or Media) using a configured field mapping
 * and the content type chosen at upload time.
 */
final class FieldMapper
{
    public const TYPE_PRODUCT = 'product';
    public const TYPE_POST = 'post';
    public const TYPE_PAGE = 'page';
    public const TYPE_CPT = 'cpt';
    public const TYPE_MEDIA = 'media';

    /** Auto-detection aliases keyed by content type then target field */
    /**
     * Yoast SEO column-name aliases. Merged into product/post/page/cpt during
     * auto-detect so common SEO column names get picked up automatically.
     */
    private const YOAST_ALIASES = [
        'yoast_title'              => ['seo_title', 'meta_title', 'yoast_title', 'page_title_seo'],
        'yoast_metadesc'           => ['meta_description', 'metadesc', 'seo_description', 'yoast_metadesc'],
        'yoast_focuskw'            => ['focus_keyword', 'focuskw', 'seo_keyword', 'focus_keyphrase'],
        'yoast_canonical'          => ['canonical', 'canonical_url', 'yoast_canonical'],
        'yoast_noindex'            => ['noindex', 'meta_robots_noindex', 'seo_noindex'],
        'yoast_og_title'           => ['og_title', 'facebook_title', 'opengraph_title'],
        'yoast_og_description'     => ['og_description', 'facebook_description', 'opengraph_description'],
        'yoast_og_image'           => ['og_image', 'facebook_image', 'opengraph_image'],
        'yoast_twitter_title'      => ['twitter_title'],
        'yoast_twitter_description' => ['twitter_description'],
        'yoast_twitter_image'      => ['twitter_image'],
    ];

    private const ALIASES = [
        self::TYPE_PRODUCT => [
            'name' => ['name', 'title', 'product_name', 'product_title', 'product'],
            'sku' => ['sku', 'code', 'product_code', 'item_code', 'part_number', 'ref'],
            'parent_sku' => ['parent_sku', 'parent', 'parent_id', 'parent_product_sku', 'group_sku', 'parent_code'],
            'description' => ['description', 'desc', 'long_description', 'body', 'content'],
            'short_description' => ['short_description', 'short_desc', 'excerpt', 'summary'],
            'regular_price' => ['regular_price', 'price', 'list_price', 'retail_price'],
            'sale_price' => ['sale_price', 'discount_price', 'special_price'],
            'stock_quantity' => ['stock_quantity', 'stock', 'quantity', 'qty', 'inventory'],
            'images' => ['images', 'image', 'image_url', 'image_urls', 'photo', 'picture'],
            'categories' => ['categories', 'category', 'cat', 'product_category'],
            'tags' => ['tags', 'tag', 'product_tags'],
            'brands' => ['brands', 'brand', 'product_brand', 'manufacturer', 'make'],
            'status' => ['status', 'published', 'active'],
        ],
        self::TYPE_POST => [
            'title' => ['title', 'name', 'post_title', 'headline'],
            'content' => ['content', 'body', 'post_content', 'description', 'text'],
            'excerpt' => ['excerpt', 'summary', 'post_excerpt', 'subtitle'],
            'slug' => ['slug', 'permalink', 'url_slug', 'post_name'],
            'status' => ['status', 'post_status', 'published'],
            'author' => ['author', 'post_author', 'writer', 'user'],
            'date' => ['date', 'post_date', 'publish_date', 'published_at', 'created_at'],
            'featured_image' => ['featured_image', 'thumbnail', 'image', 'image_url'],
            'categories' => ['categories', 'category', 'cat'],
            'tags' => ['tags', 'tag'],
        ],
        self::TYPE_PAGE => [
            'title' => ['title', 'name', 'post_title', 'page_title'],
            'content' => ['content', 'body', 'post_content', 'description'],
            'excerpt' => ['excerpt', 'summary'],
            'slug' => ['slug', 'permalink', 'url_slug'],
            'status' => ['status', 'post_status'],
            'parent_slug' => ['parent', 'parent_slug', 'parent_page'],
            'template' => ['template', 'page_template'],
            'menu_order' => ['menu_order', 'order', 'sort_order'],
            'featured_image' => ['featured_image', 'thumbnail', 'image', 'image_url'],
        ],
        self::TYPE_CPT => [
            // Same as posts but no automatic categories/tags - CPTs use their own taxonomies
            'title' => ['title', 'name', 'post_title'],
            'content' => ['content', 'body', 'post_content', 'description'],
            'excerpt' => ['excerpt', 'summary'],
            'slug' => ['slug', 'permalink', 'url_slug'],
            'status' => ['status', 'post_status'],
            'author' => ['author', 'post_author'],
            'date' => ['date', 'post_date', 'created_at'],
            'featured_image' => ['featured_image', 'thumbnail', 'image'],
        ],
        self::TYPE_MEDIA => [
            'url' => ['url', 'file', 'file_url', 'image_url', 'source', 'link'],
            'title' => ['title', 'name', 'filename'],
            'alt_text' => ['alt', 'alt_text', 'alternative_text'],
            'caption' => ['caption', 'subtitle'],
            'description' => ['description', 'desc'],
            'parent_id' => ['parent_id', 'attach_to', 'post_id'],
        ],
    ];

    private string $contentType;
    /** @var array<string, string> */
    private array $mapping;

    /**
     * @param array<string, string> $mapping target_field => source_column
     */
    public function __construct(string $contentType = self::TYPE_PRODUCT, array $mapping = [])
    {
        $this->contentType = $contentType;
        $this->mapping = $mapping;
    }

    public function getMapping(): array
    {
        return $this->mapping;
    }

    public static function autoDetect(array $headers, string $contentType = self::TYPE_PRODUCT): array
    {
        $detected = [];
        $normalized = array_map(
            fn($h) => strtolower(trim(str_replace([' ', '-'], '_', $h))),
            $headers
        );

        $aliases = self::ALIASES[$contentType] ?? self::ALIASES[self::TYPE_PRODUCT];

        // Yoast SEO fields apply to all post-like content types (not media).
        // Auto-detect them only when Yoast is actually active so we don't
        // surprise users with SEO mappings that go nowhere.
        $yoastApplicable = in_array($contentType, [
            self::TYPE_PRODUCT, self::TYPE_POST, self::TYPE_PAGE, self::TYPE_CPT
        ], true);
        $yoastActive = defined('WPSEO_VERSION') || class_exists('\WPSEO_Options');
        if ($yoastApplicable && $yoastActive) {
            $aliases = array_merge($aliases, self::YOAST_ALIASES);
        }

        foreach ($aliases as $target => $alias_list) {
            foreach ($alias_list as $alias) {
                $idx = array_search($alias, $normalized, true);
                if ($idx !== false) {
                    $detected[$target] = $headers[$idx];
                    break;
                }
            }
        }
        return $detected;
    }

    public static function getTargetFields(string $contentType = self::TYPE_PRODUCT): array
    {
        return array_keys(self::ALIASES[$contentType] ?? self::ALIASES[self::TYPE_PRODUCT]);
    }

    public static function getAllContentTypes(): array
    {
        return [self::TYPE_PRODUCT, self::TYPE_POST, self::TYPE_PAGE, self::TYPE_CPT, self::TYPE_MEDIA];
    }

    /**
     * Map a source row into the correct model for this content type.
     * Returns Product|Post|Media (no union type since we support PHP 7.4).
     *
     * @return Product|Post|Media
     */
    public function map(array $row)
    {
        switch ($this->contentType) {
            case self::TYPE_PRODUCT:
                return $this->mapProduct($row);
            case self::TYPE_POST:
            case self::TYPE_PAGE:
            case self::TYPE_CPT:
                return $this->mapPost($row);
            case self::TYPE_MEDIA:
                return $this->mapMedia($row);
            default:
                throw new \InvalidArgumentException(esc_html("Unknown content type: {$this->contentType}"));
        }
    }

    private function mapProduct(array $row)
    {
        $product = new Product();

        foreach ($this->mapping as $target => $expression) {
            if ($expression === '' || $expression === null) continue;
            // Render through the expression engine: handles both plain column
            // references ('product_name') and templated expressions ('[brand] [name]')
            $value = ExpressionEngine::render((string) $expression, $row);
            $this->setProductField($product, $target, $value);
        }

        return $product;
    }

    private function mapPost(array $row): Post
    {
        $post = new Post();
        // Caller will set post_type before passing through writer

        foreach ($this->mapping as $target => $expression) {
            if ($expression === '' || $expression === null) continue;
            $value = ExpressionEngine::render((string) $expression, $row);
            $this->setPostField($post, $target, $value);
        }
        return $post;
    }

    private function mapMedia(array $row): Media
    {
        $media = new Media();
        foreach ($this->mapping as $target => $expression) {
            if ($expression === '' || $expression === null) continue;
            $value = ExpressionEngine::render((string) $expression, $row);
            $this->setMediaField($media, $target, $value);
        }
        return $media;
    }

    private function setProductField(Product $product, string $target, string $value): void
    {
        // Yoast SEO fields - stored as post meta with _yoast_wpseo_* keys
        if (strpos($target, 'yoast_') === 0) {
            $metaKey = $this->yoastMetaKey($target);
            if ($metaKey !== null) {
                $product->meta[$metaKey] = $value;
            }
            return;
        }
        switch ($target) {
            case 'name': $product->name = $value; break;
            case 'sku': $product->sku = $value; break;
            case 'description': $product->description = $value; break;
            case 'short_description': $product->short_description = $value; break;
            case 'regular_price': $product->regular_price = $this->normalizePrice($value); break;
            case 'sale_price': $product->sale_price = $this->normalizePrice($value); break;
            case 'stock_quantity':
                $qty = (int) preg_replace('/[^0-9-]/', '', $value);
                $product->stock_quantity = $qty;
                $product->manage_stock = true;
                $product->stock_status = $qty > 0 ? 'instock' : 'outofstock';
                break;
            case 'images': $product->images = $this->parseList($value); break;
            case 'categories': $product->categories = $this->parseList($value); break;
            case 'tags': $product->tags = $this->parseList($value); break;
            case 'brands': $product->brands = $this->parseList($value); break;
            case 'status': $product->status = $this->normalizeStatus($value); break;
            default:
                // Treat unknown targets as custom meta
                if (strpos($target, 'meta:') === 0) {
                    $product->meta[substr($target, 5)] = $value;
                }
        }
    }

    private function setPostField(Post $post, string $target, string $value): void
    {
        // Yoast SEO fields - stored as post meta with _yoast_wpseo_* keys
        if (strpos($target, 'yoast_') === 0) {
            $metaKey = $this->yoastMetaKey($target);
            if ($metaKey !== null) {
                $post->meta[$metaKey] = $value;
            }
            return;
        }
        switch ($target) {
            case 'title': $post->title = $value; break;
            case 'content': $post->content = $value; break;
            case 'excerpt': $post->excerpt = $value; break;
            case 'slug': $post->slug = $value; break;
            case 'status': $post->status = $this->normalizeStatus($value); break;
            case 'author': $post->author = $value; break;
            case 'date': $post->date = $value; break;
            case 'parent_slug': $post->parent_slug = $value; break;
            case 'template': $post->template = $value; break;
            case 'menu_order': $post->menu_order = (int) $value; break;
            case 'featured_image': $post->featured_image = $value; break;
            case 'categories': $post->categories = $this->parseList($value); break;
            case 'tags': $post->tags = $this->parseList($value); break;
            default:
                // Custom taxonomies: 'tax:taxonomy_slug'
                if (strpos($target, 'tax:') === 0) {
                    $tax = substr($target, 4);
                    $post->taxonomies[$tax] = $this->parseList($value);
                } elseif (strpos($target, 'meta:') === 0) {
                    $post->meta[substr($target, 5)] = $value;
                }
        }
    }

    /**
     * Map a Yoast field target name to its actual post-meta key.
     * Returns null for unknown targets.
     */
    private function yoastMetaKey(string $target): ?string
    {
        switch ($target) {
            case 'yoast_title':                return '_yoast_wpseo_title';
            case 'yoast_metadesc':             return '_yoast_wpseo_metadesc';
            case 'yoast_focuskw':              return '_yoast_wpseo_focuskw';
            case 'yoast_canonical':            return '_yoast_wpseo_canonical';
            case 'yoast_noindex':              return '_yoast_wpseo_meta-robots-noindex';
            case 'yoast_og_title':             return '_yoast_wpseo_opengraph-title';
            case 'yoast_og_description':       return '_yoast_wpseo_opengraph-description';
            case 'yoast_og_image':             return '_yoast_wpseo_opengraph-image';
            case 'yoast_twitter_title':        return '_yoast_wpseo_twitter-title';
            case 'yoast_twitter_description':  return '_yoast_wpseo_twitter-description';
            case 'yoast_twitter_image':        return '_yoast_wpseo_twitter-image';
        }
        return null;
    }

    private function setMediaField(Media $media, string $target, string $value): void
    {
        switch ($target) {
            case 'url': $media->url = $value; break;
            case 'title': $media->title = $value; break;
            case 'alt_text': $media->alt_text = $value; break;
            case 'caption': $media->caption = $value; break;
            case 'description': $media->description = $value; break;
            case 'parent_id':
                $id = (int) $value;
                $media->parent_id = $id > 0 ? $id : null;
                break;
        }
    }

    private function normalizePrice(string $value): ?string
    {
        if ($value === '') return null;
        $cleaned = preg_replace('/[^0-9.,]/', '', $value);
        if (preg_match('/^\d{1,3}(\.\d{3})+,\d{2}$/', $cleaned)) {
            $cleaned = str_replace('.', '', $cleaned);
            $cleaned = str_replace(',', '.', $cleaned);
        } else {
            $cleaned = str_replace(',', '', $cleaned);
        }
        return $cleaned === '' ? null : $cleaned;
    }

    private function parseList(string $value): array
    {
        if ($value === '') return [];
        $separator = strpos($value, '|') !== false ? '|' : ',';
        $items = array_map('trim', explode($separator, $value));
        return array_values(array_filter($items, fn($v) => $v !== ''));
    }

    private function normalizeStatus(string $value): string
    {
        $value = strtolower(trim($value));
        if (in_array($value, ['publish', 'published', '1', 'true', 'yes', 'active'], true)) return 'publish';
        if (in_array($value, ['draft', 'pending', '0', 'false', 'no', 'inactive'], true)) return 'draft';
        if ($value === 'private') return 'private';
        return 'publish';
    }
}
