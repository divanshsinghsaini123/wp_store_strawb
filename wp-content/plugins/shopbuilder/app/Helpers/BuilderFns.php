<?php
/**
 * BuilderFns class
 *
 * The  builder.
 *
 * @package  RadiusTheme\SB
 * @since    1.0.0
 */

namespace RadiusTheme\SB\Helpers;

// Do not allow directly accessing this file.
use RadiusTheme\SB\Models\TemplateSettings;

if ( ! defined( 'ABSPATH' ) ) {
	exit( 'This script cannot be accessed directly.' );
}

/**
 * BuilderFns class
 */
class BuilderFns {
	/**
	 * Local Cache.
	 *
	 * @var array
	 */
	private static $cache = [];

	/**
	 * Template builder post type
	 *
	 * @var string
	 */
	public static $post_type_tb = 'rtsb_builder';
	/**
	 * Template builder
	 *
	 * @var string
	 */
	public static $template_meta = 'rtsb_tb_template';
	/**
	 * Template builder
	 *
	 * @var string
	 */
	public static $product_template_meta = 'rtsb_selected_product_template';
	/**
	 * Template builder
	 *
	 * @var string
	 */
	public static $view_template_for_products_meta = 'rtsb_template_for_selected_products';
	/**
	 * Template builder
	 *
	 * @var string
	 */
	public static $view_template_for_archive_meta = 'rtsb_template_for_selected_category';

