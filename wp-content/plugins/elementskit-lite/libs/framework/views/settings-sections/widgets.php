<?php
$widgets_all         = \ElementsKit_Lite\Config\Widget_List::instance()->get_list();
$widgets_active      = \ElementsKit_Lite\Config\Widget_List::instance()->get_list( 'active' );
$widgets_categorized = array();
foreach ( $widgets_all as $key => $row ) {
	$widgets_categorized[ ( $row['widget-category'] ?? 'general' ) ][ $key ] = $row;
}

// Reorder categories start
$widget_order = [
	'general',
	'advanced',
	'creative',
	'special-features',
	'woocommerce',
	'header-footer',
	'marketing',
	'post',
	'form',
	'social-media-feeds',
	'review-testimonials',
	'meeting',
];

$reordered_widgets = [];

// Step 1: Reorder according to $widget_order
foreach ($widget_order as $category_key) {
	if (isset($widgets_categorized[$category_key])) {
		$reordered_widgets[$category_key] = $widgets_categorized[$category_key];
	}
}

$remaining = array_diff_key($widgets_categorized, $reordered_widgets);
$widgets_categorized = $reordered_widgets + $remaining;
// Reorder categories end

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checking current page type. The page only can access admin. So nonce verification is not required.
$onboard_step     = isset( $_GET['ekit-onboard-steps'] ) ? sanitize_key( wp_unslash( $_GET['ekit-onboard-steps'] ) ) : '';
$widget_css_class = 'loaded' === $onboard_step ? 'ekit-admin-widgets-container' : 'ekit-admin-widget-list';
$is_dashboard     = 'ekit-admin-widget-list' === $widget_css_class;

/**
 * Pro widgets without Pro can't be switched, so they don't count as "on" or "off".
 */
$ekit_widget_counts = function ( $widgets ) use ( $widgets_active ) {
	$counts = array(
		'on'    => 0,
		'total' => 0,
	);
	foreach ( $widgets as $key => $row ) {
		if ( 'pro-disabled' === $row['package'] ) {
			continue;
		}
		++$counts['total'];
		if ( isset( $widgets_active[ $key ] ) ) {
			++$counts['on'];
		}
	}
	return $counts;
};

/**
 * Card links and labels (dashboard only).
 */
$ekit_widget_demo_url = function ( $widget ) {
	// Same rule as the old card's "Live Demo" hint: these have no demo page.
	$no_demo = array( 'nav-menu', 'header-info', 'back-to-top', 'image-swap', 'zoom' );
	return in_array( $widget, $no_demo, true ) ? '' : 'https://wpmet.com/plugin/elementskit/' . $widget . '/';
};

$ekit_widget_label_text = array(
	'update'   => __( 'Update', 'elementskit-lite' ),
	'new'      => __( 'New', 'elementskit-lite' ),
	'popular'  => __( 'Popular', 'elementskit-lite' ),
	'freemium' => __( 'Freemium', 'elementskit-lite' ),
	'pro'      => __( 'Pro', 'elementskit-lite' ),
);
?>
<?php if ( $is_dashboard ) : ?>
	<?php $all_counts = $ekit_widget_counts( $widgets_all ); ?>
	<div class="ekit-admin-section-header ekit-widgets-header">
		<div class="ekit-widgets-header__text">
			<h2 class="ekit-admin-section-heaer-title ekit-widgets-header__title"><?php esc_html_e( 'Widgets', 'elementskit-lite' ); ?></h2>
			<p class="ekit-widgets-header__desc"><?php esc_html_e( 'Turn off the widgets you don’t use. Their scripts and styles stop loading, so your pages get faster.', 'elementskit-lite' ); ?></p>
		</div>
		<div class="ekit-widgets-header__side">
			<span class="ekit-widgets-active" data-ekit-widgets-active>
				<span class="ekit-widgets-active__dot" aria-hidden="true"></span>
				<span class="ekit-widgets-active__text">
					<?php
					/* translators: 1: number of widgets turned on, 2: number of widgets that can be turned on */
					echo esc_html( sprintf( __( '%1$s / %2$s Active', 'elementskit-lite' ), $all_counts['on'], $all_counts['total'] ) );
					?>
				</span>
			</span>
			<?php // No Save button: switches save themselves (dashboard-panels.js). ?>
		</div>
	</div>
