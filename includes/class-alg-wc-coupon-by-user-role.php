<?php
/**
 * Coupon by User Role for WooCommerce - Main Class
 *
 * @version 3.0.0
 * @since   1.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Coupon_By_User_Role
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Coupon_By_User_Role' ) ) :

	/**
	 * Alg_WC_Coupon_By_User_Role class.
	 *
	 * @version 2.3.0
	 * @since   1.0.0
	 */
	final class Alg_WC_Coupon_By_User_Role {

		/**
		 * Plugin version.
		 *
		 * @since 1.0.0
		 *
		 * @var string
		 */
		public $version = ALG_WC_COUPON_BY_USER_ROLE_VERSION;

		/**
		 * Core.
		 *
		 * @since 2.1.0
		 *
		 * @var Alg_WC_Coupon_By_User_Role_Core
		 */
		public $core;

		/**
		 * Admin screens.
		 *
		 * @since 3.0.0
		 *
		 * @var Alg_WC_CBUR_Admin
		 */
		public $admin;

		/**
		 * Coupon edit screen fields.
		 *
		 * @since 3.0.0
		 *
		 * @var Alg_WC_CBUR_Coupon_Fields
		 */
		public $coupon_fields;

		/**
		 * The single instance of the class.
		 *
		 * @version 2.3.0
		 * @since   1.0.0
		 *
		 * @var Alg_WC_Coupon_By_User_Role
		 */
		protected static $instance = null;

		/**
		 * Main Alg_WC_Coupon_By_User_Role Instance.
		 *
		 * Ensures only one instance of Alg_WC_Coupon_By_User_Role is loaded or can be loaded.
		 *
		 * @version 2.3.0
		 * @since   1.0.0
		 *
		 * @static
		 *
		 * @return Alg_WC_Coupon_By_User_Role
		 */
		public static function instance() {
			if ( is_null( self::$instance ) ) {
				self::$instance = new self();
			}
			return self::$instance;
		}

		/**
		 * Alg_WC_Coupon_By_User_Role Constructor.
		 *
		 * @version 3.0.0
		 * @since   1.0.0
		 */
		public function __construct() {
			// Check for active WooCommerce plugin.
			if ( ! function_exists( 'WC' ) ) {
				return;
			}

			// Libraries (the AI library answers its public site check on any request).
			require_once plugin_dir_path( ALG_WC_COUPON_BY_USER_ROLE_FILE ) . 'vendor/autoload.php';

			// Declare compatibility with custom order tables for WooCommerce.
			add_action( 'before_woocommerce_init', array( $this, 'wc_declare_compatibility' ) );

			// Pro.
			if ( 'coupon-by-user-role-for-woocommerce-pro.php' === basename( ALG_WC_COUPON_BY_USER_ROLE_FILE ) ) {
				require_once plugin_dir_path( __FILE__ ) . 'pro/class-alg-wc-coupon-by-user-role-pro.php';
			}

			// Include required files.
			$this->includes();

			// Admin.
			if ( is_admin() ) {
				$this->admin();
			}
		}

		/**
		 * WC declare compatibility.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 *
		 * @see https://developer.woocommerce.com/docs/features/high-performance-order-storage/recipe-book/
		 */
		public function wc_declare_compatibility() {
			if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
				$files = (
					defined( 'ALG_WC_COUPON_BY_USER_ROLE_FILE_FREE' ) ?
					array( ALG_WC_COUPON_BY_USER_ROLE_FILE, ALG_WC_COUPON_BY_USER_ROLE_FILE_FREE ) :
					array( ALG_WC_COUPON_BY_USER_ROLE_FILE )
				);
				foreach ( $files as $file ) {
					\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
						'custom_order_tables',
						$file,
						true
					);
				}
			}
		}

		/**
		 * Include required core files used in admin and on the frontend.
		 *
		 * @version 3.0.0
		 * @since   1.0.0
		 */
		public function includes() {
			$this->core = require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-coupon-by-user-role-core.php';
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-cbur-ai.php';
			Alg_WC_CBUR_AI::init();
		}

		/**
		 * Admin.
		 *
		 * @version 3.0.0
		 * @since   1.1.0
		 */
		public function admin() {
			// Action links.
			add_filter(
				'plugin_action_links_' . plugin_basename( ALG_WC_COUPON_BY_USER_ROLE_FILE ),
				array( $this, 'action_links' )
			);

			// "Recommendations" page.
			add_action( 'init', array( $this, 'add_cross_selling_library' ) );

			// Screens and coupon fields.
			require_once plugin_dir_path( __FILE__ ) . 'admin/class-alg-wc-cbur-admin.php';
			$this->admin = new Alg_WC_CBUR_Admin();
			require_once plugin_dir_path( __FILE__ ) . 'admin/class-alg-wc-cbur-coupon-fields.php';
			$this->coupon_fields = new Alg_WC_CBUR_Coupon_Fields();

			// Version update.
			if ( get_option( 'wpjup_wc_coupon_by_user_role_version', '' ) !== $this->version || ! get_option( 'alg_wc_cbur_setup' ) ) {
				add_action( 'admin_init', array( $this, 'version_update' ) );
			}
		}

		/**
		 * Show action links on the plugin screen.
		 *
		 * @version 3.0.0
		 * @since   1.0.0
		 *
		 * @param mixed $links Plugin action links.
		 *
		 * @return array
		 */
		public function action_links( $links ) {
			$custom_links = array();

			$custom_links[] = '<a href="' . esc_url( Alg_WC_CBUR_Admin::url() ) . '">' .
				esc_html__( 'Settings', 'coupon-by-user-role-for-woocommerce' ) .
			'</a>';

			if ( Alg_WC_CBUR_Admin::is_free() ) {
				$custom_links[] = '<a target="_blank" href="' . esc_url( Alg_WC_CBUR_Admin::PRO_URL ) . '">' .
					esc_html__( 'Get Pro', 'coupon-by-user-role-for-woocommerce' ) .
				'</a>';
			}

			return array_merge( $custom_links, $links );
		}

		/**
		 * Add cross selling library.
		 *
		 * @version 2.2.0
		 * @since   2.2.0
		 */
		public function add_cross_selling_library() {
			if ( ! class_exists( '\WPFactory\WPFactory_Cross_Selling\WPFactory_Cross_Selling' ) ) {
				return;
			}

			$cross_selling = new \WPFactory\WPFactory_Cross_Selling\WPFactory_Cross_Selling();
			$cross_selling->setup( array( 'plugin_file_path' => ALG_WC_COUPON_BY_USER_ROLE_FILE ) );
			$cross_selling->init();
		}

		/**
		 * Version update.
		 *
		 * @version 3.0.0
		 * @since   1.1.0
		 */
		public function version_update() {
			if ( ! get_option( 'alg_wc_cbur_setup' ) ) {
				$this->setup( (string) get_option( 'wpjup_wc_coupon_by_user_role_version', '' ) );
			}
			update_option( 'wpjup_wc_coupon_by_user_role_version', $this->version );
		}

		/**
		 * One-time setup for 3.0.0.
		 *
		 * The two "Per coupon" switches of 2.x are gone from the way: they are turned on when that changes nothing.
		 * When coupons hold role data that was switched off, the switch stays off and the Coupons screen asks.
		 * New stores give customers with two roles the best amount; existing stores keep "first role".
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $from Version before this one ('' on a new store).
		 */
		public function setup( $from ) {
			$off = array();
			foreach ( self::per_coupon_switches() as $option => $keys ) {
				if ( 'yes' === get_option( $option, 'no' ) ) {
					continue;
				}
				if ( self::count_coupons_with( $keys ) ) {
					$off[] = $option;
				} else {
					update_option( $option, 'yes' );
				}
			}
			if ( '' === $from && false === get_option( 'alg_wc_cbur_two_roles', false ) ) {
				update_option( 'alg_wc_cbur_two_roles', 'best' );
			}
			update_option(
				'alg_wc_cbur_setup',
				array(
					'from' => $from,
					'off'  => $off,
				)
			);
		}

		/**
		 * Per-coupon switches and the coupon data they control.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array
		 */
		public static function per_coupon_switches() {
			return array(
				'alg_wc_coupon_by_user_role_amount_per_coupon'   => array( '_alg_wc_coupon_by_user_role_amount' ),
				'wpjup_wc_coupon_by_user_role_invalid_per_coupon' => array( '_wpjup_wc_coupon_by_user_role_invalid', '_alg_wc_cbur_allowed_roles' ),
			);
		}

		/**
		 * How many coupons hold real data (not only empty values) in any of the meta keys.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $keys Meta keys.
		 *
		 * @return int
		 */
		public static function count_coupons_with( $keys ) {
			global $wpdb;
			$found = array();
			foreach ( $keys as $key ) {
				$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Rare, small query (setup and Settings screen).
					$wpdb->prepare(
						"SELECT m.post_id, m.meta_value FROM {$wpdb->postmeta} m INNER JOIN {$wpdb->posts} p ON p.ID = m.post_id WHERE m.meta_key = %s AND m.meta_value NOT IN ( '', 'a:0:{}' ) AND p.post_type = 'shop_coupon' AND p.post_status NOT IN ( 'trash', 'auto-draft' )",
						$key
					)
				);
				foreach ( $rows as $row ) {
					if ( Alg_WC_Coupon_By_User_Role_Core::role_list( maybe_unserialize( $row->meta_value ) ) ) {
						$found[ $row->post_id ] = true;
					}
				}
			}
			return count( $found );
		}

		/**
		 * Get the plugin url.
		 *
		 * @version 1.4.0
		 * @since   1.0.0
		 *
		 * @return string
		 */
		public function plugin_url() {
			return untrailingslashit( plugin_dir_url( ALG_WC_COUPON_BY_USER_ROLE_FILE ) );
		}

		/**
		 * Get the plugin path.
		 *
		 * @version 1.4.0
		 * @since   1.0.0
		 *
		 * @return string
		 */
		public function plugin_path() {
			return untrailingslashit( plugin_dir_path( ALG_WC_COUPON_BY_USER_ROLE_FILE ) );
		}
	}

endif;
