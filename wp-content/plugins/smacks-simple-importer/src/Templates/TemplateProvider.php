<?php
declare(strict_types=1);

namespace SmacksSI\Templates;

if (!defined('ABSPATH')) { exit; }


/**
 * Pre-built templates users can download as starting points.
 *
 * Internally, each content type's data is defined ONCE as a 2D array
 * (header row + sample data rows). All four output formats (CSV, XLSX,
 * JSON, XML) are generated from that same data, so adding a new content
 * type or changing sample rows updates every format at once.
 *
 * Template keys follow the pattern: {content_type}-{format}
 *   products-csv, products-xlsx, products-json, products-xml
 *   posts-csv, posts-xlsx, posts-json, posts-xml
 *   pages-csv, ...
 *   media-csv, ...
 */
final class TemplateProvider
{
    /**
     * The canonical data per content type.
     * First sub-array = headers. Subsequent sub-arrays = data rows.
     *
     * @return array<string, array<int, array<int, string>>>
     */
    private static function data(): array
    {
        return [
            'product' => [
                ['sku', 'name', 'description', 'short_description', 'regular_price', 'sale_price', 'stock_quantity', 'categories', 'tags', 'brands', 'image', 'status'],
                ['SKU-001', 'Example Product One', 'A clear description of what this product is. HTML is supported.', 'A short blurb that appears under the title.', '29.99', '24.99', '50', 'Apparel > Shirts', 'cotton|casual', 'Acme', 'https://example.com/images/product1.jpg', 'publish'],
                ['SKU-002', 'Example Product Two', 'Replace this with your actual product copy.', '', '49.99', '', '25', 'Apparel > Pants', 'denim|premium', 'Acme', 'https://example.com/images/product2.jpg', 'publish'],
                ['SKU-003', 'Example Product Three', 'Each row becomes one product.', 'Accessory for everyday wear.', '15.00', '', '100', 'Accessories', 'accessory|gift', 'OtherBrand', 'https://example.com/images/product3.jpg', 'draft'],
            ],
            'post' => [
                ['title', 'content', 'excerpt', 'slug', 'status', 'author', 'date', 'categories', 'tags', 'featured_image'],
                ['Welcome to our blog', '<p>This is the full post content. HTML works.</p>', 'Short summary.', 'welcome-to-our-blog', 'publish', 'admin', '2026-01-15', 'News > Announcements', 'welcome|intro', 'https://example.com/images/welcome.jpg'],
                ['How we built our product', '<p>Use post content for long-form writing.</p>', 'The story behind our company.', 'how-we-built-our-product', 'publish', 'admin', '2026-02-01', 'Case Studies', 'behind-the-scenes', 'https://example.com/images/build.jpg'],
                ['Draft post example', 'This post is saved as a draft.', '', 'draft-post-example', 'draft', 'admin', '', 'Drafts', '', ''],
                ['Scheduled post example', '<p>Will publish in the future.</p>', '', 'scheduled-example', 'future', 'admin', '2026-12-01 09:00:00', 'News', 'announcement', ''],
            ],
            'page' => [
                ['title', 'content', 'excerpt', 'slug', 'status', 'parent_slug', 'template', 'menu_order', 'featured_image'],
                ['About', '<p>This is the About page content.</p>', 'Who we are.', 'about', 'publish', '', '', '1', ''],
                ['Team', '<p>Meet our team. Child of About.</p>', 'The people behind the work.', 'team', 'publish', 'about', '', '2', ''],
                ['Contact', '<p>Get in touch.</p>', '', 'contact', 'publish', '', 'page-templates/full-width.php', '3', ''],
                ['Privacy Policy', '<p>Your privacy policy text.</p>', '', 'privacy-policy', 'draft', '', '', '99', ''],
            ],
            'cpt' => [
                ['title', 'content', 'excerpt', 'slug', 'status', 'author', 'date', 'featured_image'],
                ['Example Item One', '<p>The main body content for this item.</p>', 'A short excerpt.', 'example-item-one', 'publish', 'admin', '2026-01-15', 'https://example.com/images/item1.jpg'],
                ['Example Item Two', '<p>Each row becomes one entry of your CPT.</p>', 'Another excerpt.', 'example-item-two', 'publish', 'admin', '2026-02-01', ''],
                ['Draft Item', 'Not yet published.', '', 'draft-item', 'draft', 'admin', '', ''],
            ],
            'media' => [
                ['url', 'title', 'alt_text', 'caption', 'description', 'parent_id'],
                ['https://example.com/images/photo1.jpg', 'Product photo 1', 'A red shirt on white background', 'Photographed in studio', 'Shot for spring 2026 collection', ''],
                ['https://example.com/images/photo2.jpg', 'Product photo 2', 'Blue jeans laid flat', '', '', ''],
                ['https://example.com/images/logo.png', 'Company logo', 'Our company logo', '', 'The brand logo in PNG format', ''],
            ],
        ];
    }

