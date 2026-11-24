<?php
$modules_all    = \ElementsKit_Lite\Config\Module_List::instance()->get_list( 'optional' );
$modules_active = \ElementsKit_Lite\Config\Module_List::instance()->get_list( 'active' );

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checking current page type. The page only can access admin. So nonce verification is not required.
$onboard_step = isset( $_GET['ekit-onboard-steps'] ) ? sanitize_key( wp_unslash( $_GET['ekit-onboard-steps'] ) ) : '';
$is_dashboard = 'loaded' !== $onboard_step;

// Upcoming modules are not listed anywhere.
$modules_all = array_filter(
	$modules_all,
	function ( $module_config ) {
		return ! in_array( 'upcoming', isset( $module_config['attributes'] ) ? (array) $module_config['attributes'] : array(), true );
	}
);
?>
<?php if ( $is_dashboard ) : ?>
	<?php
	$modules_on = 0;
	foreach ( $modules_all as $module => $module_config ) {
		if ( 'pro-disabled' !== ( $module_config['package'] ?? '' ) && isset( $modules_active[ $module ] ) ) {
			++$modules_on;
		}
	}
	?>
	<div class="ekit-admin-section-header ekit-widgets-header ekit-modules-header">
		<div class="ekit-widgets-header__text">
			<h2 class="ekit-admin-section-heaer-title ekit-widgets-header__title"><?php esc_html_e( 'Modules', 'elementskit-lite' ); ?></h2>
			<p class="ekit-widgets-header__desc"><?php esc_html_e( 'Site-wide features like the header & footer builder, sticky sections and effects. Turn on only what you use.', 'elementskit-lite' ); ?></p>
		</div>
		<div class="ekit-widgets-header__side">
			<span class="ekit-widgets-active" data-ekit-modules-on>
				<span class="ekit-widgets-active__dot" aria-hidden="true"></span>
				<span class="ekit-widgets-active__text">
					<?php
					/* translators: 1: modules turned on, 2: all modules */
					echo esc_html( sprintf( __( '%1$s / %2$s On', 'elementskit-lite' ), $modules_on, count( $modules_all ) ) );
					?>
				</span>
			</span>
			<?php // No Save button: switches save themselves (dashboard-panels.js). ?>
		</div>
	</div>
<?php endif; ?>
<!-- this blank input is for empty form submission -->
<input checked="checked" type="checkbox" value="_null" style="display:none" name="module_list[]" >

