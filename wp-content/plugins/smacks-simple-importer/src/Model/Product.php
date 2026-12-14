<?php
declare(strict_types=1);

namespace SmacksSI\Model;

if (!defined('ABSPATH')) { exit; }


/**
 * The canonical internal product representation.
 *
 * All source adapters (CSV, Excel, JSON, XML) map into this model.
 * The WooCommerce writer reads from this model and creates simple products.
 */
final class Product
{
    public string $sku = '';
    public string $name = '';
    public string $description = '';
    public string $short_description = '';

    public string $status = 'publish';

    /**
     * If set (>0), the writer should treat this as an update of an existing
     * product with that ID rather than running its own match logic. Used when
     * the QueueManager has already resolved the existing-record match via the
     * user-chosen match key.
     */
    public int $existing_id = 0;

    public ?string $regular_price = null;
    public ?string $sale_price = null;

    public ?int $stock_quantity = null;
    public bool $manage_stock = false;
    public string $stock_status = 'instock';

    /** @var string[] Image URLs, first is featured. */
    public array $images = [];

    /** @var string[] Category names (will be created if missing). */
    public array $categories = [];

    /** @var string[] Tag names. */
    public array $tags = [];

    /** @var string[] Brand names. */
    public array $brands = [];

    /** @var array<string, string|null> Free-form meta to write to post_meta. */
    public array $meta = [];

    /**
     * Non-variation product attributes (e.g. "Material: Cotton", "Brand: Nike").
     * Each entry is an array with keys: name (string), values (string[]), visible (bool).
     * @var array<int, array{name: string, values: string[], visible: bool, variation: bool}>
     */
    public array $attributes = [];

    /**
     * Source row identifier - usually the SKU but can be overridden.
     * Used for the ID mapping table so re-imports update instead of duplicate.
     */
    public function getSourceIdentifier(): string
    {
        return $this->sku !== '' ? $this->sku : md5($this->name);
    }

    public function isValid(): bool
    {
        return $this->name !== '';
    }

    public function getValidationErrors(): array
    {
        $errors = [];
        if ($this->name === '') {
            $errors[] = 'Product name is required';
        }
        return $errors;
    }
}