    /**
     * Human-readable label + description per content type.
     */
    private static function meta(): array
    {
        return [
            'product' => [
                'label' => 'Products',
                'description' => 'Simple WooCommerce products: SKU, name, price, stock, categories, images.',
                'xml_root' => 'products',
                'xml_item' => 'product',
                'content_type' => 'product',
            ],
            'post' => [
                'label' => 'Blog posts',
                'description' => 'WordPress posts: title, content, author, categories, featured image.',
                'xml_root' => 'posts',
                'xml_item' => 'post',
                'content_type' => 'post',
            ],
            'page' => [
                'label' => 'Pages',
                'description' => 'WordPress pages with parent-child hierarchy, templates, and menu order.',
                'xml_root' => 'pages',
                'xml_item' => 'page',
                'content_type' => 'page',
            ],
            'cpt' => [
                'label' => 'Custom post type',
                'description' => 'Generic CPT template - title, content, status, author, dates. Choose your CPT on upload.',
                'xml_root' => 'items',
                'xml_item' => 'item',
                'content_type' => 'cpt',
            ],
            'media' => [
                'label' => 'Media library',
                'description' => 'Bulk import images and files from URLs with titles, alt text, captions.',
                'xml_root' => 'media',
                'xml_item' => 'item',
                'content_type' => 'media',
            ],
        ];
    }

    /**
     * Build the metadata list shown in the Templates tab.
     */
    public static function listTemplates(): array
    {
        $out = [];
        $data = self::data();
        $meta = self::meta();
        $formats = ['csv', 'xlsx', 'json', 'xml'];

        foreach ($data as $dataKey => $_) {
            $m = $meta[$dataKey] ?? null;
            if (!$m) continue;
            foreach ($formats as $format) {
                $out[] = [
                    'key' => $dataKey . '-' . $format, // e.g. product-csv, product_variable-xlsx
                    'label' => $m['label'] . ' (' . strtoupper($format) . ')',
                    'format' => $format,
                    'content_type' => $m['content_type'] ?? $dataKey,
                    'sub_type' => $dataKey,
                    'description' => $m['description'],
                ];
            }
        }
        return $out;
    }

    /**
     * Return [content_bytes, mime_type, filename_extension] for a template key.
     * @return array{0:string,1:string,2:string}|null
     */
    public static function getTemplate(string $key): ?array
    {
        // Parse key: e.g. "product-csv" or "product_variable-xlsx"
        // Format suffix is the last hyphen-segment
        if (!preg_match('/^(.+)-(csv|xlsx|json|xml)$/', $key, $m)) {
            return null;
        }
        $dataKey = $m[1];
        $format = $m[2];

        // Backwards compat: old keys used plural ("products-csv")
        if (!isset(self::data()[$dataKey])) {
            $dataKey = self::pluralToSingular($dataKey);
        }

        $data = self::data();
        $meta = self::meta();
        if (!isset($data[$dataKey])) return null;

        $rows = $data[$dataKey];
        $typeMeta = $meta[$dataKey];

        switch ($format) {
            case 'csv':
                return [self::toCsv($rows), 'text/csv; charset=UTF-8', 'csv'];
            case 'xlsx':
                return [self::toXlsx($rows), 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'xlsx'];
            case 'json':
                return [self::toJson($rows), 'application/json', 'json'];
            case 'xml':
                return [self::toXml($rows, $typeMeta['xml_root'], $typeMeta['xml_item']), 'application/xml', 'xml'];
        }
        return null;
    }

    private static function pluralToSingular(string $plural): string
    {
        // Templates are listed as "products-*", "posts-*", "pages-*", "media-*"
        // Data is keyed by singular: product, post, page, media
        switch ($plural) {
            case 'products': return 'product';
            case 'posts':    return 'post';
            case 'pages':    return 'page';
            case 'media':    return 'media';
        }
        return $plural;
    }

    // ==================== Format generators ====================

    /**
     * @param array<int, array<int, string>> $rows
     */
    private static function toCsv(array $rows): string
    {
        $out = '';
        foreach ($rows as $row) {
            $cells = [];
            foreach ($row as $cell) {
                $needsQuote = (
                    strpos($cell, ',') !== false ||
                    strpos($cell, '"') !== false ||
                    strpos($cell, "\n") !== false ||
                    strpos($cell, "\r") !== false
                );
                if ($needsQuote) {
                    $cells[] = '"' . str_replace('"', '""', $cell) . '"';
                } else {
                    $cells[] = $cell;
                }
            }
            $out .= implode(',', $cells) . "\n";
        }
        return $out;
    }

