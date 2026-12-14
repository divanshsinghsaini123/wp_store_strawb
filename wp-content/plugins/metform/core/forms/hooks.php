<?php

namespace MetForm\Core\Forms;

use MetForm\Core\FormBuilder\Document\Repository;
use MetForm\Core\FormBuilder\Editor\Controller as Editor_Controller;
use MetForm\Core\FormBuilder\Rendering\Frontend;

defined('ABSPATH') || exit;
class Hooks {

	use \MetForm\Traits\Singleton;

	public function Init() {
		add_filter('the_content', [$this, 'get_form_content_on_preview']);
		add_action('admin_init', [$this, 'add_author_support'], 10);
		add_filter('manage_metform-form_posts_columns', [$this, 'set_columns'], PHP_INT_MAX);
		add_action('manage_metform-form_posts_custom_column', [$this, 'render_column'], 10, 2);
		add_filter('wp_untrash_post_status', [$this, 'untrash_to_previous_status'], 10, 3);
	}

	/**
	 * Restore trashed forms to their pre-trash status instead of WP's default 'draft'
	 * (a draft form is hidden from the widget and rejects visitor submissions).
	 *
	 * @param string $new_status
	 * @param int    $post_id
	 * @param string $previous_status
	 * @return string
	 */
	public function untrash_to_previous_status($new_status, $post_id, $previous_status)
	{
		if (get_post_type($post_id) === 'metform-form' && ! empty($previous_status)) {
			return $previous_status;
		}
		return $new_status;
	}

	public function get_form_content_on_preview($content)
	{

		if (isset($GLOBALS['post']) && $GLOBALS['post']->post_type == 'metform-form') {
			$post_id = get_the_ID();

			// Standalone Form Builder rendering lives in Rendering\Frontend.
			$builder_content = Frontend::get_markup($post_id);
			if ($builder_content !== null) {
				return $builder_content;
			}

			// Elementor's editor needs its original editable widget wrappers.
			// This content is HTML, not a MetForm JavaScript template.
			if ( \Elementor\Plugin::instance()->editor->is_edit_mode() ) {
				return $content;
			}

			return \MetForm\Utils\Util::render_form_content($post_id, $post_id);
		}
		return $content;
	}

	public function add_author_support()
	{
		add_post_type_support('metform-form', 'author');
	}

	/**
	 * Keep MetForm's column order and native WordPress date column.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public function set_columns($columns) {
		if (!is_array($columns)) {
			return $columns;
		}
		return [
			'cb'               => $columns['cb'] ?? '<input type="checkbox" />',
			'title'            => $columns['title'] ?? esc_html__('Title', 'metform'),
			'shortcode'        => esc_html__('Shortcode', 'metform'),
			'count'            => esc_html__('Entries', 'metform'),
			'views_conversion' => esc_html__('Views/ Conversion', 'metform'),
			'date'             => $columns['date'] ?? esc_html__('Date', 'metform'),
			'mf_actions'       => esc_html__('Actions', 'metform'),
		];
	}


	/**
	 * Output the standalone "submission failure log" action icon for a form row.
	 *
	 * Dynamic attributes are escaped with esc_attr(); the SVG is static markup.
	 *
	 * @param int $post_id Form ID.
	 */
	private function render_error_log_icon($post_id)
	{
	?>
		<a data-metform-form-id="<?php echo esc_attr($post_id); ?>" class="mf-individual-error-log mf-view-details-btn" href="#" title="<?php echo esc_attr__('View submission failure log', 'metform'); ?>" data-mf-tooltip="<?php echo esc_attr__('Submission failure log', 'metform'); ?>">
			<svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
				<path d="M9.333 1.333H4A1.333 1.333 0 0 0 2.667 2.667v10.666A1.333 1.333 0 0 0 4 14.667h8a1.333 1.333 0 0 0 1.333-1.334V5.333L9.333 1.333Z" stroke="#D63638" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" />
				<path d="M9.333 1.333v4h4" stroke="#D63638" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" />
				<path d="M8 7.667V10" stroke="#D63638" stroke-width="1.2" stroke-linecap="round" />
				<path d="M8 11.833h.007" stroke="#D63638" stroke-width="1.4" stroke-linecap="round" />
			</svg>
		</a>
		<?php
	}