<?php endif; ?>
<!-- this blank input is for empty form submission -->
<input checked="checked" type="checkbox" value="_null" style="display:none" name="widget_list[]" >

<div class="ekit-admin-fields-container <?php echo esc_attr( $widget_css_class ) ?>">
	<?php if ( ! $is_dashboard ) : ?>
	<span class="ekit-admin-fields-container-description"><?php esc_html_e( 'You can disable the elements you are not using on your site. That will disable all associated assets of those widgets to improve your site loading speed.', 'elementskit-lite' ); ?></span>
	<?php endif; ?>

	<?php if ( $is_dashboard ) : ?>
	<div class="ekit-widget-usage" id="ekit-widget-usage">
		<div class="ekit-widget-usage__top">
			<div class="ekit-widget-usage__intro">
				<span class="ekit-widget-usage__icon" aria-hidden="true">
					<svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="2.75" y="2.75" width="5.5" height="5.5" rx="1.25" stroke="currentColor" stroke-width="1.5"/><rect x="11.75" y="2.75" width="5.5" height="5.5" rx="2.75" stroke="currentColor" stroke-width="1.5"/><rect x="2.75" y="11.75" width="5.5" height="5.5" rx="1.25" stroke="currentColor" stroke-width="1.5"/><rect x="11.75" y="11.75" width="5.5" height="5.5" rx="1.25" stroke="currentColor" stroke-width="1.5"/></svg>
				</span>
				<div class="ekit-widget-usage__text" aria-live="polite">
					<p class="ekit-widget-usage__summary"><?php esc_html_e( 'Scan your site to see which widgets are in use.', 'elementskit-lite' ); ?></p>
					<p class="ekit-widget-usage__docs" hidden></p>
				</div>
			</div>
			<div class="ekit-widget-usage__actions">
				<button type="button" class="ekit-widget-usage__btn" data-ekit-usage-scan
					data-label-scan="<?php esc_attr_e( 'Scan usage', 'elementskit-lite' ); ?>"
					data-label-rescan="<?php esc_attr_e( 'Scan again', 'elementskit-lite' ); ?>"
					data-label-scanning="<?php esc_attr_e( 'Scanning…', 'elementskit-lite' ); ?>"
				>
					<svg class="ekit-widget-usage__btn-icon" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"><path d="M13.25 8A5.25 5.25 0 1 1 11.7 4.28" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M12.25 1.75v2.9h-2.9" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
					<span data-ekit-usage-scan-label><?php esc_html_e( 'Scan usage', 'elementskit-lite' ); ?></span>
				</button>
				<button type="button" class="ekit-widget-usage__btn ekit-widget-usage__btn--primary" data-ekit-usage-off-unused data-label-none="<?php esc_attr_e( 'Turn off unused', 'elementskit-lite' ); ?>" disabled><?php esc_html_e( 'Turn off unused', 'elementskit-lite' ); ?></button>
			</div>
		</div>
		<div class="ekit-panel-toolbar">
			<div class="ekit-widget-usage__filters ekit-segmented" role="group" aria-label="<?php esc_attr_e( 'Show widgets', 'elementskit-lite' ); ?>">
			<button type="button" aria-pressed="true" data-ekit-usage-filter="all"><?php esc_html_e( 'All', 'elementskit-lite' ); ?><span></span></button>
			<button type="button" aria-pressed="false" data-ekit-usage-filter="used" disabled><?php esc_html_e( 'In use', 'elementskit-lite' ); ?><span></span></button>
			<button type="button" aria-pressed="false" data-ekit-usage-filter="unused" disabled><?php esc_html_e( 'Unused', 'elementskit-lite' ); ?><span></span></button>
			<button type="button" aria-pressed="false" data-ekit-usage-filter="off"><?php esc_html_e( 'Turned off', 'elementskit-lite' ); ?><span></span></button>
			</div>
			<?php
			$ekit_all_id = 'ekit-panel-all-widgets';
			require __DIR__ . '/partials/panel-all-switch.php';
			?>
		</div>
		<div class="ekit-widget-usage__notice" role="status" hidden></div>
		<p class="ekit-widget-usage__sync">
			<svg class="ekit-widget-usage__sync-icon" width="14" height="14" viewBox="0 0 14 14" fill="none" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"><path d="M1.75 5.25h9.5M8.75 2.75l2.5 2.5-2.5 2.5M12.25 8.75h-9.5M5.25 6.25l-2.5 2.5 2.5 2.5" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
			<span>
			<?php
			printf(
				/* translators: %s: link to Elementor's Element Manager screen */
				esc_html__( 'Synced with %s. A widget you turn off here is turned off there too, and the other way round.', 'elementskit-lite' ),
				'<a href="' . esc_url( admin_url( 'admin.php?page=elementor-element-manager' ) ) . '">' . esc_html__( 'Elementor Element Manager', 'elementskit-lite' ) . '</a>'
			);
			?>
			</span>
		</p>
	</div>

	<div class="ekit-panel-card ekit-widgets-list">
	<div class="ekit-widget-search-row">
		<div class="ekit-widget-search">
			<svg class="ekit-widget-search__icon" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"><circle cx="7.25" cy="7.25" r="5" stroke="currentColor" stroke-width="1.5"/><path d="M11 11l3 3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
			<label class="screen-reader-text" for="ekit-widget-search-input"><?php esc_html_e( 'Search widgets', 'elementskit-lite' ); ?></label>
			<input type="search" id="ekit-widget-search-input" class="ekit-widget-search__input" placeholder="<?php esc_attr_e( 'Search widgets...', 'elementskit-lite' ); ?>" autocomplete="off" data-ekit-widget-search>
		</div>
		<button type="button" class="ekit-panel-btn" data-ekit-turn-all-on hidden><?php esc_html_e( 'Turn all on', 'elementskit-lite' ); ?></button>
	</div>
	<?php endif; ?>

	<div class="ekit-admin-fields-container-fieldset">
		<?php foreach ( $widgets_categorized as $widget_category => $widgets ) : ?>
			<h2 class="ekit-widget-group-title">
				<span class="ekit-widget-group-title__name">
				<?php
				if($widget_category === 'social-media-feeds') {
					echo esc_html__('Social Media Feeds', 'elementskit-lite');
				} else {
					$widgets_category= str_replace( '-', ' & ', $widget_category );
					echo sprintf(
						esc_html__('%1$s', 'elementskit-lite'),
						ucwords($widgets_category)
					);
				}
				?>
				</span>
				<?php
				$group_counts = $ekit_widget_counts( $widgets );
				if ( $is_dashboard && $group_counts['total'] ) :
					?>
					<span class="ekit-widget-group-title__count" data-ekit-group-count>
						<?php
						/* translators: 1: widgets turned on in this group, 2: widgets in this group */
						echo esc_html( sprintf( __( '%1$s of %2$s on', 'elementskit-lite' ), $group_counts['on'], $group_counts['total'] ) );
						?>
					</span>
				<?php endif; ?>
			</h2>
			<?php if ( $is_dashboard ) : ?>
			<div class="ekit-wcard-grid">
				<?php
				foreach ( $widgets as $widget => $widget_config ) :
					$package  = $widget_config['package'];
					$locked   = 'pro-disabled' === $package;
					$input_id = 'ekit-admin-switch__' . \ElementsKit_Lite\Libs\Framework\Classes\Utils::strify( 'widget_list[]' ) . $widget;
					$demo     = $ekit_widget_demo_url( $widget );
					// Docs are https://wpmet.com/doc/<slug>/; a widget's `doc` (config/widget-list.php) overrides the slug, '' = no link.
					$doc      = $widget_config['doc'] ?? $widget;
					$labels   = array_values( array_intersect( array( 'update', 'new', 'popular', 'freemium' ), (array) ( $widget_config['attributes'] ?? array() ) ) );
					if ( in_array( $package, array( 'pro', 'pro-disabled' ), true ) ) {
						$labels[] = 'pro';
					}
					?>
					<div class="ekit-wcard<?php echo $locked ? ' is-locked' : ''; ?>" data-ekit-widget="<?php echo esc_attr( $widget ); ?>" data-ekit-package="<?php echo esc_attr( $package ); ?>" <?php echo $locked ? 'data-attr-toggle="modal" data-target="#elementskit_go_pro_modal"' : ''; ?>>
						<div class="ekit-wcard__main">
							<label class="ekit-wcard__name" for="<?php echo esc_attr( $input_id ); ?>"><?php echo esc_html( $widget_config['title'] ); ?></label>
							<?php if ( $demo || $doc ) : ?>
								<div class="ekit-wcard__links">
									<?php if ( $demo ) : ?>
										<a href="<?php echo esc_url( $demo ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Live Demo', 'elementskit-lite' ); ?></a>
									<?php endif; ?>
									<?php if ( $demo && $doc ) : ?>
										<span class="ekit-wcard__dot" aria-hidden="true"></span>
									<?php endif; ?>
									<?php if ( $doc ) : ?>
										<a href="<?php echo esc_url( 0 === strpos( $doc, 'http' ) ? $doc : 'https://wpmet.com/doc/' . $doc . '/' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Documentation', 'elementskit-lite' ); ?></a>
									<?php endif; ?>
								</div>
							<?php endif; ?>
						</div>
						<div class="ekit-wcard__side">
							<div class="ekit-card-tags">
								<?php foreach ( $labels as $label ) : ?>
									<span class="ekit-wtag ekit-wtag--<?php echo esc_attr( $label ); ?>"><?php echo esc_html( $ekit_widget_label_text[ $label ] ); ?></span>
								<?php endforeach; ?>
							</div>
							<span class="ekit-switch">
								<input
									type="checkbox"
									class="ekit-admin-control-input ekit-switch__input"
									name="widget_list[]"
									value="<?php echo esc_attr( $widget ); ?>"
									id="<?php echo esc_attr( $input_id ); ?>"
									<?php checked( ! $locked && isset( $widgets_active[ $widget ] ) ); ?>
									<?php disabled( $locked ); ?>
								>
								<label class="ekit-switch__ui" for="<?php echo esc_attr( $input_id ); ?>"><span class="screen-reader-text"><?php echo esc_html( $widget_config['title'] ); ?></span></label>
							</span>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
			<?php else : ?>
			<div class="attr-row">
				<?php foreach ( $widgets as $widget => $widget_config ) : ?>
				<div class="attr-col-md-6 attr-col-lg-3" data-ekit-widget="<?php echo esc_attr( $widget ); ?>" data-ekit-package="<?php echo esc_attr( $widget_config['package'] ); ?>" <?php echo ( $widget_config['package'] != 'pro-disabled' ? '' : 'data-attr-toggle="modal" data-target="#elementskit_go_pro_modal"' ); ?>>
					<?php
						$this->utils->input(
							array(
								'type'    => 'switch',
								'name'    => 'widget_list[]',
								'label'   => esc_html( $widget_config['title'] ),
								'value'   => $widget,
								'attr'    => ( $widget_config['package'] != 'pro-disabled' ? array() : array( 'disabled' => 'disabled' ) ),
								'class'   => 'ekit-content-type-' . esc_attr( $widget_config['package'] ),
								'options' => array(
									'checked' => ( isset( $widgets_active[ $widget ] ) ? true : false ),
								),
							)
						);
					?>
				</div>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
		<?php endforeach; ?>
		<?php if ( $is_dashboard ) : ?>
		<div class="ekit-empty-state" data-ekit-widget-empty role="status" hidden>
			<p class="ekit-empty-state__title" data-ekit-empty-title
				data-title-search="<?php esc_attr_e( 'No widgets match your search', 'elementskit-lite' ); ?>"
				data-title-all="<?php esc_attr_e( 'No widgets to show', 'elementskit-lite' ); ?>"
				data-title-used="<?php esc_attr_e( 'No widgets are in use', 'elementskit-lite' ); ?>"
				data-title-unused="<?php esc_attr_e( 'Every widget is in use', 'elementskit-lite' ); ?>"
				data-title-off="<?php esc_attr_e( 'No widgets are turned off', 'elementskit-lite' ); ?>"
			></p>
			<p class="ekit-empty-state__text"><?php esc_html_e( 'Try another search or filter.', 'elementskit-lite' ); ?></p>
			<button type="button" class="ekit-empty-state__btn" data-ekit-show-all><?php esc_html_e( 'Show all widgets', 'elementskit-lite' ); ?></button>
		</div>
		<?php endif; ?>
	</div>
	<?php if ( $is_dashboard ) : ?>
	</div><!-- .ekit-widgets-list -->
	<?php endif; ?>
</div>