    /**
     * @param array<int, array<int, string>> $rows
     */
    private static function toJson(array $rows): string
    {
        if (empty($rows)) return '[]';
        $headers = $rows[0];
        $data = [];
        for ($i = 1; $i < count($rows); $i++) {
            $obj = [];
            foreach ($headers as $idx => $h) {
                $value = isset($rows[$i][$idx]) ? $rows[$i][$idx] : '';
                $obj[$h] = self::jsonValue($value);
            }
            $data[] = $obj;
        }
        return (string) json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Coerce string values into sensible JSON types.
     * Pipe-separated tags become arrays; pure numbers become numbers; rest stay strings.
     * @return mixed
     */
    private static function jsonValue(string $value)
    {
        if ($value === '') return '';
        // Pipe-separated list - turn into an array
        if (strpos($value, '|') !== false) {
            return array_map('trim', explode('|', $value));
        }
        // Stock-quantity-like integers
        if (preg_match('/^\d+$/', $value)) {
            return (int) $value;
        }
        return $value;
    }

    /**
     * @param array<int, array<int, string>> $rows
     */
    private static function toXml(array $rows, string $rootEl, string $itemEl): string
    {
        if (empty($rows)) return '<?xml version="1.0" encoding="UTF-8"?>' . "\n<{$rootEl}></{$rootEl}>";
        $headers = $rows[0];

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n<{$rootEl}>\n";
        for ($i = 1; $i < count($rows); $i++) {
            $xml .= "  <{$itemEl}>\n";
            foreach ($headers as $idx => $h) {
                $value = isset($rows[$i][$idx]) ? $rows[$i][$idx] : '';
                $escaped = htmlspecialchars($value, ENT_XML1 | ENT_COMPAT, 'UTF-8');
                $tag = self::sanitizeXmlTag($h);
                if ($escaped === '') {
                    $xml .= "    <{$tag}/>\n";
                } else {
                    $xml .= "    <{$tag}>{$escaped}</{$tag}>\n";
                }
            }
            $xml .= "  </{$itemEl}>\n";
        }
        $xml .= "</{$rootEl}>";
        return $xml;
    }

    private static function sanitizeXmlTag(string $name): string
    {
        // XML element names can't start with digits or contain spaces/punctuation.
        // Replace anything weird with underscores, prepend underscore if starts with digit.
        $clean = preg_replace('/[^a-zA-Z0-9_\-.]/', '_', $name);
        if ($clean === '' || preg_match('/^[0-9]/', $clean)) {
            $clean = '_' . $clean;
        }
        return $clean;
    }

    // ==================== XLSX generator ====================

    /**
     * @param array<int, array<int, string>> $rows
     */
    private static function toXlsx(array $rows): string
    {
        if (!class_exists('ZipArchive')) return '';

        $sheetXml  = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $sheetXml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        $sheetXml .= '<sheetData>';
        foreach ($rows as $rowIndex => $row) {
            $r = $rowIndex + 1;
            $sheetXml .= '<row r="' . $r . '">';
            foreach ($row as $colIndex => $value) {
                $ref = self::colLetter($colIndex) . $r;
                $escaped = htmlspecialchars((string) $value, ENT_XML1 | ENT_COMPAT, 'UTF-8');
                $sheetXml .= '<c r="' . $ref . '" t="inlineStr"><is><t xml:space="preserve">' . $escaped . '</t></is></c>';
            }
            $sheetXml .= '</row>';
        }
        $sheetXml .= '</sheetData></worksheet>';

        $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Sheet1" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';

        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '</Relationships>';

        $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '</Types>';

        $tmpFile = tempnam(sys_get_temp_dir(), 'smackssi_xlsx_');
        $zip = new \ZipArchive();
        if ($zip->open($tmpFile, \ZipArchive::OVERWRITE) !== true) return '';
        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rootRels);
        $zip->addFromString('xl/workbook.xml', $workbookXml);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        $bytes = file_get_contents($tmpFile);
        wp_delete_file($tmpFile);
        return $bytes !== false ? $bytes : '';
    }

    private static function colLetter(int $col): string
    {
        $letter = '';
        $col++;
        while ($col > 0) {
            $r = ($col - 1) % 26;
            $letter = chr(65 + $r) . $letter;
            $col = (int) (($col - $r) / 26);
        }
        return $letter;
    }
}