	public function render_column($column, $post_id)
	{
		switch ($column) {
			case 'shortcode':
				echo '<div class="wp-ui-text-highlight code mf-shortcode-wrap">[metform form_id="' . esc_html($post_id) . '"]</div>';
				break;
			case 'count':
				$count = \MetForm\Core\Entries\Action::instance()->get_entry_count($post_id);

				global $wp;
				$current_url = admin_url();
				$current_url .= "edit.php?post_type=metform-entry&mf_form_id=" . esc_attr($post_id);

				/**
				 * URL of the CSV export for this form. MetForm Pro provides it;
				 * without one, a "Pro" placeholder is shown instead.
				 *
				 * @param string $export_url
				 * @param int    $post_id
				 */
				$export_url = apply_filters('metform/forms/list/csv_export_url', '', $post_id);

			?>
				<a data-metform-form-id="<?php echo esc_attr($post_id); ?>" class='<?php echo $export_url ? esc_attr("") : esc_attr("mf-entry-count-btn"); ?>  attr-btn attr-btn-primary mf-entry-filter' href="<?php echo esc_url($current_url); ?>"><?php echo esc_html($count); ?></a>
				<?php if ($export_url) : ?>
					<a class='attr-btn attr-btn-primary mf-entry-export-csv' href="<?php echo esc_url($export_url); ?>"><svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
							<path d="M2.6665 8.66665V2.66811C2.6665 1.93115 3.26436 1.33396 4.00132 1.33478L8.6637 1.33997L13.3332 5.99998V8.66665M8.6665 1.66665V4.66665C8.6665 5.40303 9.26344 5.99998 9.99984 5.99998H12.9998" stroke="#585960" stroke-linecap="round" stroke-linejoin="round" />
							<path d="M8.6665 10.6667H7.33317C6.96497 10.6667 6.6665 10.9652 6.6665 11.3334V12C6.6665 12.3682 6.96497 12.6667 7.33317 12.6667H7.99984C8.36804 12.6667 8.6665 12.9652 8.6665 13.3334V14C8.6665 14.3682 8.36804 14.6667 7.99984 14.6667H6.6665M10.3332 10.6667L11.8332 14.6667L13.3332 10.6667M4.99984 14C4.99984 14.3682 4.70136 14.6667 4.33317 14.6667H3.33317C2.96498 14.6667 2.6665 14.3682 2.6665 14V11.3334C2.6665 10.9652 2.96498 10.6667 3.33317 10.6667H4.33317C4.70136 10.6667 4.99984 10.9652 4.99984 11.3334" stroke="#585960" stroke-linecap="round" stroke-linejoin="round" />
						</svg><?php echo esc_html__('CSV', 'metform'); ?></a>
				<?php else : ?>
					<div class="mf-pro-badge-wrapper mf-entry-pro mf-svg-container">
						<div class="mf-svg-inner mf-export-pdf-btn">
							<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 13 14" fill="none">
								<path d="M10.225 6.025h-8.4a1.2 1.2 0 0 0-1.2 1.2v4.2a1.2 1.2 0 0 0 1.2 1.2h8.4a1.2 1.2 0 0 0 1.2-1.2v-4.2a1.2 1.2 0 0 0-1.2-1.2m-7.2 0v-2.4a3 3 0 1 1 6 0v2.4" stroke="#2271B1" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round" />
							</svg>
							<div class="mf-svg-text"><?php echo esc_html__('CSV', 'metform'); ?></div>
						</div>
					</div>
				<?php endif;
				$settings =  get_option('metform_option__settings', []);
				$mf_pro_active = class_exists('\MetForm_Pro\Plugin') && (\MetForm\Utils\Util::is_mid_tier() || \MetForm\Utils\Util::is_top_tier());
				// On mid/top tier Pro, hide the analytics action entirely when the Pro analytics implementation (MetForm_Pro\Core\Analytics\Base) is missing.
				$mf_hide_analytics = $mf_pro_active && ! class_exists('\MetForm_Pro\Core\Analytics\Base');

				// Standalone submission failure log action, shown when the analytics popup is NOT
				// available (analytics disabled/hidden) but this form has failure logging enabled.
				$mf_error_log_available = $mf_pro_active && class_exists('\MetForm_Pro\Core\Submission_Log\Base');
				$mf_form_settings = $mf_error_log_available ? get_post_meta($post_id, 'metform_form__form_setting', true) : [];
				$mf_error_log_enabled = $mf_error_log_available && is_array($mf_form_settings) && !empty($mf_form_settings['mf_enable_submission_error_log']);

				if ($mf_hide_analytics) :
					// Pro analytics implementation missing — no analytics popup; show the log-only icon when enabled.
					if ($mf_error_log_enabled) : $this->render_error_log_icon($post_id);
					endif;
				elseif ($mf_pro_active && !empty($settings['mf_enable_form_analytics'])) : ?>
					<a data-metform-form-id="<?php echo esc_attr($post_id); ?>" class='mf-individual-analytics mf-view-details-btn' href="#" data-mf-tooltip="<?php echo esc_attr__('View Details', 'metform'); ?>"><svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
							<path d="M2 7.33333L5.33333 4L8.66667 7.33333L14 2" stroke="#049E61" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" />
							<path d="M2 10V14M6 8.66667V14M10 10.6667V14M14 6V14" stroke="#049E61" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" />
						</svg></a>
				<?php elseif (!$mf_pro_active) : ?>
					<div class="mf-pro-badge-wrapper mf-entry-pro mf-svg-container mf-tooltip-wrapper" data-tooltip="<?php echo esc_attr__('Upgrade for premium access.', 'metform'); ?>">
						<div class="mf-svg-inner mf-export-pdf-btn">
							<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 13 14" fill="none">
								<path d="M10.225 6.025h-8.4a1.2 1.2 0 0 0-1.2 1.2v4.2a1.2 1.2 0 0 0 1.2 1.2h8.4a1.2 1.2 0 0 0 1.2-1.2v-4.2a1.2 1.2 0 0 0-1.2-1.2m-7.2 0v-2.4a3 3 0 1 1 6 0v2.4" stroke="#2271B1" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round" />
							</svg>
							<svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path d="M2 7.33333L5.33333 4L8.66667 7.33333L14 2" stroke="#2271B1" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" />
								<path d="M2 10V14M6 8.66667V14M10 10.6667V14M14 6V14" stroke="#2271B1" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" />
							</svg>
						</div>
					</div>
				<?php else :
					// Pro active + mid/top tier but analytics disabled in settings — show the log-only icon when enabled.
					if ($mf_error_log_enabled) : $this->render_error_log_icon($post_id);
					endif;
				endif; ?>
				</div>
			<?php
				break;
			case 'views_conversion':
				$views = \MetForm\Core\Forms\Action::instance()->get_count_views($post_id);
				$views = (int)$views;

				$count = \MetForm\Core\Entries\Action::instance()->get_entry_count($post_id);
				$count = (int)$count;

				if ($views != 0) {
					$conversion = ($count * 100) / $views;
					$conversion = round($conversion, 2);
				} else {
					$conversion = 0;
				}
				echo esc_html($views . "/ " . $conversion . "%");
				break;

			case 'mf_actions':
				$is_builder_form  = Repository::is_builder_form($post_id);

				$edit_url    = admin_url('post.php?post=' . $post_id . '&action=elementor');
				$builder_url = Editor_Controller::get_builder_url($post_id);
				$view_url    = get_permalink($post_id);
				$trash_url   = get_delete_post_link($post_id);

				$view_icon      = '<svg width="20" height="20" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M14.3628 7.36325C14.5655 7.64745 14.6668 7.78959 14.6668 7.99992C14.6668 8.21025 14.5655 8.35239 14.3628 8.63659C13.4521 9.91365 11.1263 12.6666 8.00016 12.6666C4.87402 12.6666 2.54823 9.91365 1.63752 8.63659C1.43484 8.35239 1.3335 8.21025 1.3335 7.99992C1.3335 7.78959 1.43484 7.64745 1.63752 7.36325C2.54823 6.08621 4.87402 3.33325 8.00016 3.33325C11.1263 3.33325 13.4521 6.08621 14.3628 7.36325Z" stroke="#2D59F2" stroke-width="1.2"/><path d="M10 8C10 6.8954 9.1046 6 8 6C6.8954 6 6 6.8954 6 8C6 9.1046 6.8954 10 8 10C9.1046 10 10 9.1046 10 8Z" stroke="#2D59F2" stroke-width="1.2"/></svg>';
				$edit_icon      = '<svg width="22" height="22" viewBox="0 0 22 22" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M10.75 13.4773C12.2562 13.4773 13.4773 12.2562 13.4773 10.75C13.4773 9.24375 12.2562 8.02271 10.75 8.02271C9.24375 8.02271 8.02271 9.24375 8.02271 10.75C8.02271 12.2562 9.24375 13.4773 10.75 13.4773Z" stroke="#3970FF" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M17.4773 13.4773C17.3563 13.7515 17.3202 14.0556 17.3736 14.3505C17.4271 14.6454 17.5677 14.9176 17.7773 15.1318L17.8318 15.1864C18.0009 15.3552 18.135 15.5557 18.2265 15.7765C18.318 15.9972 18.3651 16.2338 18.3651 16.4727C18.3651 16.7117 18.318 16.9483 18.2265 17.169C18.135 17.3897 18.0009 17.5902 17.8318 17.7591C17.663 17.9281 17.4624 18.0622 17.2417 18.1537C17.021 18.2452 16.7844 18.2923 16.5455 18.2923C16.3065 18.2923 16.0699 18.2452 15.8492 18.1537C15.6285 18.0622 15.428 17.9281 15.2591 17.7591L15.2045 17.7045C14.9903 17.495 14.7182 17.3544 14.4233 17.3009C14.1284 17.2474 13.8242 17.2835 13.55 17.4045C13.2811 17.5198 13.0518 17.7111 12.8903 17.955C12.7288 18.1989 12.6421 18.4847 12.6409 18.7773V18.9318C12.6409 19.414 12.4494 19.8765 12.1084 20.2175C11.7674 20.5584 11.3049 20.75 10.8227 20.75C10.3405 20.75 9.87805 20.5584 9.53708 20.2175C9.1961 19.8765 9.00455 19.414 9.00455 18.9318V18.85C8.99751 18.5491 8.90011 18.2573 8.72501 18.0125C8.54991 17.7676 8.30521 17.5812 8.02273 17.4773C7.74853 17.3563 7.44437 17.3202 7.14947 17.3736C6.85456 17.4271 6.58244 17.5677 6.36818 17.7773L6.31364 17.8318C6.14478 18.0009 5.94425 18.135 5.72353 18.2265C5.5028 18.318 5.26621 18.3651 5.02727 18.3651C4.78834 18.3651 4.55174 18.318 4.33102 18.2265C4.11029 18.135 3.90977 18.0009 3.74091 17.8318C3.57186 17.663 3.43775 17.4624 3.34626 17.2417C3.25476 17.021 3.20766 16.7844 3.20766 16.5455C3.20766 16.3065 3.25476 16.0699 3.34626 15.8492C3.43775 15.6285 3.57186 15.428 3.74091 15.2591L3.79545 15.2045C4.00503 14.9903 4.14562 14.7182 4.1991 14.4233C4.25257 14.1284 4.21647 13.8242 4.09545 13.55C3.98022 13.2811 3.78887 13.0518 3.54497 12.8903C3.30107 12.7288 3.01526 12.6421 2.72273 12.6409H2.56818C2.08597 12.6409 1.62351 12.4494 1.28253 12.1084C0.941558 11.7674 0.75 11.3049 0.75 10.8227C0.75 10.3405 0.941558 9.87805 1.28253 9.53708C1.62351 9.1961 2.08597 9.00455 2.56818 9.00455H2.65C2.9509 8.99751 3.24273 8.90011 3.48754 8.72501C3.73236 8.54991 3.91883 8.30521 4.02273 8.02273C4.14374 7.74853 4.17984 7.44437 4.12637 7.14947C4.0729 6.85456 3.93231 6.58244 3.72273 6.36818L3.66818 6.31364C3.49913 6.14478 3.36503 5.94425 3.27353 5.72353C3.18203 5.5028 3.13493 5.26621 3.13493 5.02727C3.13493 4.78834 3.18203 4.55174 3.27353 4.33102C3.36503 4.11029 3.49913 3.90977 3.66818 3.74091C3.83704 3.57186 4.03757 3.43775 4.25829 3.34626C4.47901 3.25476 4.71561 3.20766 4.95455 3.20766C5.19348 3.20766 5.43008 3.25476 5.6508 3.34626C5.87152 3.43775 6.07205 3.57186 6.24091 3.74091L6.29545 3.79545C6.50971 4.00503 6.78183 4.14562 7.07674 4.1991C7.37164 4.25257 7.6758 4.21647 7.95 4.09545H8.02273C8.29161 3.98022 8.52092 3.78887 8.68245 3.54497C8.84397 3.30107 8.93065 3.01526 8.93182 2.72273V2.56818C8.93182 2.08597 9.12338 1.62351 9.46435 1.28253C9.80533 0.941558 10.2678 0.75 10.75 0.75C11.2322 0.75 11.6947 0.941558 12.0356 1.28253C12.3766 1.62351 12.5682 2.08597 12.5682 2.56818V2.65C12.5693 2.94253 12.656 3.22834 12.8176 3.47224C12.9791 3.71614 13.2084 3.90749 13.4773 4.02273C13.7515 4.14374 14.0556 4.17984 14.3505 4.12637C14.6454 4.0729 14.9176 3.93231 15.1318 3.72273L15.1864 3.66818C15.3552 3.49913 15.5557 3.36503 15.7765 3.27353C15.9972 3.18203 16.2338 3.13493 16.4727 3.13493C16.7117 3.13493 16.9483 3.18203 17.169 3.27353C17.3897 3.36503 17.5902 3.49913 17.7591 3.66818C17.9281 3.83704 18.0622 4.03757 18.1537 4.25829C18.2452 4.47901 18.2923 4.71561 18.2923 4.95455C18.2923 5.19348 18.2452 5.43008 18.1537 5.6508C18.0622 5.87152 17.9281 6.07205 17.7591 6.24091L17.7045 6.29545C17.495 6.50971 17.3544 6.78183 17.3009 7.07674C17.2474 7.37164 17.2835 7.6758 17.4045 7.95V8.02273C17.5198 8.29161 17.7111 8.52092 17.955 8.68245C18.1989 8.84397 18.4847 8.93065 18.7773 8.93182H18.9318C19.414 8.93182 19.8765 9.12338 20.2175 9.46435C20.5584 9.80533 20.75 10.2678 20.75 10.75C20.75 11.2322 20.5584 11.6947 20.2175 12.0356C19.8765 12.3766 19.414 12.5682 18.9318 12.5682H18.85C18.5575 12.5693 18.2717 12.656 18.0278 12.8176C17.7839 12.9791 17.5925 13.2084 17.4773 13.4773Z" stroke="#585960" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
				$elementor_icon = '<svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M10 2.40039C14.1974 2.40039 17.5996 5.80263 17.5996 10C17.5996 14.1974 14.1974 17.5996 10 17.5996C5.80263 17.5996 2.40039 14.1974 2.40039 10C2.40039 5.80263 5.80263 2.40039 10 2.40039ZM9.90039 12.9004H12.9004V12.7002H9.90039V12.9004ZM7.09961 12.9004H7.2998V7.09961H7.09961V12.9004ZM9.90039 10.0996H12.9004V9.89941H9.90039V10.0996ZM9.90039 7.2998H12.9004V7.09961H9.90039V7.2998Z" stroke="#585960" stroke-width="1.2"/></svg>';
				$builder_icon   = '<svg width="19" height="17" viewBox="0 0 19 17" fill="none" xmlns="http://www.w3.org/2000/svg">
<path d="M17.9343 6.39641L14.3008 6.68327V2.15737C14.3008 1.23307 13.5677 0.5 12.6434 0.5H2.1255C1.23307 0.5 0.5 1.23307 0.5 2.15737V9.67928L5.18526 12.5478L17.9343 6.39641Z" stroke-linejoin="round" stroke="#585960"/>
<path d="M5.21713 15.7032L0.5 9.64738V14.8426C0.5 15.7669 1.23307 16.5 2.15737 16.5H12.6753C13.5996 16.5 14.3327 15.7669 14.3327 14.8426V10.7948L17.9661 6.42825L5.21713 15.7032Z" stroke-miterlimit="7.57594" stroke-linejoin="round" stroke="#585960"/>
<path d="M5.91406 3.60345H10.4141" stroke-linecap="round" stroke="#585960"/>
<path d="M5.91406 5.75864H10.4141" stroke-linecap="round" stroke="#585960"/>
<path d="M5.91406 7.86209H8.41406" stroke-linecap="round" stroke="#585960"/>
<path d="M3.8622 3.60345H3.81048M3.91393 3.60345C3.91393 3.66058 3.86761 3.7069 3.81048 3.7069C3.75335 3.7069 3.70703 3.66058 3.70703 3.60345C3.70703 3.54632 3.75335 3.5 3.81048 3.5C3.86761 3.5 3.91393 3.54632 3.91393 3.60345Z" stroke-linecap="round" stroke-linejoin="round" stroke="#585960"/>
<path d="M3.8622 5.75863H3.81048M3.91393 5.75863C3.91393 5.81577 3.86761 5.86208 3.81048 5.86208C3.75335 5.86208 3.70703 5.81577 3.70703 5.75863C3.70703 5.70149 3.75335 5.65518 3.81048 5.65518C3.86761 5.65518 3.91393 5.70149 3.91393 5.75863Z" stroke-linecap="round" stroke-linejoin="round" stroke="#585960"/>
<path d="M3.8622 7.86208H3.81048M3.91393 7.86208C3.91393 7.91923 3.86761 7.96553 3.81048 7.96553C3.75335 7.96553 3.70703 7.91923 3.70703 7.86208C3.70703 7.80494 3.75335 7.75864 3.81048 7.75864C3.86761 7.75864 3.91393 7.80494 3.91393 7.86208Z" stroke-linecap="round" stroke-linejoin="round" stroke="#585960"/>
</svg>

';
				$trash_icon     = '<svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M15 5.66675L14.4093 15.4141C14.3666 16.1178 13.7834 16.6667 13.0783 16.6667H6.92164C6.21659 16.6667 5.6334 16.1178 5.59075 15.4141L5 5.66675" stroke="#A32D2D" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/><path d="M4 5.66659H7.33333M7.33333 5.66659L8.16017 3.73731C8.26522 3.49219 8.50625 3.33325 8.77293 3.33325H11.2271C11.4937 3.33325 11.7348 3.49219 11.8398 3.73731L12.6667 5.66659M7.33333 5.66659H12.6667M16 5.66659H12.6667" stroke="#A32D2D" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/><path d="M8.3335 13V9" stroke="#A32D2D" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/><path d="M11.6665 13V9" stroke="#A32D2D" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
				$convert_icon   = '<svg width="17" height="17" viewBox="0 0 17 17" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12.2473 14.35C14.2682 13.0063 15.6001 10.7088 15.6001 8.10001C15.6001 3.95787 12.2423 0.600006 8.1001 0.600006C7.52726 0.600006 6.96943 0.664223 6.43343 0.785856M15.1834 14.35H12.2473V11.4333M3.93343 1.86296C1.92346 3.2084 0.600098 5.49966 0.600098 8.10001C0.600098 12.2422 3.95796 15.6 8.1001 15.6C8.67293 15.6 9.23076 15.5358 9.76676 15.4142M1.01676 1.86296H3.93343V4.76667" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" stroke="#585960"/></svg>';
				$duplicate_icon = '<svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="6.5" y="6.5" width="10" height="10" rx="1.5" stroke="#585960" stroke-width="1.2" stroke-linejoin="round"/><path d="M13.5 6.5V4.5C13.5 3.94772 13.0523 3.5 12.5 3.5H4.5C3.94772 3.5 3.5 3.94772 3.5 4.5V12.5C3.5 13.0523 3.94772 13.5 4.5 13.5H6.5" stroke="#585960" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';

				// Trashed forms can't be viewed, edited or re-trashed; offer Restore / Delete Permanently instead.
				if (get_post_status($post_id) === 'trash') {
					$restore_url  = wp_nonce_url(admin_url('post.php?post=' . $post_id . '&action=untrash'), 'untrash-post_' . $post_id);
					$delete_url   = get_delete_post_link($post_id, '', true);
					$restore_icon = '<svg width="20" height="20" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M2 8a6 6 0 1 0 1.76-4.24L2 5.5" stroke="#585960" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/><path d="M2 2v3.5h3.5" stroke="#585960" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';

					$output  = '<div class="mf-entry-actions">';
					$output .= '<a href="' . esc_url($restore_url) . '" class="mf-entry-action-btn mf-entry-action-restore" data-mf-tooltip="' . esc_attr__('Restore', 'metform') . '">' . $restore_icon . '</a>';
					if ($delete_url) {
						$output .= '<a href="' . esc_url($delete_url) . '" class="mf-entry-action-btn mf-entry-action-trash" data-mf-tooltip="' . esc_attr__('Delete Permanently', 'metform') . '" onclick="return confirm(\'' . esc_js(__('Delete this form permanently? This cannot be undone.', 'metform')) . '\')">' . $trash_icon . '</a>';
					}
					$output .= '</div>';
					\MetForm\Utils\Util::metform_content_renderer($output);
					break;
				}

				$output  = '<div class="mf-entry-actions">';
				$output .= '<a href="' . esc_url($view_url) . '" target="_blank" class="mf-entry-action-btn mf-entry-action-view" data-mf-tooltip="' . esc_attr__('View', 'metform') . '">' . $view_icon . '</a>';
				$output .= '<a href="#" class="mf-entry-action-btn metform-form-edit-btn" data-metform-form-id="' . esc_attr($post_id) . '" data-is-builder="' . ( $is_builder_form ? '1' : '0' ) . '" data-editor-url="' . esc_url(Editor_Controller::get_editor_url($post_id)) . '" data-mf-tooltip="' . esc_attr__('Settings', 'metform') . '">' . $edit_icon . '</a>';
				if ($is_builder_form) {
					$output .= '<a href="' . esc_url($builder_url) . '" class="mf-entry-action-btn mf-form-action-builder" data-mf-tooltip="' . esc_attr__('Edit with Metform Builder', 'metform') . '">' . $builder_icon . '</a>';
				} else {
					$output .= '<a href="' . esc_url($edit_url) . '" class="mf-entry-action-btn mf-form-action-elementor" data-mf-tooltip="' . esc_attr__('Edit with Elementor', 'metform') . '">' . $elementor_icon . '</a>';
					$output .= '<a href="#" class="mf-entry-action-btn mf-form-action-convert" data-metform-form-id="' . esc_attr($post_id) . '" data-metform-form-title="' . esc_attr(get_the_title($post_id)) . '" data-mf-tooltip="' . esc_attr__('Convert to Form Builder', 'metform') . '">' . $convert_icon . '</a>';
				}
				if (Builder::can_create_forms()) {
					$output .= '<a href="' . esc_url(Duplicator::get_duplicate_url($post_id)) . '" class="mf-entry-action-btn mf-form-action-duplicate" data-mf-tooltip="' . esc_attr__('Duplicate', 'metform') . '">' . $duplicate_icon . '</a>';
				}
				if ($trash_url) {
					$output .= '<a href="' . esc_url($trash_url) . '" class="mf-entry-action-btn mf-entry-action-trash" data-mf-tooltip="' . esc_attr__('Move to Trash', 'metform') . '" onclick="return confirm(\'' . esc_js(__('Move this form to trash?', 'metform')) . '\')">' . $trash_icon . '</a>';
				}
				$output .= '</div>';
				\MetForm\Utils\Util::metform_content_renderer($output);
				break;
		}
	}
}