<?php if ( $is_dashboard ) : ?>
<div class="ekit-admin-fields-container ekit-modules-panel">
	<div class="ekit-admin-fields-container-fieldset">
		<div class="attr-hidden" id="elementskit-template-admin-menu">
			<li><a href="edit.php?post_type=elementskit_template"><?php esc_html_e( 'Header Footer', 'elementskit-lite' ); ?></a></li>
		</div>
		<div class="attr-hidden" id="elementskit-template-widget-menu">
			<li><a href="edit.php?post_type=elementskit_widget"><?php esc_html_e( 'Widget Builder', 'elementskit-lite' ); ?></a></li>
		</div>

		<div class="ekit-panel-card ekit-modules-card">
			<div class="ekit-panel-toolbar">
				<div class="ekit-segmented" role="group" aria-label="<?php esc_attr_e( 'Show modules', 'elementskit-lite' ); ?>">
					<button type="button" aria-pressed="true" data-ekit-module-filter="all"><?php esc_html_e( 'All', 'elementskit-lite' ); ?><span></span></button>
					<button type="button" aria-pressed="false" data-ekit-module-filter="on"><?php esc_html_e( 'On', 'elementskit-lite' ); ?><span></span></button>
					<button type="button" aria-pressed="false" data-ekit-module-filter="off"><?php esc_html_e( 'Off', 'elementskit-lite' ); ?><span></span></button>
				</div>
				<?php
				$ekit_all_id = 'ekit-panel-all-modules';
				require __DIR__ . '/partials/panel-all-switch.php';
				?>
			</div>

			<div class="ekit-module-grid">
				<?php
				foreach ( $modules_all as $module => $module_config ) :
					$package  = $module_config['package'] ?? ''; // A module added by a theme may have none.
					$locked   = 'pro-disabled' === $package;
					$input_id = 'ekit-admin-switch__' . \ElementsKit_Lite\Libs\Framework\Classes\Utils::strify( 'module_list[]' ) . $module;
					$desc     = $module_config['description'] ?? ''; // config/module-list.php (filter: elementskit/modules/list).
					// Same links as the widget cards. `doc` is a wpmet.com/doc/<slug>/ slug, `demo` a wpmet.com/plugin/elementskit/<slug>/ slug; either may be a full URL, '' = no link.
					$doc      = $module_config['doc'] ?? '';
					$demo     = $module_config['demo'] ?? '';
					$doc_url  = $doc && 0 !== strpos( $doc, 'http' ) ? 'https://wpmet.com/doc/' . $doc . '/' : $doc;
					$demo_url = $demo && 0 !== strpos( $demo, 'http' ) ? 'https://wpmet.com/plugin/elementskit/' . $demo . '/' : $demo;
					?>
					<div class="ekit-module-card<?php echo $locked ? ' is-locked' : ''; ?>" data-ekit-module="<?php echo esc_attr( $module ); ?>" data-ekit-package="<?php echo esc_attr( $package ); ?>" <?php echo $locked ? 'data-attr-toggle="modal" data-target="#elementskit_go_pro_modal"' : ''; ?>>
						<div class="ekit-module-card__head">
							<label class="ekit-module-card__title" for="<?php echo esc_attr( $input_id ); ?>"><?php echo esc_html( $module_config['title'] ?? $module ); ?></label>
							<?php // Same tag row as the widget cards: UNSAVED is added by dashboard-panels.js. ?>
							<div class="ekit-card-tags">
								<?php if ( $locked ) : ?>
									<span class="ekit-wtag ekit-wtag--pro"><?php esc_html_e( 'Pro', 'elementskit-lite' ); ?></span>
								<?php endif; ?>
							</div>
							<span class="ekit-switch">
								<input
									type="checkbox"
									class="ekit-admin-control-input ekit-switch__input"
									name="module_list[]"
									value="<?php echo esc_attr( $module ); ?>"
									id="<?php echo esc_attr( $input_id ); ?>"
									<?php checked( ! $locked && isset( $modules_active[ $module ] ) ); ?>
									<?php disabled( $locked ); ?>
								>
								<label class="ekit-switch__ui" for="<?php echo esc_attr( $input_id ); ?>"><span class="screen-reader-text"><?php echo esc_html( $module_config['title'] ?? $module ); ?></span></label>
							</span>
						</div>
						<?php if ( $desc ) : ?>
							<p class="ekit-module-card__desc"><?php echo esc_html( $desc ); ?></p>
						<?php endif; ?>
						<?php if ( $demo_url || $doc_url ) : ?>
							<div class="ekit-wcard__links ekit-module-card__links">
								<?php if ( $demo_url ) : ?>
									<a href="<?php echo esc_url( $demo_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Live Demo', 'elementskit-lite' ); ?></a>
								<?php endif; ?>
								<?php if ( $demo_url && $doc_url ) : ?>
									<span class="ekit-wcard__dot" aria-hidden="true"></span>
								<?php endif; ?>
								<?php if ( $doc_url ) : ?>
									<a href="<?php echo esc_url( $doc_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Documentation', 'elementskit-lite' ); ?></a>
								<?php endif; ?>
							</div>
						<?php endif; ?>
						<?php if ( $locked ) : ?>
							<a class="ekit-module-card__unlock" href="https://wpmet.com/elementskit-pricing" target="_blank" rel="noopener"><?php esc_html_e( 'Unlock with Pro →', 'elementskit-lite' ); ?></a>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
			<div class="ekit-empty-state" data-ekit-module-empty role="status" hidden>
				<p class="ekit-empty-state__title" data-ekit-empty-title
					data-title-on="<?php esc_attr_e( 'No modules are on', 'elementskit-lite' ); ?>"
					data-title-off="<?php esc_attr_e( 'No modules are turned off', 'elementskit-lite' ); ?>"
				></p>
				<p class="ekit-empty-state__text"><?php esc_html_e( 'Try another filter.', 'elementskit-lite' ); ?></p>
				<button type="button" class="ekit-empty-state__btn" data-ekit-show-all><?php esc_html_e( 'Show all modules', 'elementskit-lite' ); ?></button>
			</div>
		</div>
	</div>
</div>
<?php else : ?>
<div class="ekit-admin-fields-container">
	<span class="ekit-admin-fields-container-description"><?php esc_html_e( 'You can disable the modules you are not using on your site. That will disable all associated assets of those modules to improve your site loading speed.', 'elementskit-lite' ); ?></span>

	<div class="ekit-admin-fields-container-fieldset">
		<div class="attr-hidden" id="elementskit-template-admin-menu">
			<li><a href="edit.php?post_type=elementskit_template"><?php esc_html_e( 'Header Footer', 'elementskit-lite' ); ?></a></li>
		</div>
		<div class="attr-hidden" id="elementskit-template-widget-menu">
			<li><a href="edit.php?post_type=elementskit_widget"><?php esc_html_e( 'Widget Builder', 'elementskit-lite' ); ?></a></li>
		</div>
		<div class="attr-row">
			<?php
			foreach ( $modules_all as $module => $module_config ) :
				if ( ! isset( $module_config['package'] ) ) {
					$module_config['package'] = ''; // for avoiding error when add module from theme
				}

				$data_attr = ( $module_config['package'] != 'pro-disabled' ? '' : 'data-attr-toggle="modal" data-target="#elementskit_go_pro_modal"' );
				?>
				<div class="attr-col-md-6 attr-col-lg-4" <?php echo $data_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static attribute string. ?>>
					<?php
					$this->utils->input(
						array(
							'type'    => 'switch',
							'name'    => 'module_list[]',
							'value'   => $module,
							'class'   => 'ekit-content-type-' . $module_config['package'],
							'attr'    => ( $module_config['package'] != 'pro-disabled' ? array() : array( 'disabled' => 'disabled' ) ),
							'label'   => $module_config['title'],
							'options' => array(
								'checked' => ( isset( $modules_active[ $module ] ) ? true : false ),
							),
						)
					);
					?>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</div>
<?php endif; ?>
