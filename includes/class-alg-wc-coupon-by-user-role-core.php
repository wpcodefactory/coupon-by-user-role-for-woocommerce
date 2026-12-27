<?php
/**
 * Coupon by User Role for WooCommerce - Core Class
 *
 * @version 3.0.0
 * @since   1.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Coupon_By_User_Role
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Coupon_By_User_Role_Core' ) ) :

	/**
	 * Alg_WC_Coupon_By_User_Role_Core class.
	 *
	 * @version 3.0.0
	 * @since   1.0.0
	 */
	class Alg_WC_Coupon_By_User_Role_Core {

		/**
		 * Coupon error code.
		 *
		 * @since 2.1.0
		 *
		 * @var int
		 */
		public $coupon_error_code;

		/**
		 * Order customers by coupon object, so amounts use the customer of the order and not the person editing it.
		 *
		 * @since 3.0.0
		 *
		 * @var SplObjectStorage
		 */
		protected $order_customers;

		/**
		 * Test screen: customer to act as, array( 'id' => int, 'roles' => array ), or null.
		 *
		 * @since 3.0.0
		 *
		 * @var null|array
		 */
		public $test_customer = null;

		/**
		 * Test screen: cart subtotal, or null when not given.
		 *
		 * @since 3.0.0
		 *
		 * @var null|float
		 */
		public $test_subtotal = null;

		/**
		 * Constructor.
		 *
		 * @version 3.0.0
		 * @since   1.0.0
		 */
		public function __construct() {
			$this->coupon_error_code = 10000;
			$this->order_customers   = new SplObjectStorage();

			// The customer of an order.
			add_filter( 'woocommerce_order_recalculate_coupons_coupon_object', array( $this, 'remember_order_customer' ), 1, 4 );
			add_filter( 'woocommerce_coupon_is_valid', array( $this, 'remember_discounts_customer' ), 1, 3 );

			// Amounts.
			if ( $this->amounts_on() ) {
				add_filter( 'woocommerce_coupon_get_amount', array( $this, 'amount_by_user_role' ), PHP_INT_MAX, 2 );
			}

			// Availability.
			if ( $this->availability_on() ) {
				add_filter( 'woocommerce_coupons_enabled', array( $this, 'coupons_enabled' ), PHP_INT_MAX, 1 );
				add_filter( 'woocommerce_coupon_is_valid', array( $this, 'coupon_valid' ), PHP_INT_MAX, 3 );
				add_filter( 'woocommerce_coupon_error', array( $this, 'coupon_not_valid_message' ), PHP_INT_MAX, 3 );
				if ( $this->per_coupon_rules_on() ) {
					add_filter( 'alg_wc_cbur_invalid_user_roles', array( $this, 'add_invalid_user_roles_per_coupon' ), 10, 3 );
				}
			}

			add_shortcode( 'alg_wc_cbur_translate', array( $this, 'language_shortcode' ) );
		}

		/*
		 * Switches.
		 */

		/**
		 * Whether amounts by role are used.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return bool
		 */
		public function amounts_on() {
			return (
				'yes' === get_option( 'alg_wc_coupon_by_user_role_amount_section_enabled', 'yes' ) &&
				'yes' === get_option( 'alg_wc_coupon_by_user_role_amount_per_coupon', 'no' )
			);
		}

		/**
		 * Whether any role rule (store-wide or per coupon) is used.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return bool
		 */
		public function availability_on() {
			return ( 'yes' === get_option( 'wpjup_wc_coupon_by_user_role_plugin_enabled', 'yes' ) );
		}

		/**
		 * Whether role rules saved on coupons are used.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return bool
		 */
		public function per_coupon_rules_on() {
			return ( $this->availability_on() && 'yes' === get_option( 'wpjup_wc_coupon_by_user_role_invalid_per_coupon', 'no' ) );
		}

		/*
		 * Customers.
		 */

		/**
		 * The customer behind a user ID: array( 'id' => int, 'roles' => array ). No account or no role counts as "guest".
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int $user_id User ID, 0 for guests.
		 *
		 * @return array
		 */
		public function customer( $user_id ) {
			$user  = ( $user_id ? get_userdata( $user_id ) : false );
			$roles = ( $user && ! empty( $user->roles ) ? array_values( array_map( array( $this, 'handle_guest_role' ), (array) $user->roles ) ) : array( 'guest' ) );
			return array(
				'id'    => ( $user ? (int) $user->ID : 0 ),
				'roles' => $roles,
			);
		}

		/**
		 * The customer a coupon is being used for: the order's customer, else the current user.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param null|WC_Coupon $coupon Coupon.
		 *
		 * @return array
		 */
		public function coupon_customer( $coupon = null ) {
			if ( null !== $this->test_customer ) {
				return $this->test_customer;
			}
			if ( is_object( $coupon ) && $this->order_customers->contains( $coupon ) ) {
				return $this->order_customers[ $coupon ];
			}
			$user = wp_get_current_user();
			return array(
				'id'    => (int) $user->ID,
				'roles' => array_values( $this->get_current_user_roles() ),
			);
		}

		/**
		 * Remember the customer of an order for a coupon object.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param mixed $coupon Coupon.
		 * @param mixed $order  Order.
		 */
		protected function set_order_customer( $coupon, $order ) {
			if ( is_object( $coupon ) && $order instanceof WC_Abstract_Order ) {
				$this->order_customers[ $coupon ] = $this->customer( is_callable( array( $order, 'get_customer_id' ) ) ? (int) $order->get_customer_id() : 0 );
			}
		}

		/**
		 * Order recalculation: use the order's customer.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param mixed  $coupon Coupon.
		 * @param string $code   Coupon code.
		 * @param mixed  $item   Order item.
		 * @param mixed  $order  Order.
		 *
		 * @return mixed
		 */
		public function remember_order_customer( $coupon, $code = '', $item = null, $order = null ) {
			$this->set_order_customer( $coupon, $order );
			return $coupon;
		}

		/**
		 * Coupon applied to an order: use the order's customer.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param bool      $valid     Valid.
		 * @param WC_Coupon $coupon    Coupon.
		 * @param mixed     $discounts WC_Discounts.
		 *
		 * @return bool
		 */
		public function remember_discounts_customer( $valid, $coupon, $discounts = null ) {
			if ( is_object( $discounts ) && is_callable( array( $discounts, 'get_object' ) ) ) {
				$this->set_order_customer( $coupon, $discounts->get_object() );
			}
			return $valid;
		}

		/**
		 * Whether this request is shop staff at work (admin screens, order editing, the store management API) or a
		 * scheduled job, and not a shopper. The person's own role does not count there.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return bool
		 */
		public function is_staff_request() {
			$staff = false;
			if ( wp_doing_ajax() ) {
				$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reads the action name only.
				$staff  = (
					in_array(
						$action,
						array(
							'woocommerce_add_coupon_discount',
							'woocommerce_remove_order_coupon',
							'woocommerce_add_order_item',
							'woocommerce_add_order_fee',
							'woocommerce_add_order_shipping',
							'woocommerce_add_order_tax',
							'woocommerce_remove_order_item',
							'woocommerce_remove_order_tax',
							'woocommerce_calc_line_taxes',
							'woocommerce_save_order_items',
							'woocommerce_load_order_items',
						),
						true
					) &&
					current_user_can( 'edit_shop_orders' )
				);
			} elseif ( is_admin() || wp_doing_cron() ) {
				$staff = true;
			} elseif ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
				$uri   = isset( $_SERVER['REQUEST_URI'] ) ? rawurldecode( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) ) : '';
				$staff = (bool) preg_match( '#/wc(-admin|-analytics)?/v\d#', $uri . ( isset( $_GET['rest_route'] ) ? sanitize_text_field( wp_unslash( $_GET['rest_route'] ) ) : '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reads the route only.
			}
			return (bool) apply_filters( 'alg_wc_cbur_is_staff_request', $staff );
		}

		/*
		 * Amounts.
		 */

		/**
		 * A saved or typed amount as a plain number string, or null when it is not a usable amount.
		 * "12,5" is read as 12.5 in every store. Percent coupons go up to 100.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param mixed  $value Raw value.
		 * @param string $type  Discount type of the coupon.
		 *
		 * @return null|string
		 */
		public static function clean_amount( $value, $type = '' ) {
			if ( ! is_scalar( $value ) ) {
				return null;
			}
			$value = trim( str_replace( array( '%', html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ), ' ', "\xc2\xa0" ), '', (string) $value ) );
			if ( '' === $value ) {
				return null;
			}
			if ( preg_match( '/^\d+,\d{1,2}$/', $value ) ) {
				$value = str_replace( ',', '.', $value );
			} elseif ( ! preg_match( '/^\d*\.?\d+$/', $value ) ) {
				if ( ! preg_match( '/^\d[\d.,\x27]*$/', $value ) ) {
					return null;
				}
				$thousand = wc_get_price_thousand_separator();
				$value    = ( '' !== $thousand ? str_replace( $thousand, '', $value ) : $value );
				$value    = str_replace( wc_get_price_decimal_separator(), '.', $value );
			}
			if ( ! is_numeric( $value ) || (float) $value < 0 ) {
				return null;
			}
			if ( 'percent' === $type && (float) $value > 100 ) {
				$value = '100';
			}
			return (string) $value;
		}

		/**
		 * The amount a customer gets from a coupon's role amounts, or null when no role amount applies.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param WC_Coupon $coupon   Coupon.
		 * @param array     $customer Customer.
		 *
		 * @return null|array array( 'amount' => string, 'role' => string ).
		 */
		public function role_amount( $coupon, $customer ) {
			$found = null;
			$data  = ( $coupon->get_id() ? get_post_meta( $coupon->get_id(), '_alg_wc_coupon_by_user_role_amount', true ) : '' );
			if ( ! empty( $data ) && is_array( $data ) ) {
				$best = ( 'best' === get_option( 'alg_wc_cbur_two_roles', 'first' ) );
				$roles = (array) apply_filters( 'alg_wc_cbur_amount_roles', $customer['roles'], $coupon, $customer );
				foreach ( $roles as $role ) {
					if ( ! isset( $data[ $role ] ) || '' === $data[ $role ] ) {
						continue;
					}
					$amount = self::clean_amount( $data[ $role ], $coupon->get_discount_type() );
					if ( null === $amount || ( $found && (float) $amount <= (float) $found['amount'] ) ) {
						continue;
					}
					$found = array(
						'amount' => $amount,
						'role'   => $role,
					);
					if ( ! $best ) {
						break;
					}
				}
			}

			/**
			 * The role amount of a coupon for a customer (Pro adds named customers here).
			 *
			 * @since 3.0.0
			 */
			return apply_filters( 'alg_wc_cbur_role_amount', $found, $coupon, $customer );
		}

		/**
		 * Amount by user role.
		 *
		 * @version 3.0.0
		 * @since   2.0.0
		 *
		 * @param float  $amount The coupon amount.
		 * @param object $coupon The coupon object.
		 *
		 * @return float The modified coupon amount.
		 */
		public function amount_by_user_role( $amount, $coupon ) {
			if ( null === $this->test_customer && ! $this->order_customers->contains( $coupon ) && $this->is_staff_request() ) {
				return $amount; // Coupon list, reports, API: the coupon's own amount.
			}
			$found = $this->role_amount( $coupon, $this->coupon_customer( $coupon ) );
			return ( $found ? $found['amount'] : $amount );
		}

		/**
		 * An amount with its percent sign or currency.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param mixed  $amount Amount.
		 * @param string $type   Discount type.
		 *
		 * @return string Plain text.
		 */
		public static function format_amount( $amount, $type ) {
			if ( 'percent' === $type ) {
				return wc_format_localized_decimal( (string) (float) $amount ) . '%';
			}
			return html_entity_decode( wp_strip_all_tags( wc_price( (float) $amount ) ), ENT_QUOTES, 'UTF-8' );
		}

		/*
		 * Languages.
		 */

		/**
		 * Language shortcode.
		 *
		 * @version 2.3.0
		 * @since   1.1.0
		 *
		 * @param array  $atts    The shortcode attributes.
		 * @param string $content The content between the shortcode tags.
		 *
		 * @return string The translated content based on the current language.
		 */
		public function language_shortcode( $atts, $content = '' ) {
			// E.g.: `[alg_wc_cbur_translate lang="DE" lang_text="Message for DE" not_lang_text="Message for other languages"]`.
			if (
				isset( $atts['lang_text'], $atts['not_lang_text'] ) &&
				! empty( $atts['lang'] )
			) {
				return (
					(
						! defined( 'ICL_LANGUAGE_CODE' ) ||
						! in_array(
							strtolower( ICL_LANGUAGE_CODE ),
							array_map( 'trim', explode( ',', strtolower( $atts['lang'] ) ) ),
							true
						)
					) ?
					wp_kses_post( $atts['not_lang_text'] ) :
					wp_kses_post( $atts['lang_text'] )
				);
			}

			// E.g.: `[alg_wc_cbur_translate lang="DE"]Message for DE[/alg_wc_cbur_translate][alg_wc_cbur_translate lang="NL"]Message for NL[/alg_wc_cbur_translate][alg_wc_cbur_translate not_lang="DE,NL"]Message for other languages[/alg_wc_cbur_translate]`.
			return (
				(
					(
						! empty( $atts['lang'] ) &&
						(
							! defined( 'ICL_LANGUAGE_CODE' ) ||
							! in_array(
								strtolower( ICL_LANGUAGE_CODE ),
								array_map( 'trim', explode( ',', strtolower( $atts['lang'] ) ) ),
								true
							)
						)
					) ||
					(
						! empty( $atts['not_lang'] ) &&
						(
							defined( 'ICL_LANGUAGE_CODE' ) &&
							in_array(
								strtolower( ICL_LANGUAGE_CODE ),
								array_map( 'trim', explode( ',', strtolower( $atts['not_lang'] ) ) ),
								true
							)
						)
					)
				) ?
				'' :
				wp_kses_post( $content )
			);
		}

		/**
		 * Is current user role.
		 *
		 * @version 3.0.0
		 * @since   1.3.0
		 *
		 * @param array $roles_to_check The user roles to check.
		 * @param array $exceptions     The user roles to exclude.
		 *
		 * @return bool True if the current user has one of the roles to check and none of the exceptions, false otherwise.
		 */
		public function is_current_user_role( $roles_to_check, $exceptions = array() ) {
			return $this->has_role( $this->get_current_user_roles(), $roles_to_check, $exceptions );
		}

		/**
		 * Whether a customer's roles match a list and none of its exceptions.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $roles      Customer's roles.
		 * @param mixed $list       Roles to match.
		 * @param mixed $exceptions Exception roles.
		 *
		 * @return bool
		 */
		public function has_role( $roles, $list, $exceptions = array() ) {
			return ( array() !== array_intersect( $roles, self::role_list( $list ) ) && array() === array_intersect( $roles, self::role_list( $exceptions ) ) );
		}

		/**
		 * A saved list of roles as a clean array ('' and other empty values are no roles).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param mixed $roles_list Saved value.
		 *
		 * @return array
		 */
		public static function role_list( $roles_list ) {
			return ( is_array( $roles_list ) ? array_values( array_filter( array_map( 'strval', array_filter( $roles_list, 'is_scalar' ) ), 'strlen' ) ) : array() );
		}

		/**
		 * Get current user roles.
		 *
		 * @version 1.3.0
		 * @since   1.0.0
		 */
		public function get_current_user_roles() {
			$user = wp_get_current_user();
			return (
				! empty( $user->roles ) && is_array( $user->roles ) ?
				array_map( array( $this, 'handle_guest_role' ), $user->roles ) :
				array( 'guest' )
			);
		}

		/**
		 * Handle guest role.
		 *
		 * @version 2.3.0
		 * @since   1.1.0
		 *
		 * @param string $role The user role to handle.
		 *
		 * @return string The user role or 'guest' if the role is empty.
		 */
		public function handle_guest_role( $role ) {
			return ( '' !== (string) $role ? $role : 'guest' );
		}

		/**
		 * Get user roles options: every role of the site, whoever is looking. Roles that are saved on a coupon but no
		 * longer exist can be passed in, so they stay visible and are not lost on save.
		 *
		 * @version 3.0.0
		 * @since   1.0.0
		 *
		 * @param array $saved Saved role keys.
		 *
		 * @return array role => name.
		 */
		public function get_user_roles_options( $saved = array() ) {
			$roles = array( 'guest' => __( 'Guest (not logged in)', 'coupon-by-user-role-for-woocommerce' ) );
			foreach ( wp_roles()->roles as $key => $role ) {
				$roles[ $key ] = translate_user_role( $role['name'] );
			}
			foreach ( self::role_list( $saved ) as $key ) {
				if ( ! isset( $roles[ $key ] ) ) {
					/* translators: %s: role key. */
					$roles[ $key ] = sprintf( __( '%s (deleted role)', 'coupon-by-user-role-for-woocommerce' ), $key );
				}
			}

			/**
			 * Roles offered on the plugin's screens.
			 *
			 * @since 3.0.0
			 */
			return (array) apply_filters( 'alg_wc_cbur_user_roles', $roles );
		}

		/*
		 * Availability.
		 */

		/**
		 * Whether coupons are switched off for a customer (the coupon box is hidden).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $customer Customer.
		 *
		 * @return bool
		 */
		public function is_disabled_for( $customer ) {
			$roles = apply_filters( 'alg_wc_cbur_disabled_user_roles', self::role_list( get_option( 'wpjup_wc_coupon_by_user_role_disabled', array() ) ) );
			return $this->has_role( $customer['roles'], $roles, get_option( 'alg_wc_coupon_by_user_role_disabled_exceptions', array() ) );
		}

		/**
		 * Coupons enabled.
		 *
		 * @version 3.0.0
		 * @since   1.0.0
		 *
		 * @param bool $is_enabled Whether coupons are enabled.
		 *
		 * @return bool Whether coupons are enabled for the current user role.
		 */
		public function coupons_enabled( $is_enabled ) {
			if ( ! $is_enabled || $this->is_staff_request() ) {
				return $is_enabled;
			}
			return ( $this->is_disabled_for( $this->coupon_customer() ) ? false : $is_enabled );
		}

		/**
		 * Add invalid user roles per coupon.
		 *
		 * @version 3.0.0
		 * @since   1.3.0
		 *
		 * @param array     $invalid_user_roles Array of invalid user roles for the coupon.
		 * @param WC_Coupon $coupon             The coupon object.
		 * @param string    $type               Type of invalid user roles (default: '').
		 *
		 * @return array Modified array of invalid user roles.
		 */
		public function add_invalid_user_roles_per_coupon( $invalid_user_roles, $coupon, $type = '' ) {
			$key = ( '' === $type ? '_wpjup_wc_coupon_by_user_role_invalid' : '_alg_wc_coupon_by_user_role_invalid_exceptions' );
			return array_merge( self::role_list( $invalid_user_roles ), self::role_list( get_post_meta( $coupon->get_id(), $key, true ) ) );
		}

		/**
		 * Whether a coupon's own "Not these roles" refuses a customer. Only the coupon's own exceptions lift it, not the
		 * exceptions of the store rules.
		 *
		 * @version x.x.x
		 * @since   x.x.x
		 *
		 * @param WC_Coupon $coupon   Coupon.
		 * @param array     $customer Customer.
		 * @param array     $invalid  Blocked roles after the `alg_wc_cbur_invalid_user_roles` filter.
		 *
		 * @return bool
		 */
		protected function is_blocked_by_coupon( $coupon, $customer, $invalid ) {
			return (
				$this->per_coupon_rules_on() &&
				$this->has_role(
					$customer['roles'],
					array_intersect( $this->add_invalid_user_roles_per_coupon( array(), $coupon ), self::role_list( $invalid ) ),
					$this->add_invalid_user_roles_per_coupon( array(), $coupon, 'exceptions' )
				)
			);
		}

		/**
		 * Check the role rules of a coupon for a customer.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param WC_Coupon $coupon    Coupon.
		 * @param array     $customer  Customer.
		 * @param mixed     $discounts WC_Discounts, or null on the plugin's own screens.
		 *
		 * @return array array( 'ok' => bool, 'reason' => string, 'message' => string (empty: the store's own message) ).
		 */
		public function check( $coupon, $customer, $discounts = null ) {
			$result = array(
				'ok'      => true,
				'reason'  => '',
				'message' => '',
			);
			if ( $this->availability_on() ) {
				$invalid    = apply_filters( 'alg_wc_cbur_invalid_user_roles', self::role_list( get_option( 'wpjup_wc_coupon_by_user_role_invalid', array() ) ), $coupon );
				$exceptions = apply_filters( 'alg_wc_cbur_invalid_user_roles', self::role_list( get_option( 'alg_wc_coupon_by_user_role_invalid_exceptions', array() ) ), $coupon, 'exceptions' );
				$allowed    = ( $this->per_coupon_rules_on() ? self::role_list( get_post_meta( $coupon->get_id(), '_alg_wc_cbur_allowed_roles', true ) ) : array() );
				if ( $this->is_disabled_for( $customer ) && ! $this->order_customers->contains( $coupon ) ) { // Staff may still add a coupon to an order.
					$result['reason'] = 'disabled';
				} elseif ( $this->has_role( $customer['roles'], $invalid, $exceptions ) || $this->is_blocked_by_coupon( $coupon, $customer, $invalid ) ) {
					$result['reason'] = 'blocked';
				} elseif ( $allowed && ! $this->has_role( $customer['roles'], $allowed ) ) {
					$result['reason'] = 'not_allowed';
				}
				$result['ok'] = ( '' === $result['reason'] );
			}

			/**
			 * Result of the role rules (Pro adds named customers, minimum spend, uses and dates here).
			 *
			 * @since 3.0.0
			 */
			return apply_filters( 'alg_wc_cbur_check', $result, $coupon, $customer, $discounts );
		}

		/**
		 * Coupon valid.
		 *
		 * @version 3.0.0
		 * @since   1.0.0
		 *
		 * @param bool      $valid     Whether the coupon is valid.
		 * @param WC_Coupon $coupon    The coupon object.
		 * @param mixed     $discounts WC_Discounts.
		 *
		 * @return bool Whether the coupon is valid.
		 *
		 * @throws \Exception If the coupon is not valid for the current user's role.
		 */
		public function coupon_valid( $valid, $coupon, $discounts = null ) {
			$result = $this->check( $coupon, $this->coupon_customer( $coupon ), $discounts );
			if ( ! $result['ok'] ) {
				if ( '' !== $result['message'] ) {
					throw new \Exception( wp_kses_post( $result['message'] ), (int) $this->coupon_error_code + 1 );
				}
				throw new \Exception( wp_kses_post( $this->get_coupon_not_valid_message( $coupon ) ), (int) $this->coupon_error_code );
			}
			return $valid;
		}

		/**
		 * Coupon not valid message.
		 *
		 * @version 3.0.0
		 * @since   1.0.0
		 *
		 * @param string    $message The original message.
		 * @param string    $code    The error code.
		 * @param WC_Coupon $coupon  The coupon object.
		 *
		 * @return string Modified message.
		 */
		public function coupon_not_valid_message( $message, $code, $coupon ) {
			return ( (int) $this->coupon_error_code === (int) $code && is_object( $coupon ) ? $this->get_coupon_not_valid_message( $coupon ) : $message );
		}

		/**
		 * Get coupon not valid message: the coupon's own message, else the store's message.
		 *
		 * @version 3.0.0
		 * @since   1.3.0
		 *
		 * @param WC_Coupon $coupon The coupon object.
		 *
		 * @return string The "coupon not valid" message.
		 */
		public function get_coupon_not_valid_message( $coupon ) {
			$template = ( $this->per_coupon_rules_on() ? (string) get_post_meta( $coupon->get_id(), '_alg_wc_cbur_message', true ) : '' );
			if ( '' === $template ) {
				$template = get_option(
					'wpjup_wc_coupon_by_user_role_invalid_message',
					__( 'Coupon is not valid for your user role.', 'coupon-by-user-role-for-woocommerce' )
				);
			}

			$placeholders = array(
				'%coupon_code%'   => $coupon->get_code(),
				'%coupon_amount%' => $coupon->get_amount(),
				'%discount%'      => self::format_amount( $coupon->get_amount(), $coupon->get_discount_type() ),
			);

			return do_shortcode( str_replace( array_keys( $placeholders ), $placeholders, $template ) );
		}
	}

endif;

return new Alg_WC_Coupon_By_User_Role_Core();
