<?php
declare(strict_types=1);

namespace SmacksSI\Importer;

if (!defined('ABSPATH')) { exit; }


use SmacksSI\Model\Media as MediaModel;

/**
 * Writes a Media model to the WordPress Media Library as an attachment.
 * Sideloads from URL, sets metadata, optionally attaches to a parent post.
 */
final class MediaWriter
{
    public function write(MediaModel $media): int
    {
        if (!$media->isValid()) {
            throw new \InvalidArgumentException(
                esc_html('Invalid media: ' . implode(', ', $media->getValidationErrors()))
            );
        }

        if (!function_exists('media_sideload_image')) {
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';
        }

        // Idempotency - check if we already sideloaded this URL
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_smackssi_source_url' AND meta_value = %s LIMIT 1",
            $media->url
        ));
        if ($existing) {
            $att_id = (int) $existing;
            $this->updateAttachmentMetadata($att_id, $media);
            return $att_id;
        }

        $parent_id = $media->parent_id ?: 0;
        $att_id = media_sideload_image($media->url, $parent_id, null, 'id');

        if (is_wp_error($att_id)) {
            throw new \RuntimeException(esc_html('Sideload failed: ' . $att_id->get_error_message()));
        }
        $att_id = (int) $att_id;
        if ($att_id === 0) {
            throw new \RuntimeException('Sideload returned 0');
        }

        update_post_meta($att_id, '_smackssi_source_url', $media->url);
        $this->updateAttachmentMetadata($att_id, $media);

        return $att_id;
    }

    private function updateAttachmentMetadata(int $att_id, MediaModel $media): void
    {
        $update = ['ID' => $att_id];

        if ($media->title !== '') {
            $update['post_title'] = $media->title;
        }
        if ($media->caption !== '') {
            $update['post_excerpt'] = $media->caption;
        }
        if ($media->description !== '') {
            $update['post_content'] = $media->description;
        }
        if (count($update) > 1) {
            wp_update_post($update);
        }

        if ($media->alt_text !== '') {
            update_post_meta($att_id, '_wp_attachment_image_alt', $media->alt_text);
        }
    }
}
