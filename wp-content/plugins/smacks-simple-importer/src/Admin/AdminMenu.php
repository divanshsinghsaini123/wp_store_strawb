<?php
declare(strict_types=1);
namespace SmacksSI\Admin;
if (!defined('ABSPATH')) { exit; }
/**
 * Registers the admin menu and enqueues the no-build-step admin app.
 * Also exposes a "Debug Log" submenu page so you can view the plugin's
 * self-contained log without ssh-ing into the server.
 */
final class AdminMenu
{
    public function register(): void
    {
        add_action('admin_menu', [$this, 'registerMenu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueAssets']);
        add_filter(
            'plugin_action_links_' . plugin_basename(SMACKSSI_FILE),
            [$this, 'addActionLinks']
        );
    }

    /**
     * Add a single, modest "Go Pro" link on the Plugins screen row. This is
     * outside the plugin's own pages, so it stays to one link rather than a
     * banner, in line with the directory's upsell guidance.
     *
     * @param array $links Existing action links.
     * @return array
     */
    public function addActionLinks($links): array
    {
        $pro = sprintf(
            '<a href="%s" target="_blank" rel="noopener noreferrer" style="color:#d05945;font-weight:600;">%s</a>',
            esc_url(SMACKSSI_PRO_URL),
            esc_html__('Go Pro', 'smacks-simple-importer')
        );
        array_unshift($links, $pro);
        return $links;
    }
    public function registerMenu(): void
    {
        // Use manage_woocommerce if WC is active (so WC store managers can use
        // the importer for products), otherwise manage_options for site admins.
        $capability = class_exists('WooCommerce') ? 'manage_woocommerce' : 'manage_options';
        add_menu_page(
            __('Smacks! Simple Importer', 'smacks-simple-importer'),
            __('Smacks! Importer', 'smacks-simple-importer'),
            $capability,
            'smackssi',
            [$this, 'renderPage'],
            '',
            58
        );
        add_submenu_page(
            'smackssi',
            __('Import', 'smacks-simple-importer'),
            __('Import', 'smacks-simple-importer'),
            $capability,
            'smackssi',
            [$this, 'renderPage']
        );
        add_submenu_page(
            'smackssi',
            __('Debug Log', 'smacks-simple-importer'),
            __('Debug Log', 'smacks-simple-importer'),
            $capability,
            'smackssi-debug',
            [$this, 'renderDebugPage']
        );
        add_submenu_page(
            'smackssi',
            __('Go Pro', 'smacks-simple-importer'),
            __('Go Pro', 'smacks-simple-importer'),
            $capability,
            'smackssi-pro',
            [$this, 'renderProPage']
        );
    }
    public function renderPage(): void
    {
        echo '<div class="wrap"><div id="smackssi-root"></div></div>';
    }
    public function renderDebugPage(): void
    {
        // Handle clear-log action
        if (isset($_GET['clear']) && check_admin_referer('smackssi_clear_log')) {
            if (defined('SMACKSSI_LOG_FILE') && file_exists(SMACKSSI_LOG_FILE)) {
                @file_put_contents(SMACKSSI_LOG_FILE, '');
            }
            wp_safe_redirect(admin_url('admin.php?page=smackssi-debug'));
            exit;
        }
        $log_file = defined('SMACKSSI_LOG_FILE') ? SMACKSSI_LOG_FILE : '';
        $log_content = '';
        $log_size = 0;
        if ($log_file && file_exists($log_file)) {
            $log_size = filesize($log_file);
            // Read the last ~200KB of the log to avoid loading huge files
            $max = 200 * 1024;
            $log_content = file_get_contents($log_file, false, null, max(0, $log_size - $max));
            if ($log_size > $max) {
                $log_content = "... (truncated - showing last 200KB) ...\n\n" . $log_content;
            }
        }
        $clear_url = wp_nonce_url(
            admin_url('admin.php?page=smackssi-debug&clear=1'),
            'smackssi_clear_log'
        );
        echo '<div class="wrap">';
        echo '<h1>Smacks! Simple Importer Debug Log</h1>';
        echo '<p>This log captures plugin errors, warnings, and API calls. Use it to diagnose 500 errors and other issues.</p>';
        echo '<p>';
        echo '<strong>Log file:</strong> <code>' . esc_html($log_file) . '</code><br>';
        echo '<strong>Size:</strong> ' . esc_html(size_format($log_size)) . '<br>';
        echo '<a href="' . esc_url($clear_url) . '" class="button">Clear Log</a> ';
        echo '<a href="' . esc_url(admin_url('admin.php?page=smackssi-debug')) . '" class="button">Refresh</a>';
        echo '</p>';
        if ($log_content === '') {
            echo '<p><em>Log is empty. Errors, warnings, and API calls will appear here once the plugin runs.</em></p>';
        } else {
            echo '<textarea readonly style="width:100%;height:500px;font-family:Menlo,Consolas,monospace;font-size:12px;white-space:pre;overflow:auto;" wrap="off">';
            echo esc_textarea($log_content);
            echo '</textarea>';
        }
        echo '</div>';
    }
    /**
     * The "Go Pro" page. Lives on the plugin's own admin screen, where the
     * directory gives the most latitude to describe the paid version. Pricing
     * and checkout live on the marketing site, so the call to action routes
     * there as the single source of truth.
     */
    public function renderProPage(): void
    {
        $url = defined('SMACKSSI_PRO_URL') ? SMACKSSI_PRO_URL : 'https://simpleimporter.com';

        // Edit these bullets freely; they describe what Pro adds over free.
        $features = [
            [
                'title' => __('Advanced file handling', 'smacks-simple-importer'),
                'body'  => __('Extra character-encoding and delimiter detection for international and exported spreadsheets that trip up basic importers.', 'smacks-simple-importer'),
            ],
            [
                'title' => __('Priority support', 'smacks-simple-importer'),
                'body'  => __('Direct help from the person who builds the plugin, ahead of the free queue.', 'smacks-simple-importer'),
            ],
            [
                'title' => __('Use it everywhere', 'smacks-simple-importer'),
                'body'  => __('Run Pro across your own and client sites, with updates included.', 'smacks-simple-importer'),
            ],
        ];

        echo '<div class="wrap">';
        echo '<div style="max-width:760px;margin:24px 0;background:#f7efe2;border:1px solid #e7dcc9;border-radius:14px;overflow:hidden;">';

        // Header band
        echo '<div style="background:#d05945;color:#fff;padding:28px 32px;">';
        echo '<div style="font:600 13px/1.2 ui-monospace,Menlo,Consolas,monospace;letter-spacing:.12em;text-transform:uppercase;opacity:.85;">' . esc_html__('Simple Importer Pro', 'smacks-simple-importer') . '</div>';
        echo '<h1 style="margin:8px 0 0;color:#fff;font-size:26px;line-height:1.25;">' . esc_html__('Do more with every import.', 'smacks-simple-importer') . '</h1>';
        echo '</div>';

        // Body
        echo '<div style="padding:24px 32px 8px;">';
        echo '<p style="font-size:15px;color:#5a4a3c;margin:0 0 18px;">' . esc_html__('You are running the free version. Pro adds the heavier lifting for large catalogs and awkward source files, plus priority support.', 'smacks-simple-importer') . '</p>';

        foreach ($features as $f) {
            echo '<div style="display:flex;gap:12px;padding:12px 0;border-top:1px solid #ece1cf;">';
            echo '<div style="flex:0 0 auto;width:22px;height:22px;border-radius:6px;background:#d05945;color:#fff;text-align:center;font-weight:700;line-height:22px;">&#10003;</div>';
            echo '<div><div style="font-weight:700;color:#33271f;font-size:15px;">' . esc_html($f['title']) . '</div>';
            echo '<div style="color:#6b5a4a;font-size:14px;margin-top:2px;">' . esc_html($f['body']) . '</div></div>';
            echo '</div>';
        }
        echo '</div>';

        // CTA
        echo '<div style="padding:8px 32px 28px;">';
        echo '<a href="' . esc_url($url) . '" target="_blank" rel="noopener noreferrer" style="display:inline-block;background:#d05945;color:#fff;font-weight:600;font-size:15px;text-decoration:none;padding:12px 22px;border-radius:9px;">' . esc_html__('See Pro features and pricing', 'smacks-simple-importer') . ' &rarr;</a>';
        echo '<p style="color:#8a7a68;font-size:13px;margin:12px 0 0;">' . esc_html__('Opens simpleimporter.com in a new tab.', 'smacks-simple-importer') . '</p>';
        echo '</div>';

        echo '</div></div>';
    }

