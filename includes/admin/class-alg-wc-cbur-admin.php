<?php
/**
 * Coupon by User Role for WooCommerce - Admin: menu, requests, assets
 *
 * One screen under WPFactory > Coupons by User Role. It reads and writes the option keys of 2.x. The 2.x screen
 * (WooCommerce settings tab) redirects here.
 *
 * @version 3.0.0
 * @since   3.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Coupon_By_User_Role\Admin
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_CBUR_Admin' ) ) :

	/**
	 * Alg_WC_CBUR_Admin class.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	class Alg_WC_CBUR_Admin {

		/**
		 * Page slug.
		 */
		const PAGE = 'alg-wc-coupon-by-user-role';

		/**
		 * Pro page.
		 */
		const PRO_URL = 'https://wpfactory.com/item/coupon-by-user-role-for-woocommerce/';

		/**
		 * Screens.
		 *
		 * @var Alg_WC_CBUR_Screens
		 */
		public $screens;

		/**
		 * Constructor.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function __construct() {
			require_once __DIR__ . '/class-alg-wc-cbur-screens.php';
			$this->screens = new Alg_WC_CBUR_Screens();

			add_action( 'admin_menu', array( $this, 'menu' ), 20 );
			add_action( 'admin_init', array( $this, 'redirect_old_screens' ) );
			add_filter( 'admin_body_class', array( $this, 'body_class' ) );
			add_action( 'admin_head', array( $this, 'quiet_notices' ), 1 );
			add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
			add_action( 'admin_notices', array( $this, 'moved_notice' ) );

			add_action( 'admin_post_alg_wc_cbur_save_store', array( $this, 'handle_save_store' ) );
			add_action( 'admin_post_alg_wc_cbur_save_settings', array( $this, 'handle_save_settings' ) );
			add_action( 'admin_post_alg_wc_cbur_reset', array( $this, 'handle_reset' ) );
			add_action( 'admin_post_alg_wc_cbur_switched_off', array( $this, 'handle_switched_off' ) );
		}

		/**
		 * Capability to change store-wide coupon rules.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return string
		 */
		public static function cap() {
			return (string) apply_filters( 'alg_wc_cbur_capability', 'manage_woocommerce' );
		}

		/**
		 * Screen URL.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $args Query args.
		 *
		 * @return string
		 */
		public static function url( $args = array() ) {
			return add_query_arg( array_merge( array( 'page' => self::PAGE ), $args ), admin_url( 'admin.php' ) );
		}

		/**
		 * Is this the free plugin?
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return bool
		 */
		public static function is_free() {
			return ( 'coupon-by-user-role-for-woocommerce.php' === basename( ALG_WC_COUPON_BY_USER_ROLE_FILE ) );
		}

		/**
		 * Custom attributes of a Pro field: disabled in free, none in Pro.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array
		 */
		public static function pro_attributes() {
			return (array) apply_filters( 'alg_wc_cbur_settings', array( 'disabled' => 'disabled' ) );
		}

		/**
		 * Menu: WPFactory > Coupons by User Role (WooCommerce menu when the WPFactory menu library is missing).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function menu() {
			$title = __( 'Coupons by User Role', 'coupon-by-user-role-for-woocommerce' );
			if ( class_exists( '\WPFactory\WPFactory_Admin_Menu\WPFactory_Admin_Menu' ) ) {
				$menu = \WPFactory\WPFactory_Admin_Menu\WPFactory_Admin_Menu::get_instance();
				if ( method_exists( $menu, 'add_submenu_page' ) ) {
					$menu->add_submenu_page( $title, $title, self::cap(), self::PAGE, array( $this->screens, 'render' ) );
					return;
				}
			}
			add_submenu_page( 'woocommerce', $title, $title, self::cap(), self::PAGE, array( $this->screens, 'render' ) );
		}

		/**
		 * Is this our screen?
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return bool
		 */
		public function is_screen() {
			return ( isset( $_GET['page'] ) && self::PAGE === $_GET['page'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Screen check only.
		}

		/**
		 * Body class.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $classes Classes.
		 *
		 * @return string
		 */
		public function body_class( $classes ) {
			return ( $this->is_screen() ? $classes . ' wpf-cbur-screen' : $classes );
		}

		/**
		 * Only our notices on our screen.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function quiet_notices() {
			if ( $this->is_screen() ) {
				remove_all_actions( 'admin_notices' );
				remove_all_actions( 'all_admin_notices' );
			}
		}

		/**
		 * Assets: our screen and the coupon screens.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function assets() {
			$screen    = get_current_screen();
			$is_coupon = ( $screen && 'shop_coupon' === $screen->post_type );
			if ( ! $this->is_screen() && ! $is_coupon ) {
				return;
			}
			$dir  = alg_wc_coupon_by_user_role()->plugin_path() . '/assets/';
			$base = alg_wc_coupon_by_user_role()->plugin_url() . '/assets/';
			$ver  = function ( $file ) use ( $dir ) {
				return ALG_WC_COUPON_BY_USER_ROLE_VERSION . '.' . ( file_exists( $dir . $file ) ? filemtime( $dir . $file ) : 0 );
			};
			wp_enqueue_style( 'alg-wc-cbur-admin', $base . 'admin.css', array(), $ver( 'admin.css' ) );
			if ( $this->is_screen() ) {
				wp_enqueue_script( 'alg-wc-cbur-admin', $base . 'admin.js', array( 'jquery' ), $ver( 'admin.js' ), true );
				if ( wp_script_is( 'wc-enhanced-select', 'registered' ) ) {
					wp_enqueue_script( 'wc-enhanced-select' );
					wp_enqueue_style( 'woocommerce_admin_styles' );
				}
			}
		}

		/**
		 * The 2.x screens (WooCommerce settings tab and its sections) open the new screen.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function redirect_old_screens() {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only redirect of an old screen address.
			if ( ! isset( $_GET['page'], $_GET['tab'] ) || 'wc-settings' !== $_GET['page'] || 'alg_wc_coupon_by_user_role' !== $_GET['tab'] || wp_doing_ajax() ) {
				return;
			}
			$amounts = ( isset( $_GET['section'] ) && 'amounts' === $_GET['section'] );
			// phpcs:enable WordPress.Security.NonceVerification.Recommended
			wp_safe_redirect( self::url( array( 'tab' => ( $amounts ? 'coupons' : 'store' ) ) ) );
			exit;
		}

		/**
		 * One-time notice after the update from 2.x: where the settings moved.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function moved_notice() {
			$setup = (array) get_option( 'alg_wc_cbur_setup', array() );
			if ( empty( $setup['from'] ) || ! current_user_can( self::cap() ) || get_user_meta( get_current_user_id(), 'alg_wc_cbur_moved_seen', true ) ) {
				return;
			}
			$screen = get_current_screen();
			if ( ! $screen || ! in_array( $screen->id, array( 'plugins', 'edit-shop_coupon' ), true ) ) {
				return;
			}
			update_user_meta( get_current_user_id(), 'alg_wc_cbur_moved_seen', 1 );
			echo '<div class="notice notice-info is-dismissible"><p>' . wp_kses_post(
				sprintf(
					/* translators: %s: link to the plugin's screen. */
					__( 'Role amounts and role rules are now inside each coupon (General and Usage restriction). See all coupons and roles in one table: %s', 'coupon-by-user-role-for-woocommerce' ),
					'<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'WPFactory > Coupons by User Role', 'coupon-by-user-role-for-woocommerce' ) . '</a>'
				)
			) . '</p></div>';
		}

		/*
		 * Requests.
		 */

		/**
		 * Check nonce and capability of an admin-post request.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $action Action without prefix.
		 */
		public static function guard( $action ) {
			if ( ! current_user_can( self::cap() ) ) {
				wp_die( esc_html__( 'You cannot change coupon rules.', 'coupon-by-user-role-for-woocommerce' ), 403 );
			}
			check_admin_referer( 'alg_wc_cbur_' . $action );
		}

		/**
		 * Flash message for the next screen.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $type ok, warn or bad.
		 * @param string $text Message.
		 */
		public static function flash( $type, $text ) {
			set_transient(
				'alg_wc_cbur_flash_' . get_current_user_id(),
				array(
					'type' => $type,
					'text' => $text,
				),
				60
			);
		}

		/**
		 * Read and clear the flash message.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array|false
		 */
		public static function take_flash() {
			$key   = 'alg_wc_cbur_flash_' . get_current_user_id();
			$flash = get_transient( $key );
			delete_transient( $key );
			return $flash;
		}

		/**
		 * Redirect back to a tab.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $tab  Tab.
		 * @param string $type Flash type.
		 * @param string $text Flash text.
		 * @param array  $args Extra query args.
		 */
		public static function back( $tab, $type = '', $text = '', $args = array() ) {
			if ( $text ) {
				self::flash( $type, $text );
			}
			wp_safe_redirect( self::url( array_merge( array( 'tab' => $tab ), $args ) ) );
			exit;
		}

		/**
		 * Posted role keys that exist on the site or were already saved.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param mixed $value Raw (slashed) value.
		 * @param mixed $saved Saved role keys.
		 *
		 * @return array
		 */
		public static function clean_roles( $value, $saved = array() ) {
			$known = alg_wc_coupon_by_user_role()->core->get_user_roles_options( $saved );
			$list  = Alg_WC_Coupon_By_User_Role_Core::role_list( is_array( $value ) ? wc_clean( wp_unslash( $value ) ) : array() );
			return array_values( array_intersect( $list, array_map( 'strval', array_keys( $known ) ) ) );
		}

		/**
		 * Save the store rules.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function handle_save_store() {
			self::guard( 'save_store' );
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce and capability checked in guard().
			foreach ( self::store_role_options() as $option ) {
				$raw = isset( $_POST[ $option ] ) ? $_POST[ $option ] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Unslashed and sanitized in clean_roles().
				update_option( $option, self::clean_roles( $raw, get_option( $option, array() ) ) );
			}
			$message = isset( $_POST['wpjup_wc_coupon_by_user_role_invalid_message'] ) ? trim( wp_kses_post( wp_unslash( $_POST['wpjup_wc_coupon_by_user_role_invalid_message'] ) ) ) : '';
			// phpcs:enable WordPress.Security.NonceVerification.Missing
			if ( '' === $message ) {
				delete_option( 'wpjup_wc_coupon_by_user_role_invalid_message' );
			} else {
				update_option( 'wpjup_wc_coupon_by_user_role_invalid_message', $message );
			}
			self::back( 'store', 'ok', __( 'Store rules saved.', 'coupon-by-user-role-for-woocommerce' ) );
		}

		/**
		 * Options that hold store-wide role lists.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array
		 */
		public static function store_role_options() {
			return array(
				'wpjup_wc_coupon_by_user_role_disabled',
				'alg_wc_coupon_by_user_role_disabled_exceptions',
				'wpjup_wc_coupon_by_user_role_invalid',
				'alg_wc_coupon_by_user_role_invalid_exceptions',
			);
		}

		/**
		 * Save the settings.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function handle_save_settings() {
			self::guard( 'save_settings' );
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce and capability checked in guard().
			update_option( 'alg_wc_cbur_two_roles', ( isset( $_POST['two_roles'] ) && 'best' === $_POST['two_roles'] ? 'best' : 'first' ) );
			$amounts = ! empty( $_POST['amounts'] );
			update_option( 'alg_wc_coupon_by_user_role_amount_section_enabled', ( $amounts ? 'yes' : 'no' ) );
			if ( $amounts ) {
				update_option( 'alg_wc_coupon_by_user_role_amount_per_coupon', 'yes' );
			}
			update_option( 'wpjup_wc_coupon_by_user_role_plugin_enabled', ( ! empty( $_POST['rules'] ) ? 'yes' : 'no' ) );
			update_option( 'wpjup_wc_coupon_by_user_role_invalid_per_coupon', ( ! empty( $_POST['coupon_rules'] ) ? 'yes' : 'no' ) );
			// phpcs:enable WordPress.Security.NonceVerification.Missing
			self::clear_switched_off_notice();
			self::back( 'settings', 'ok', __( 'Settings saved.', 'coupon-by-user-role-for-woocommerce' ) );
		}

		/**
		 * Reset the store rules.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function handle_reset() {
			self::guard( 'reset' );
			if ( empty( $_POST['confirm'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce and capability checked in guard().
				self::back( 'settings', 'warn', __( 'Tick "Yes, delete the store rules" to reset.', 'coupon-by-user-role-for-woocommerce' ) );
			}
			foreach ( array_merge( self::store_role_options(), array( 'wpjup_wc_coupon_by_user_role_invalid_message' ) ) as $option ) {
				delete_option( $option );
			}
			self::back( 'settings', 'ok', __( 'Store rules deleted. Rules and amounts on coupons were not changed.', 'coupon-by-user-role-for-woocommerce' ) );
		}

		/**
		 * Answer to "some coupons hold role data that is switched off".
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function handle_switched_off() {
			self::guard( 'switched_off' );
			$setup = (array) get_option( 'alg_wc_cbur_setup', array() );
			if ( ! empty( $_POST['turn_on'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce and capability checked in guard().
				foreach ( array_intersect( (array) ( $setup['off'] ?? array() ), array_keys( Alg_WC_Coupon_By_User_Role::per_coupon_switches() ) ) as $option ) {
					update_option( $option, 'yes' );
				}
				self::flash( 'ok', __( 'The role data saved on your coupons is on.', 'coupon-by-user-role-for-woocommerce' ) );
			}
			self::clear_switched_off_notice();
			wp_safe_redirect( self::url() );
			exit;
		}

		/**
		 * The merchant has decided about switched-off role data.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		protected static function clear_switched_off_notice() {
			$setup        = (array) get_option( 'alg_wc_cbur_setup', array() );
			$setup['off'] = array();
			update_option( 'alg_wc_cbur_setup', $setup );
		}
	}

endif;
