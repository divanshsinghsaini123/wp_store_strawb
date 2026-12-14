<?php
namespace ElementsKit_Lite\Compatibility\Wpml\Modules;

defined( 'ABSPATH' ) || exit;

/**
 * WPML translation of the Image Accordion items.
 *
 * Each item has three URL controls (wrap link, button and project link), and all of them
 * keep their link in a sub-key named "url". Registered in wpml-config.xml, the three fields
 * share that name and override each other, so the translated button URL was never applied.
 * Here every URL is a nested field of its own control, which keeps them apart.
 *
 * @see https://wpml.org/documentation/plugins-compatibility/elementor/how-to-add-wpml-support-to-custom-elementor-widgets/
 */
class Image_Accordion extends \WPML_Elementor_Module_With_Items {

	/**
	 * @return string
	 */
	public function get_items_field() {
		return 'ekit_img_accordion_items';
	}

	/**
	 * @return array
	 */
	public function get_fields() {
		return [
			'ekit_img_accordion_title',
			'ekit_img_accordion_button_label',
			'ekit_img_accordion_wrap_link_url' => [ 'url' ],
			'ekit_img_accordion_button_url'    => [ 'url' ],
			'ekit_img_accordion_project_link'  => [ 'url' ],
		];
	}

	/**
	 * @param string $field
	 * @return string
	 */
	protected function get_title( $field ) {
		switch ( $field ) {
			case 'ekit_img_accordion_title':
				return esc_html__( 'Image Accordion: Title', 'elementskit-lite' );
			case 'ekit_img_accordion_button_label':
				return esc_html__( 'Image Accordion: Button Label', 'elementskit-lite' );
			case 'url':
				return esc_html__( 'Image Accordion: Link URL', 'elementskit-lite' );
			default:
				return '';
		}
	}

	/**
	 * @param string $field
	 * @return string
	 */
	protected function get_editor_type( $field ) {
		return 'url' === $field ? 'LINK' : 'LINE';
	}
}