	/**
	 * Template builder
	 *
	 * @var string
	 */
	public static $categories_product_page_template = 'rtsb_categories_product_page_template';
	/**
	 * Template builder
	 *
	 * @var string
	 */
	public static $tags_product_page_template = 'rtsb_tags_product_page_template';
	/**
	 * Term-meta key used on `product_brand` terms to point at the
	 * Product-Page template that targets that brand. Mirrors
	 * $categories_product_page_template / $tags_product_page_template.
	 *
	 * @var string
	 */
	public static $brands_product_page_template = 'rtsb_brands_product_page_template';
	/**
	 * Get template ID based on page type.
	 *
	 * @param string $type Page type (product, archive, etc.).
	 * @return int Template ID or 0.
	 */
	public static function builder_page_id_by_type( $type ) { // phpcs:ignore Generic.Metrics.CyclomaticComplexity
		global $post;

		if ( ! array_key_exists( $type, self::builder_page_types() ) ) {
			return 0;
		}
		// Wpml Supported.
		$post_id = self::type_default_template_id( $type );
		if ( empty( $post ) ) {
			return 0;
		}

		$cache_key = 'rtsb_builder_page_id_by_type_' . $type;
		if ( isset( self::$cache[ $cache_key ] ) ) {
			return self::$cache[ $cache_key ];
		}

		switch ( $type ) {
			case 'product':
				if ( ! $post instanceof \WP_Post || 'product' !== $post->post_type ) {
					break;
				}
				$cache_key_product = 'template_for_product_page_' . get_the_ID();
				$template          = get_transient( $cache_key_product );
				// A cached id is only honoured while the template is still active for
				// this request: the transient outlives a deactivation by up to 12 hours
				// and a purge cannot reach it when transients live in a persistent
				// object cache.
				if ( $template && self::is_template_active( $template, 'product' ) ) {
					$post_id = $template;
					break;
				}
				$builder_id = get_post_meta( get_the_ID(), self::$view_template_for_products_meta, true );

				if ( self::get_specific_product_as_default( $builder_id ) && 'publish' === get_post_status( $builder_id ) ) {
					$post_id = $builder_id;
					set_transient( $cache_key_product, $post_id, 12 * HOUR_IN_SECONDS ); // Cache duration: 12 hours.
					break;
				}

				$terms = get_the_terms( get_the_ID(), 'product_cat' );
				if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
					foreach ( $terms as $term ) {
						$template_id = get_term_meta( $term->term_id, self::$categories_product_page_template, true );
						if ( empty( $template_id ) || 'publish' !== get_post_status( $template_id ) ) {
							continue;
						}
						$set_default_option_name = self::option_name_product_page_specific_cat_set_default( $template_id );
						if ( TemplateSettings::instance()->get_option( $set_default_option_name ) ) {
							$post_id = $template_id;
							set_transient( $cache_key_product, $post_id, 12 * HOUR_IN_SECONDS ); // Cache duration: 12 hours.
							break 2;
						}
					}
				}
				// Brand check (between Category and Tag). Requires the `product_brand`
				// taxonomy (WooCommerce 9.4+ native, or a brand plugin that registers it).
				$brands = taxonomy_exists( 'product_brand' ) ? get_the_terms( get_the_ID(), 'product_brand' ) : false;
				if ( ! is_wp_error( $brands ) && ! empty( $brands ) ) {
					foreach ( $brands as $brand_term ) {
						$template_id = get_term_meta( $brand_term->term_id, self::$brands_product_page_template, true );
						if ( empty( $template_id ) || 'publish' !== get_post_status( $template_id ) ) {
							continue;
						}
						$set_default_option_name = self::option_name_product_page_specific_brand_set_default( $template_id );
						if ( TemplateSettings::instance()->get_option( $set_default_option_name ) ) {
							$post_id = $template_id;
							set_transient( $cache_key_product, $post_id, 12 * HOUR_IN_SECONDS ); // Cache duration: 12 hours.
							break 2;
						}
					}
				}
				$tags = get_the_terms( get_the_ID(), 'product_tag' );
				if ( ! is_wp_error( $tags ) && ! empty( $tags ) ) {
					foreach ( $tags as $term ) {
						$template_id = get_term_meta( $term->term_id, self::$tags_product_page_template, true );
						if ( empty( $template_id ) || 'publish' !== get_post_status( $template_id ) ) {
							continue;
						}
						$set_default_option_name = self::option_name_product_page_specific_tag_set_default( $template_id );
						if ( TemplateSettings::instance()->get_option( $set_default_option_name ) ) {
							$post_id = $template_id;
							set_transient( $cache_key_product, $post_id, 12 * HOUR_IN_SECONDS ); // Cache duration: 12 hours.
							break 2;
						}
					}
				}
				set_transient( $cache_key_product, $post_id, 12 * HOUR_IN_SECONDS );
				break;
			case 'archive':
				$queried_object = get_queried_object();
				if ( ! empty( $queried_object->taxonomy ) && 'product_cat' === $queried_object->taxonomy ) {
					$cache_key_archive = 'template_for_archive_page_' . $queried_object->term_id;
					$template          = get_transient( $cache_key_archive );
					if ( $template && 'publish' === get_post_status( $template ) ) {
						$post_id = $template;
						break;
					}
					$builder_id = get_term_meta( $queried_object->term_id, self::$view_template_for_archive_meta, true );
					if ( self::get_specific_category_as_default( $builder_id ) && 'publish' === get_post_status( $builder_id ) ) {
						$post_id = $builder_id;
						set_transient( $cache_key_archive, $post_id, 12 * HOUR_IN_SECONDS ); // Cache duration: 12 hours.
					}
				}
				break;

			default:
				$post_id = (int) apply_filters( 'rtsb/builder/page/id/by/type/resolve', $post_id, $type );
				break;
		}
		if ( self::is_template_active( $post_id, $type ) ) {
			self::$cache[ $cache_key ] = $post_id;
			return $post_id;
		}

		// Fallback: use shop template for archive pages when no archive template exists.
		// Filterable so other archive-like types (e.g. brand / tag archives) can opt in.
		$fallback_to_shop = apply_filters( 'rtsb/builder/archive/fallback_to_shop', 'archive' === $type, $type );
		if ( $fallback_to_shop ) {
			$shop_options = self::option_name( 'shop' );
			$shop_post_id = TemplateSettings::instance()->get_option( $shop_options );

			if ( empty( $shop_post_id ) ) {
				$shop_options = self::option_name( 'shop', true );
				$shop_post_id = TemplateSettings::instance()->get_option( $shop_options );
			}

			if ( $shop_post_id && 'publish' === get_post_status( $shop_post_id ) && 'shop' === self::builder_type( $shop_post_id ) ) {
				self::$cache[ $cache_key ] = $shop_post_id;
				return $shop_post_id;
			}
		}

