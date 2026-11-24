<?php
/**
 * "Enable All" switch, right side of the Widgets / Modules toolbar.
 * The switch has no name: it only flips the cards, which are what gets saved.
 *
 * @var string $ekit_all_id Unique id for the switch input.
 */
defined( 'ABSPATH' ) || exit;
?>
<div class="ekit-panel-all">
	<label class="ekit-panel-all__label" for="<?php echo esc_attr( $ekit_all_id ); ?>"><?php esc_html_e( 'Enable All', 'elementskit-lite' ); ?></label>
	<span class="ekit-switch">
		<input type="checkbox" class="ekit-switch__input" id="<?php echo esc_attr( $ekit_all_id ); ?>" data-ekit-panel-all>
		<span class="ekit-switch__ui" aria-hidden="true"></span>
	</span>
</div>