    /**
     * Enqueue the no-build-step admin app (CSS + JS) and hand the front end
     * the data it needs via window.SmacksSIData. Only loads on this plugin's
     * own admin screens so we don't pollute the rest of wp-admin.
     *
     * @param string $hook_suffix The current admin page hook, passed by WP.
     */
    public function enqueueAssets($hook_suffix): void
    {
        // Top-level page hook is "toplevel_page_smackssi"; submenu hooks look
        // like "smackssi-importer_page_smackssi-debug". Both contain "smackssi".
        if (strpos((string) $hook_suffix, 'smackssi') === false) {
            return;
        }
        // The Go Pro page is self-contained static HTML; it does not need the
        // importer app or media frames.
        if (strpos((string) $hook_suffix, 'smackssi-pro') !== false) {
            return;
        }
        $ver = defined('SMACKSSI_VERSION') ? SMACKSSI_VERSION : '0.1.0';
        wp_enqueue_style(
            'smackssi-admin',
            SMACKSSI_URL . 'assets/css/smackssi.css',
            [],
            $ver
        );
        // The app is plain JS using WordPress' bundled React (wp.element),
        // wp.components, and wp.apiFetch globals, so declare those as deps.
        wp_enqueue_script(
            'smackssi-admin',
            SMACKSSI_URL . 'assets/js/smackssi.js',
            ['wp-element', 'wp-components', 'wp-api-fetch'],
            $ver,
            true
        );
        // Media frames for any attachment/image picking in the importer UI.
        if (function_exists('wp_enqueue_media')) {
            wp_enqueue_media();
        }
        wp_localize_script('smackssi-admin', 'SmacksSIData', [
            'restUrl'   => rtrim(rest_url(\SmacksSI\Api\RestController::NAMESPACE), '/'),
            'nonce'     => wp_create_nonce('wp_rest'),
            'brandName' => 'Smacks! Simple Importer',
            'logoUrl'   => SMACKSSI_URL . 'assets/img/logo.png',
        ]);
    }
}
