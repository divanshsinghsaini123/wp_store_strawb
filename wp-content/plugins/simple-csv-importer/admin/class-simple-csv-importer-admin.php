<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * @link       https://profiles.wordpress.org/apsaraaruna/
 * @since      1.0.0
 *
 * @package    Simple_Csv_Importer
 * @subpackage Simple_Csv_Importer/admin
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    Simple_Csv_Importer
 * @subpackage Simple_Csv_Importer/admin
 * @author     Apsara Aruna <apsara@gmail.com>
 */
class Simple_Csv_Importer_Admin {

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string    $plugin_name       The name of this plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version = $version;

	}

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * Only loaded on the CSV import screen (Tools > Import > CSV), since
	 * that is the only admin screen this plugin adds anything to.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_styles() {

		if ( ! $this->is_import_screen() ) {
			return;
		}

		wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/simple-csv-importer-admin.css', array(), $this->version, 'all' );

	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * Only loaded on the CSV import screen (Tools > Import > CSV), since
	 * that is the only admin screen this plugin adds anything to.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_scripts() {

		if ( ! $this->is_import_screen() ) {
			return;
		}

		wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/simple-csv-importer-admin.js', array( 'jquery' ), $this->version, false );

	}

	/**
	 * Determine whether the current admin request is the "CSV" importer
	 * screen registered by this plugin (wp-admin/admin.php?import=csv).
	 *
	 * @since    1.0.2
	 * @access   private
	 * @return   bool
	 */
	private function is_import_screen() {

		return isset( $_GET['import'] ) && 'csv' === $_GET['import'];

	}

}
