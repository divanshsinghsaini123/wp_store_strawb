<?php
$ekit_color_id  = 'ekit-admin-option-text' . self::strify( $name );
$ekit_color_hex = preg_match( '/^#[0-9a-f]{6}$/i', (string) $value ) ? strtoupper( $value ) : '';
?>
<div class="form-group ekit-admin-input-text ekit-admin-input-color ekit-admin-input-text-<?php echo esc_attr( self::strify( $name ) ); ?>">
	<label for="<?php echo esc_attr( $ekit_color_id ); ?>"><?php echo esc_html( $label ); ?></label>
	<?php // Swatch + hex code; only the swatch has a name, the hex box is synced by dashboard-panels.js. ?>
	<div class="ekit-color-field">
		<input
			type="color"
			class="ekit-color-field__swatch"
			id="<?php echo esc_attr( $ekit_color_id ); ?>"
			aria-describedby="ekit-admin-option-text-help<?php echo esc_attr( self::strify( $name ) ); ?>"
			name="<?php echo esc_attr( $name ); ?>"
			value="<?php echo esc_attr( $value ); ?>"
			<?php echo esc_attr( $disabled ); ?>
		>
		<input
			type="text"
			class="ekit-color-field__hex"
			value="<?php echo esc_attr( $ekit_color_hex ); ?>"
			placeholder="<?php echo esc_attr( strtoupper( (string) ( $placeholder ?? '' ) ) ); ?>"
			maxlength="7"
			spellcheck="false"
			autocomplete="off"
			aria-label="<?php echo esc_attr( sprintf( /* translators: %s: color field label */ __( '%s hex code', 'elementskit-lite' ), $label ) ); ?>"
			<?php echo esc_attr( $disabled ); ?>
		>
	</div>
	<small id="ekit-admin-option-text-help<?php echo esc_attr( self::strify( $name ) ); ?>" class="form-text text-muted"><?php echo esc_html( $info ); ?></small>
</div>
