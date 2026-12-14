<?php
declare(strict_types=1);

namespace SmacksSI\Adapters;

if (!defined('ABSPATH')) { exit; }


/**
 * Picks the right adapter based on file extension.
 * Supports CSV, XLSX, XML, and JSON sources.
 */
final class AdapterFactory
{
    public const SUPPORTED_EXTENSIONS = ['csv', 'xlsx', 'xml', 'json'];

    public static function fromFile(string $path): SourceAdapterInterface
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        switch ($ext) {
            case 'csv':
                return new CsvAdapter($path);
            case 'xlsx':
                return new XlsxAdapter($path);
            case 'xml':
                return new XmlAdapter($path);
            case 'json':
                return new JsonAdapter($path);
            default:
                throw new SourceException(esc_html("Unsupported file type: .{$ext}"));
        }
    }

    public static function sourceTypeFromExtension(string $path): string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        return in_array($ext, self::SUPPORTED_EXTENSIONS, true) ? $ext : 'csv';
    }
}
