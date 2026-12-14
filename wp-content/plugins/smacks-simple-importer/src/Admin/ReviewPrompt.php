<?php
declare(strict_types=1);
namespace SmacksSI\Admin;
if (!defined('ABSPATH')) { exit; }

/**
 * Asks for a wordpress.org review at the one moment the user has felt the
 * plugin's value: after they have completed a few imports. Deliberately
 * low-key and never naggy:
 *   - Only appears once the user has finished at least THRESHOLD imports.
 *   - Only on this plugin's own admin screens, never across all of wp-admin.
 *   - "Maybe later" snoozes it; "I already did" and "Don't ask again" stop it.
 *   - Once reviewed or dismissed, it never shows again.
 *
 * The completed-import count is read straight from the imports table, so no
 * extra tracking or hooks into the queue are needed.
 */
final class ReviewPrompt
{
    private const OPTION       = 'smackssi_review_prompt';
    private const COUNT_CACHE  = 'smackssi_completed_count';
    private const THRESHOLD    = 2;
    private const SNOOZE_DAYS  = 14;
    private const REVIEW_URL   = 'https://wordpress.org/support/plugin/smacks-simple-importer/reviews/#new-post';

    public function register(): void
    {
        add_action('admin_notices', [$this, 'maybeRender']);
        add_action('admin_post_smackssi_review_action', [$this, 'handleAction']);
    }

    private function capability(): string
    {
        return class_exists('WooCommerce') ? 'manage_woocommerce' : 'manage_options';
    }

    private function state(): array
    {
        $s = get_option(self::OPTION, []);
        return is_array($s) ? $s : [];
    }

    /**
     * Count of imports that have finished successfully. Cached in a transient
     * so this is not a database hit on every admin page load.
     */
    public function completedImports(): int
    {
        $cached = get_transient(self::COUNT_CACHE);
        if ($cached !== false) {
            return (int) $cached;
        }
        global $wpdb;
        $table = $wpdb->prefix . 'smackssi_imports';
        $prev  = $wpdb->suppress_errors(true);
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE status = 'completed'");
        $wpdb->suppress_errors($prev);
        set_transient(self::COUNT_CACHE, $count, HOUR_IN_SECONDS);
        return $count;
    }

    private function onPluginScreen(): bool
    {
        if (!function_exists('get_current_screen')) {
            return false;
        }
        $screen = get_current_screen();
        return $screen && strpos((string) $screen->id, 'smackssi') !== false;
    }

    public function maybeRender(): void
    {
        if (!current_user_can($this->capability())) {
            return;
        }
        if (!$this->onPluginScreen()) {
            return;
        }
        $state = $this->state();
        if (!empty($state['reviewed']) || !empty($state['dismissed'])) {
            return;
        }
        if (!empty($state['snooze_until']) && time() < (int) $state['snooze_until']) {
            return;
        }
        if ($this->completedImports() < self::THRESHOLD) {
            return;
        }

        $base = admin_url('admin-post.php');
        $link = function ($do) use ($base) {
            return wp_nonce_url(
                add_query_arg(['action' => 'smackssi_review_action', 'do' => $do], $base),
                'smackssi_review'
            );
        };

        echo '<div class="notice notice-info">';
        echo '<p>' . esc_html__(
            "Nice work, you've run a few imports with Smacks! Simple Importer. If it has saved you time, a quick review would genuinely help a small, independent plugin reach more people.",
            'smacks-simple-importer'
        ) . '</p>';
        echo '<p>';
        echo '<a href="' . esc_url($link('review')) . '" class="button button-primary">'
            . esc_html__('Leave a review', 'smacks-simple-importer') . '</a> ';
        echo '<a href="' . esc_url($link('reviewed')) . '" class="button">'
            . esc_html__('I already did', 'smacks-simple-importer') . '</a> ';
        echo '<a href="' . esc_url($link('snooze')) . '" class="button">'
            . esc_html__('Maybe later', 'smacks-simple-importer') . '</a> ';
        echo '<a href="' . esc_url($link('dismiss')) . '" class="button-link" style="margin-left:6px;">'
            . esc_html__("Don't ask again", 'smacks-simple-importer') . '</a>';
        echo '</p></div>';
    }

    public function handleAction(): void
    {
        if (!current_user_can($this->capability())) {
            wp_die(esc_html__('You do not have permission to do that.', 'smacks-simple-importer'));
        }
        check_admin_referer('smackssi_review');

        $do    = isset($_GET['do']) ? sanitize_key(wp_unslash($_GET['do'])) : '';
        $state = $this->state();

        switch ($do) {
            case 'review':
                // Mark as reviewed (optimistically) and send them to the
                // review page. Either way we stop asking after this.
                $state['reviewed'] = time();
                update_option(self::OPTION, $state, false);
                // External, hard-coded URL: wp_safe_redirect blocks offsite
                // hosts, so wp_redirect is used here intentionally.
                wp_redirect(esc_url_raw(self::REVIEW_URL));
                exit;

            case 'reviewed':
                $state['reviewed'] = time();
                update_option(self::OPTION, $state, false);
                break;

            case 'snooze':
                $state['snooze_until'] = time() + (self::SNOOZE_DAYS * DAY_IN_SECONDS);
                update_option(self::OPTION, $state, false);
                break;

            case 'dismiss':
                $state['dismissed'] = time();
                update_option(self::OPTION, $state, false);
                break;
        }

        $back = wp_get_referer();
        wp_safe_redirect($back ? $back : admin_url('admin.php?page=smackssi'));
        exit;
    }
}