		return 0;
	}

	/**
	 * Get current page builder ID via filter.
	 *
	 * @return int Template ID or 0.
	 */
	public static function builder_page_id_by_page() {
		$type = apply_filters( 'rtsb/builder/set/current/page/type', '' );
		if ( ! $type ) {
			return 0;
		}

		// A funnel plugin's own post that only reports WooCommerce checkout
		// behaviour keeps its own template.
		if ( in_array( $type, [ 'checkout', 'order-thank-you' ], true ) && self::is_third_party_checkout_request() ) {
			return 0;
		}

		return self::builder_page_id_by_type( $type );
	}

	/**
	 * The builder template this request actually renders.
	 *
	 * On a preview the page template renders `the_content()` of the queried
	 * `rtsb_builder` post, so the document on screen is the queried post itself,
	 * not the type-wide default that builder_page_id_by_page() resolves. Anything
	 * that has to reason about the document being rendered - which widgets it
	 * holds, which assets they need - must ask here rather than assume the
	 * frontend rule, or it inspects a different template than the one displayed.
	 *
	 * This is the rule BuilderCpt::builder_template() and the page templates
	 * already apply, lifted into one place rather than restated.
	 *
	 * @param string|null $type Restrict to a page type. Null accepts whichever
	 *                          type the request resolves to.
	 *
	 * @return int Template ID, or 0 when the request renders no builder template.
	 */
	public static function current_template_id( $type = null ) {
		$cache_key = 'rtsb_current_template_id_' . ( $type ?? '*' );

		if ( isset( self::$cache[ $cache_key ] ) ) {
			return self::$cache[ $cache_key ];
		}

		$template_id = self::resolve_current_template_id( $type );

		self::$cache[ $cache_key ] = $template_id;

		return $template_id;
	}

	/**
	 * Uncached body of current_template_id().
	 *
	 * @param string|null $type Restrict to a page type.
	 *
	 * @return int
	 */
	private static function resolve_current_template_id( $type = null ) {
		if ( self::is_builder_preview() ) {
			$previewed = absint( get_the_ID() );

			// Only the queried post counts, and only when it really is a builder
			// template of the requested type. Anything else means this request is
			// not previewing what the caller asked about.
			if ( ! $previewed || get_post_type( $previewed ) !== self::$post_type_tb ) {
				return 0;
			}

			if ( null !== $type && self::builder_type( $previewed ) !== $type ) {
				return 0;
			}

			return $previewed;
		}

		return null === $type
			? absint( self::builder_page_id_by_page() )
			: absint( self::builder_page_id_by_type( $type ) );
	}

	/**
	 * Get the template id stored in the type-wide "active template" option.
	 *
	 * Falls back to the default-language option when the current language has no
	 * value of its own, mirroring how the option is written.
	 *
	 * @param string $type Page type.
	 *
	 * @return int|string Template ID, or an empty value when none is set.
	 */
	public static function type_default_template_id( $type ) {
		$post_id = TemplateSettings::instance()->get_option( self::option_name( $type ) );

		if ( empty( $post_id ) ) {
			$post_id = TemplateSettings::instance()->get_option( self::option_name( $type, true ) );
		}

		return $post_id;
	}

	/**
	 * Scope map for Product Page templates that target a taxonomy term.
	 *
	 * Keys are the `_is_product_page_template_for` values; each entry names the
	 * taxonomy to read off the current product, the term meta holding the
	 * template id, and the helper building the "set as active" option name.
	 *
	 * @return array
	 */
	private static function product_template_term_scopes() {
		return [
			'product_cats'   => [
				'taxonomy'    => 'product_cat',
				'term_meta'   => self::$categories_product_page_template,
				'option_name' => 'option_name_product_page_specific_cat_set_default',
			],
			'product_brands' => [
				'taxonomy'    => 'product_brand',
				'term_meta'   => self::$brands_product_page_template,
				'option_name' => 'option_name_product_page_specific_brand_set_default',
			],
			'product_tags'   => [
				'taxonomy'    => 'product_tag',
				'term_meta'   => self::$tags_product_page_template,
				'option_name' => 'option_name_product_page_specific_tag_set_default',
			],
		];
	}

	/**
	 * Check whether a builder template may render for the current request.
	 *
	 * Deactivation takes precedence over every condition. A Product Page
	 * template scoped to specific products/categories/brands/tags is stored
	 * independently of the type-wide `rtsb_tb_template_default_<type>` option, so
	 * that option can keep pointing at a template that is no longer active — for
	 * example when a template was saved as "All Products" while active and later
	 * switched to a scoped mode. Validating here stops such a stale pointer, or a
	 * stale resolved transient, from resurrecting a deactivated template.
	 *
	 * Templates of any other type keep their previous behaviour: the type-wide
	 * option is the activation record, so a published template of the right type
	 * is active.
	 *
	 * @param int|string $template_id Builder template ID.
	 * @param string     $type        Expected page type. Defaults to the template's own type.
	 *
	 * @return bool
	 */
	public static function is_template_active( $template_id, $type = '' ) {
		$template_id = absint( $template_id );

		if ( ! $template_id || 'publish' !== get_post_status( $template_id ) ) {
			return false;
		}

		$type = $type ? $type : self::builder_type( $template_id );

		if ( self::builder_type( $template_id ) !== $type ) {
			return false;
		}

		if ( 'product' !== $type ) {
			return true;
		}

		$scope = get_post_meta( $template_id, '_is_product_page_template_for', true );

		if ( empty( $scope ) || 'all_products' === $scope ) {
			// Unscoped templates are activated by the type-wide option itself.
			return absint( self::type_default_template_id( $type ) ) === $template_id;
		}

		return self::is_scoped_product_template_active( $template_id, $scope );
	}

	/**
	 * Check a scoped Product Page template against the current product.
	 *
	 * Active means both halves of the assignment still hold: the template is
	 * switched on for its scope, and the current product is actually covered by
	 * that scope.
	 *
	 * @param int    $template_id Builder template ID.
	 * @param string $scope       Value of `_is_product_page_template_for`.
	 *
	 * @return bool
	 */
	private static function is_scoped_product_template_active( $template_id, $scope ) {
		$product_id = get_the_ID();

		if ( ! $product_id ) {
			return false;
		}

		if ( 'specific_products' === $scope ) {
			if ( ! self::get_specific_product_as_default( $template_id ) ) {
				return false;
			}

			$assigned = get_post_meta( $product_id, self::$view_template_for_products_meta, true );

			return absint( $assigned ) === absint( $template_id );
		}

		$scopes = self::product_template_term_scopes();

		if ( empty( $scopes[ $scope ] ) ) {
			return false;
		}

		$taxonomy = $scopes[ $scope ]['taxonomy'];

		if ( ! taxonomy_exists( $taxonomy ) ) {
			return false;
		}

		$set_default_option = call_user_func( [ self::class, $scopes[ $scope ]['option_name'] ], $template_id );

		if ( ! TemplateSettings::instance()->get_option( $set_default_option ) ) {
			return false;
		}

		$terms = get_the_terms( $product_id, $taxonomy );

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return false;
		}

		foreach ( $terms as $term ) {
			$assigned = get_term_meta( $term->term_id, $scopes[ $scope ]['term_meta'], true );

			if ( absint( $assigned ) === absint( $template_id ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Page builder Page for.
	 * No need translatable Text and textdomain.
	 *
	 * @return array
	 */
	public static function builder_page_types() {
		$page_types = [
			'shop'     => 'Shop/Archive',
			'archive'  => 'Category Archive',
			'product'  => 'Product Page',
			'cart'     => 'Cart',
			'checkout' => 'Checkout',
		];

		return apply_filters( 'rtsb/builder/register/page/types', $page_types );
	}

	/**
	 * Template types this install cannot build, listed so they can be advertised.
	 *
	 * Display only. These keys are deliberately kept out of builder_page_types(),
	 * which drives the admin column, the list table filter, the singleton rules
	 * and template resolution - entries there must be types that can actually
	 * render. Empty once the pro plugin is active, because it registers the real
	 * ones through `rtsb/builder/register/page/types`.
	 *
	 * The labels mirror the pro side (BuilderHooksPro, GiftCardInit,
	 * MegaMenuBuilderHooks, Brand/TagTemplate). A few of those are module gated
	 * at runtime, so this list is what pro can offer, not a promise of what a
	 * given pro install will show.
	 *
	 * @return array
	 */
	public static function pro_page_types() {
		if ( rtsb()->has_pro() ) {
			return [];
		}

		$page_types = [
			'brand-archive'                   => 'Brand Archive',
			'tag-archive'                     => 'Tag Archive',
			'order-thank-you'                 => 'Thank You / Order Received',
			'myaccount-dashboard'             => 'My Account - Dashboard',
			'myaccount-order'                 => 'My Account - Orders',
			'myaccount-downloads'             => 'My Account - Downloads',
			'myaccount-address'               => 'My Account - Address',
			'myaccount-edit-billing-address'  => 'My Account - Edit Billing Address',
			'myaccount-edit-shipping-address' => 'My Account - Edit Shipping Address',
			'myaccount-edit-details'          => 'My Account - Edit/Details',
			'myaccount-order-details'         => 'My Account - Order Details',
			'myaccount-payment-methods'       => 'My Account - Payment Methods',
			'myaccount-add-payment-method'    => 'My Account - Add Payment Method',
			'order-pay'                       => 'My Account - Pay For Order',
			'myaccount-auth'                  => 'Login / Register',
			'myaccount-lost-password'         => 'Lost Password',
			'myaccount-rtsb-gift-cards'       => 'My Account - Gift Card',
			'myaccount-rtsb-view-card'        => 'My Account - Gift Card Details',
			'quick-view'                      => 'Quick View',
			'popup-builder'                   => 'Popup',
			'mega-menu'                       => 'Mega Menu',
		];

		return apply_filters( 'rtsb/builder/register/pro/page/types', $page_types );
	}

	/**
	 * Label for a template type, including types this install cannot build.
	 *
	 * A template keeps its type in post meta after the plugin that registered it
	 * goes away, so the label has to be resolvable from both registries.
	 *
	 * @param string $type Template type key.
	 *
	 * @return string Label, or an empty string for an unknown type.
	 */
	public static function page_type_label( $type ) {
		$types = self::builder_page_types();

		if ( isset( $types[ $type ] ) ) {
			return $types[ $type ];
		}

		$pro_types = self::pro_page_types();

		return $pro_types[ $type ] ?? '';
	}

	/**
	 * Get option key for template storage.
	 *
	 * @param string $type Template type.
	 * @param bool   $default_lang Use default language.
	 * @return string Option key.
	 */
	public static function option_name( $type, $default_lang = false ) {

		$type   = str_replace( [ '-', ' ' ], '_', $type );
		$suffix = $type;

		if ( $default_lang ) {
			return self::$template_meta . '_default_' . $suffix;
		}
		$current_lang = Fns::wpml_current_language();

		if ( ! empty( $current_lang ) ) {
			$suffix = $type . '_' . $current_lang;
		}

		return self::$template_meta . '_default_' . $suffix;
	}

	/**
	 * Option name to mark product template as default.
	 *
	 * @param int $post_id Template ID.
	 * @return string|null
	 */
	public static function option_name_for_specific_product_set_default( $post_id ) {
		if ( ! $post_id ) {
			return;
		}

		return 'rtsb_template_specific_product_set_default_' . $post_id;
	}

	/**
	 * Check if a specific product template is default.
	 *
	 * @param int $post_id Template ID.
	 * @return mixed
	 */
	public static function get_specific_product_as_default( $post_id ) {
		if ( ! $post_id ) {
			return;
		}
		$options = self::option_name_for_specific_product_set_default( $post_id );

		return TemplateSettings::instance()->get_option( $options );
	}

	/**
	 * Option name for default category template.
	 *
	 * @param int $post_id Template ID.
	 * @return string|null
	 */
	public static function option_name_for_specific_category_set_default( $post_id ) {
		if ( ! $post_id ) {
			return;
		}

		return 'rtsb_template_specific_category_set_default_' . $post_id;
	}

	/**
	 * Check if a specific category template is default.
	 *
	 * @param int $post_id Template ID.
	 * @return mixed
	 */
	public static function get_specific_category_as_default( $post_id ) {
		if ( ! $post_id ) {
			return;
		}
		$options = self::option_name_for_specific_category_set_default( $post_id );
		return TemplateSettings::instance()->get_option( $options );
	}

	/**
	 * Get meta key by template ID for products.
	 *
	 * @param int $template_id Template ID.
	 * @return string
	 */
	public static function option_name_by_template_id( $template_id ) {
		$_suff = null;
		if ( $template_id ) {
			$_suff = '_' . $template_id;
		}

		return self::$view_template_for_products_meta . $_suff;
	}

	/**
	 * Get option name for the selected product category template.
	 *
	 * @param int|string $template_id Template ID for the category.
	 *
	 * @return string Generated option name.
	 */
	public static function option_name_product_page_selected_cat( $template_id ) {
		$_suff = null;
		if ( $template_id ) {
			$_suff = '_' . $template_id;
		}

		return self::$categories_product_page_template . $_suff;
	}

	/**
	 * Get option name for setting a specific product category template as default.
	 *
	 * @param int|string $post_id Template or post ID.
	 *
	 * @return string|null Option name or null if post ID is invalid.
	 */
	public static function option_name_product_page_specific_cat_set_default( $post_id ) {
		if ( ! $post_id ) {
			return;
		}

		return 'rtsb_template_product_page_specific_category_set_default_' . $post_id;
	}

	/**
	 * Get option name for the selected product tag template.
	 *
	 * @param int|string $template_id Template ID for the tag.
	 *
	 * @return string Generated option name.
	 */
	public static function option_name_product_page_selected_tag( $template_id ) {
		$_suff = null;
		if ( $template_id ) {
			$_suff = '_' . $template_id;
		}

		return self::$tags_product_page_template . $_suff;
	}
	/**
	 * Get option name for setting a specific product tag template as default.
	 *
	 * @param int|string $post_id Template or post ID.
	 *
	 * @return string|null Option name or null if post ID is not provided.
	 */
	public static function option_name_product_page_specific_tag_set_default( $post_id ) {
		if ( ! $post_id ) {
			return;
		}

		return 'rtsb_template_product_page_specific_tag_set_default_' . $post_id;
	}
	/**
	 * Get option name for the selected product brand template.
	 *
	 * @param int|string $template_id Template ID for the brand.
	 *
	 * @return string Generated option name.
	 */
	public static function option_name_product_page_selected_brand( $template_id ) {
		$_suff = null;
		if ( $template_id ) {
			$_suff = '_' . $template_id;
		}

		return self::$brands_product_page_template . $_suff;
	}
	/**
	 * Get option name for setting a specific product brand template as default.
	 *
	 * @param int|string $post_id Template or post ID.
	 *
	 * @return string|null Option name or null if post ID is not provided.
	 */
	public static function option_name_product_page_specific_brand_set_default( $post_id ) {
		if ( ! $post_id ) {
			return;
		}

		return 'rtsb_template_product_page_specific_brand_set_default_' . $post_id;
	}
	/**
	 * Get option name for the selected archive (category) template.
	 *
	 * @param int|string $template_id Template ID.
	 *
	 * @return string Generated option name.
	 */
	public static function archive_option_name_by_template_id( $template_id ) {
		$_suff = null;
		if ( $template_id ) {
			$_suff = '_' . $template_id;
		}

		return self::$view_template_for_archive_meta . $_suff;
	}

	/**
	 * Returns meta key used to store builder type.
	 *
	 * @return string
	 */
	public static function template_type_meta_key() {
		return self::$template_meta . '_type';
	}

	/**
	 * Get builder type.
	 *
	 * @param [type] $post_id Post id.
	 *
	 * @return string
	 */
	public static function builder_type( $post_id ) {
		$post_id = Fns::wpml_object_id( $post_id, self::$post_type_tb, 'default' );

		if ( ! $post_id ) {
			return;
		}

		$cache_key = 'rtsb_template_type_' . $post_id;
		if ( ! empty( self::$cache[ $cache_key ] ) ) {
			return self::$cache[ $cache_key ];
		}

		$type = get_post_meta( $post_id, self::template_type_meta_key(), true );

		// Cache the results in a static variable for the next call.
		self::$cache[ $cache_key ] = $type;

		return $type;
	}

	/**
	 * Check if current page is builder preview.
	 *
	 * @return bool
	 */
	public static function is_builder_preview() {
		return is_singular( self::$post_type_tb );
	}

	/**
	 * Check if the current user may preview a builder template.
	 *
	 * A template renders with editor-only demo data, so viewing one directly
	 * requires the right to edit that template; being logged in is not enough.
	 *
	 * @param int $post_id Template ID. Defaults to the queried object.
	 *
	 * @return bool
	 */
	public static function current_user_can_preview_template( $post_id = 0 ) {
		$post_id = $post_id ? absint( $post_id ) : absint( get_queried_object_id() );

		return $post_id
			&& get_post_type( $post_id ) === self::$post_type_tb
			&& current_user_can( 'edit_post', $post_id );
	}

	/**
	 * Check if the current request is a builder template preview by a user allowed to edit it.
	 *
	 * @return bool
	 */
	public static function is_authorized_builder_preview() {
		return self::is_builder_preview() && self::current_user_can_preview_template();
	}

	/**
	 * Check if the request is another plugin's post forced into checkout.
	 *
	 * Funnel and checkout plugins (CartFlows, FunnelKit, ...) render their own
	 * post types and filter `woocommerce_is_checkout` to get WooCommerce
	 * checkout behaviour there. Such a post belongs to that plugin, so
	 * ShopBuilder's checkout templates must not replace it. Pages, and posts
	 * WooCommerce itself treats as checkout (checkout shortcode or block), are
	 * never matched.
	 *
	 * @return bool
	 */
	public static function is_third_party_checkout_request() {
		$is_third_party = false;

		if ( ! is_admin() && ! self::is_builder_preview() && is_singular() && ! is_singular( 'page' ) ) {
			$post           = get_queried_object();
			$is_third_party = $post instanceof \WP_Post
				&& ! has_shortcode( $post->post_content, 'woocommerce_checkout' )
				&& ! has_block( 'woocommerce/checkout', $post );
		}

		return (bool) apply_filters( 'rtsb/builder/third_party_checkout_request', $is_third_party );
	}

	/**
	 * Check if the archive product widgets need their own product query.
	 *
	 * On singular views (builder preview, Elementor library, regular pages) the
	 * main query is not a product listing. Looping it would hit the end and
	 * rewind the main query, so the outer content loop would never finish.
	 *
	 * @return bool
	 */
	public static function needs_isolated_product_query() {
		return is_singular();
	}

	/**
	 * Check if archive template should load.
	 *
	 * @return bool
	 */
	public static function is_archive() {
		return self::is_page_builder( 'archive', is_product_taxonomy() );
	}

	/**
	 * Check if shop template should load.
	 *
	 * @return bool
	 */
	public static function is_shop() {
		return self::is_page_builder( 'shop', is_shop() );
	}

	/**
	 * Check if cart template should load.
	 *
	 * @return bool
	 */
	public static function is_cart() {
		return self::is_page_builder( 'cart', is_cart() );
	}

	/**
	 * Check if checkout template should load.
	 *
	 * @return bool
	 */
	public static function is_checkout() {
		return self::is_page_builder( 'checkout', is_checkout() && ! is_wc_endpoint_url() && ! is_order_received_page() );
	}

	/**
	 * Single Page builder Detection
	 *
	 * @return boolean
	 */
	public static function is_product() {
		return self::is_page_builder( 'product', is_product() );
	}

	/**
	 * Check if quick view page template should load.
	 *
	 * @param bool $is_quick_view True if quick view.
	 * @return bool
	 */
	public static function is_quick_views_page( $is_quick_view = false ) {
		return rtsb()->has_pro() && self::is_page_builder( 'quick-view', $is_quick_view );
	}


	/**
	 * ID of the post the current request works on.
	 *
	 * Elementor builds its widget registry once per request, at whatever point
	 * something first asks for it. In the editor and its admin-ajax save request
	 * that can happen before Elementor sets the global post, so get_the_ID() is
	 * empty and the template-type checks fail. ShopBuilder's widgets are then not
	 * registered, and Elementor drops them from the document when it saves. In
	 * admin, fall back to the document the Elementor request names.
	 *
	 * @return int|false Post ID, or false when there is none.
	 */
	public static function current_post_id() {
		$post_id = get_the_ID();

		if ( $post_id || ! is_admin() ) {
			return $post_id;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only selects which template's widgets to register; Elementor verifies its own requests.
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';

		if ( 'elementor_ajax' === $action && wp_doing_ajax() && ! empty( $_REQUEST['editor_post_id'] ) ) {
			return absint( $_REQUEST['editor_post_id'] );
		}

		if ( 'elementor' === $action && ! empty( $_GET['post'] ) ) {
			return absint( $_GET['post'] );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		return $post_id;
	}

	/**
	 * Check if a template should replace default WooCommerce page.
	 *
	 * @param string $type Page type.
	 * @param bool   $is_page Current page status.
	 * @param bool   $is_require_auth Require login.
	 * @return bool
	 */
	public static function is_page_builder( $type, $is_page, $is_require_auth = false ) {
		$current_post_id      = self::current_post_id();
		$current_builder_type = self::builder_type( $current_post_id );
		$post_type            = get_post_type( $current_post_id );
		if ( $post_type === self::$post_type_tb ) {
			if ( $current_builder_type === $type ) {
				return true;
			} else {
				return false;
			}
		}
		if ( $is_require_auth && ! is_user_logged_in() ) {
			$type = 'myaccount-auth';
		}
		$builder_id = self::builder_page_id_by_type( $type );
		if ( ! $builder_id ) {
			return false;
		}
		$builder_type = self::builder_type( $builder_id );
		if ( $type === $builder_type && $is_page ) {
			return true;
		}

		// Allow shop template as fallback for archive pages.
		if ( 'archive' === $type && 'shop' === $builder_type && $is_page ) {
			return true;
		}

		return false;
	}

	/**
	 * Get builder content function
	 *
	 * @param [type]  $template_id builder Template id.
	 * @param boolean $with_css with css.
	 *
	 * @return mixed
	 */
	public static function get_builder_content( $template_id, $with_css = false ) {
		// Don't Use cache: tickets ID -> 75376.
		if ( ! defined( 'ELEMENTOR_VERSION' ) || ! class_exists( '\Elementor\Plugin' ) ) {
			return '';
		}

		try {
			$plugin = \Elementor\Plugin::instance();

			if ( ! $plugin || ! isset( $plugin->frontend ) ) {
				return '';
			}

			return $plugin->frontend->get_builder_content_for_display( $template_id, $with_css );
		} catch ( \Throwable $e ) {
			error_log( 'ShopBuilder content render error: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			return '';
		}
	}
}
