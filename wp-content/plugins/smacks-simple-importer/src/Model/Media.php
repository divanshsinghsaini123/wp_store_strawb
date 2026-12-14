<?php
declare(strict_types=1);

namespace SmacksSI\Model;

if (!defined('ABSPATH')) { exit; }


/**
 * Canonical model for standalone media imports.
 * Media gets sideloaded into the Media Library as attachments.
 * Without a parent_id, they sit "unattached" (visible in Media but not on any post).
 */
final class Media
{
    public string $url = '';            // Source URL (required)
    public string $title = '';          // Defaults to filename if not set
    public string $alt_text = '';
    public string $caption = '';
    public string $description = '';
    public ?int $parent_id = null;      // Optional: attach to a specific post

    public function getSourceIdentifier(): string
    {
        return 'media:' . md5($this->url);
    }

    public function isValid(): bool
    {
        return $this->url !== '' && filter_var($this->url, FILTER_VALIDATE_URL) !== false;
    }

    public function getValidationErrors(): array
    {
        $errors = [];
        if ($this->url === '') {
            $errors[] = 'URL is required';
        } elseif (filter_var($this->url, FILTER_VALIDATE_URL) === false) {
            $errors[] = 'URL is not a valid HTTP(S) URL';
        }
        return $errors;
    }
}
