<?php
/**
 * Coupon by User Role for WooCommerce - Admin: fields on the coupon edit screen and the coupon list
 *
 * Amounts are in WooCommerce's General tab, role rules in its Usage restriction tab. Field names, nonces and meta keys
 * are the same as in 2.x.
 *
 * @version 3.0.0
 * @since   3.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Coupon_By_User_Role\Admin
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_CBUR_Coupon_Fields' ) ) :

	/**
	 * Alg_WC_CBUR_Coupon_Fields class.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	class Alg_WC_CBUR_Coupon_Fields {

		/**
		 * Nonce field prefix.
		 */
		const NONCE = '_wpnonce_alg_wc_coupon_by_user_role_';

		/**
		 * Constructor.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function __construct() {
			add_action( 'woocommerce_coupon_options', array( $this, 'amount_fields' ), 20, 2 );
			add_action( 'woocommerce_coupon_options_usage_restriction', array( $this, 'rule_fields' ), 20, 2 );
			add_action( 'woocommerce_coupon_options_save', array( $this, 'save' ), 10, 2 );
			add_filter( 'manage_edit-shop_coupon_columns', array( $this, 'list_column' ), 20 );
			add_action( 'manage_shop_coupon_posts_custom_column', array( $this, 'list_cell' ), 10, 2 );
		}

		/**
		 * Note shown when saved role data is switched off.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param bool $on Whether it is on.
		 */
		protected function off_note( $on ) {
			if ( ! $on ) {
				echo '<p class="cbur-note">' . esc_html__( 'These fields are switched off for the whole store, so they change nothing in the cart.', 'coupon-by-user-role-for-woocommerce' ) .
					' <a href="' . esc_url( Alg_WC_CBUR_Admin::url( array( 'tab' => 'settings' ) ) ) . '">' . esc_html__( 'Open settings', 'coupon-by-user-role-for-woocommerce' ) . '</a></p>';
			}
		}

		/**
		 * General tab: one amount per role.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int       $coupon_id Coupon ID.
		 * @param WC_Coupon $coupon    Coupon.
		 */
		public function amount_fields( $coupon_id, $coupon ) {
			$core  = alg_wc_coupon_by_user_role()->core;
			$saved = get_post_meta( $coupon_id, '_alg_wc_coupon_by_user_role_amount', true );
			$saved = ( is_array( $saved ) ? $saved : array() );
			$extra = array_keys( array_filter( $saved, 'strlen' ) );

			echo '<div class="options_group"><div class="cbur-roles">';
			echo '<h4>' . esc_html__( 'Amount by user role', 'coupon-by-user-role-for-woocommerce' ) . '</h4>';
			echo '<p class="cbur-help">' . esc_html__( 'Give a role its own amount with the same coupon code. Leave a role empty to give it the coupon amount above. 0 means no discount.', 'coupon-by-user-role-for-woocommerce' ) . '</p>';
			$this->off_note( $core->amounts_on() );
			foreach ( $core->get_user_roles_options( $extra ) as $role => $name ) {
				$value = ( isset( $saved[ $role ] ) && is_scalar( $saved[ $role ] ) ? (string) $saved[ $role ] : '' );
				$value = ( is_numeric( $value ) ? wc_format_localized_decimal( $value ) : $value );
				echo '<div class="cbur-row"><span class="cbur-role">' . esc_html( $name ) . '</span>';
				echo '<label><span>' . esc_html__( 'Amount', 'coupon-by-user-role-for-woocommerce' ) . '</span><input type="text" inputmode="decimal" name="alg_wc_coupon_by_user_role_amount[' . esc_attr( $role ) . ']" value="' . esc_attr( $value ) . '" aria-label="' .
					/* translators: %s: role name. */
					esc_attr( sprintf( __( 'Amount for %s', 'coupon-by-user-role-for-woocommerce' ), $name ) ) . '"></label>';

				/**
				 * More fields of a role row.
				 *
				 * @since 3.0.0
				 */
				do_action( 'alg_wc_cbur_coupon_role_row', $role, $name, $coupon_id );
				echo '</div>';
			}
			wp_nonce_field( 'save_options', self::NONCE . 'alg_wc_coupon_by_user_role_amounts', false );
			echo '</div>';

			/**
			 * More fields under the role amounts.
			 *
			 * @since 3.0.0
			 */
			do_action( 'alg_wc_cbur_coupon_amounts_after', $coupon_id );
			echo '</div>';
		}

		/**
		 * Usage restriction tab: who may use the coupon.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int $coupon_id Coupon ID.
		 */
		public function rule_fields( $coupon_id ) {
			$core = alg_wc_coupon_by_user_role()->core;
			echo '<div class="options_group"><div class="cbur-roles" style="padding-bottom:0"><h4>' . esc_html__( 'User roles', 'coupon-by-user-role-for-woocommerce' ) . '</h4>';
			$this->off_note( $core->per_coupon_rules_on() );
			echo '</div>';
			self::roles_field(
				'alg_wc_cbur_allowed_roles',
				__( 'Only these roles', 'coupon-by-user-role-for-woocommerce' ),
				get_post_meta( $coupon_id, '_alg_wc_cbur_allowed_roles', true ),
				__( 'Any role', 'coupon-by-user-role-for-woocommerce' ),
				__( 'Only customers with one of these roles can use this coupon. Best choice for private coupons: visitors who are not logged in cannot use it.', 'coupon-by-user-role-for-woocommerce' )
			);
			self::roles_field(
				'wpjup_wc_coupon_by_user_role_invalid',
				__( 'Not these roles', 'coupon-by-user-role-for-woocommerce' ),
				get_post_meta( $coupon_id, '_wpjup_wc_coupon_by_user_role_invalid', true ),
				__( 'No role', 'coupon-by-user-role-for-woocommerce' ),
				__( 'Customers with one of these roles cannot use this coupon. They could still log out and use it as a guest, so add Guest too if that matters.', 'coupon-by-user-role-for-woocommerce' )
			);
			self::roles_field(
				'alg_wc_coupon_by_user_role_invalid_exceptions',
				__( 'Except customers who also have', 'coupon-by-user-role-for-woocommerce' ),
				get_post_meta( $coupon_id, '_alg_wc_coupon_by_user_role_invalid_exceptions', true ),
				__( 'No role', 'coupon-by-user-role-for-woocommerce' ),
				__( 'For customers with two roles: one of these roles lifts the block above.', 'coupon-by-user-role-for-woocommerce' )
			);
			woocommerce_wp_textarea_input(
				array(
					'id'          => 'alg_wc_cbur_message',
					'label'       => __( 'Message when refused', 'coupon-by-user-role-for-woocommerce' ),
					'value'       => (string) get_post_meta( $coupon_id, '_alg_wc_cbur_message', true ),
					'placeholder' => __( 'Empty: the message from Store rules', 'coupon-by-user-role-for-woocommerce' ),
					'description' => __( 'Shown when a role cannot use this coupon. You can use:', 'coupon-by-user-role-for-woocommerce' ) . ' %coupon_code%, %discount%',
					'desc_tip'    => true,
				)
			);
			wp_nonce_field( 'save_options', self::NONCE . 'alg_wc_coupon_by_user_role_invalidate', false );

			/**
			 * More fields under the role rules.
			 *
			 * @since 3.0.0
			 */
			do_action( 'alg_wc_cbur_coupon_rules_after', $coupon_id );
			echo '</div>';
		}

		/**
		 * A role picker in WooCommerce's coupon panel.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $name        Field name.
		 * @param string $label       Label.
		 * @param mixed  $value       Saved roles.
		 * @param string $placeholder Placeholder.
		 * @param string $tip         Help tip.
		 */
		public static function roles_field( $name, $label, $value, $placeholder, $tip ) {
			$value = Alg_WC_Coupon_By_User_Role_Core::role_list( $value );
			echo '<p class="form-field cbur-field"><label for="' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label>';
			echo '<select id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '[]" class="wc-enhanced-select" multiple="multiple" style="width:50%" data-placeholder="' . esc_attr( $placeholder ) . '">';
			foreach ( alg_wc_coupon_by_user_role()->core->get_user_roles_options( $value ) as $role => $title ) {
				echo '<option value="' . esc_attr( $role ) . '"' . selected( in_array( (string) $role, $value, true ), true, false ) . '>' . esc_html( $title ) . '</option>';
			}
			echo '</select> ' . wc_help_tip( $tip ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wc_help_tip() escapes.
		}

		/**
		 * Whether a group of our fields was sent with a valid nonce. An expired form keeps the saved values and says so.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $group Nonce group.
		 *
		 * @return bool
		 */
		protected function was_sent( $group ) {
			if ( ! isset( $_POST[ self::NONCE . $group ] ) ) {
				return false;
			}
			if ( wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE . $group ] ) ), 'save_options' ) ) {
				return true;
			}
			self::error( __( 'The page was open for too long, so the user role fields were not changed. Please set them again.', 'coupon-by-user-role-for-woocommerce' ) );
			return false;
		}

		/**
		 * Error shown after the coupon is saved.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $text Text.
		 */
		public static function error( $text ) {
			if ( class_exists( 'WC_Admin_Meta_Boxes' ) ) {
				WC_Admin_Meta_Boxes::add_error( $text );
			}
		}

		/**
		 * Save a role list, or remove it when empty.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int    $coupon_id Coupon ID.
		 * @param string $field     Field name (meta key without the underscore).
		 */
		public static function save_roles( $coupon_id, $field ) {
			$raw   = isset( $_POST[ $field ] ) ? $_POST[ $field ] : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- Nonce checked by the caller; unslashed and sanitized in clean_roles().
			$roles = Alg_WC_CBUR_Admin::clean_roles( $raw, get_post_meta( $coupon_id, '_' . $field, true ) );
			if ( $roles ) {
				update_post_meta( $coupon_id, '_' . $field, $roles );
			} else {
				delete_post_meta( $coupon_id, '_' . $field );
			}
		}

		/**
		 * Save.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int            $coupon_id Coupon ID.
		 * @param null|WC_Coupon $coupon    Coupon.
		 */
		public function save( $coupon_id, $coupon = null ) {
			if ( ! current_user_can( 'edit_post', $coupon_id ) ) {
				return;
			}
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked in was_sent().
			if ( $this->was_sent( 'alg_wc_coupon_by_user_role_amounts' ) ) {
				$posted = isset( $_POST['alg_wc_coupon_by_user_role_amount'] ) ? (array) wc_clean( wp_unslash( $_POST['alg_wc_coupon_by_user_role_amount'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- wc_clean().
				$type   = ( $coupon ? $coupon->get_discount_type( 'edit' ) : '' );
				self::save_amounts( $coupon_id, $posted, $type );

				/**
				 * Save more fields of the General tab. The nonce and capability are checked.
				 *
				 * @since 3.0.0
				 */
				do_action( 'alg_wc_cbur_coupon_save_amounts', $coupon_id, $type );
			}
			if ( $this->was_sent( 'alg_wc_coupon_by_user_role_invalidate' ) ) {
				self::save_roles( $coupon_id, 'alg_wc_cbur_allowed_roles' );
				self::save_roles( $coupon_id, 'wpjup_wc_coupon_by_user_role_invalid' );
				self::save_roles( $coupon_id, 'alg_wc_coupon_by_user_role_invalid_exceptions' );
				$message = isset( $_POST['alg_wc_cbur_message'] ) ? trim( wp_kses_post( wp_unslash( $_POST['alg_wc_cbur_message'] ) ) ) : '';
				if ( '' === $message ) {
					delete_post_meta( $coupon_id, '_alg_wc_cbur_message' );
				} else {
					update_post_meta( $coupon_id, '_alg_wc_cbur_message', $message );
				}

				/**
				 * Save more fields of the Usage restriction tab. The nonce and capability are checked.
				 *
				 * @since 3.0.0
				 */
				do_action( 'alg_wc_cbur_coupon_save_rules', $coupon_id );
			}
			// phpcs:enable WordPress.Security.NonceVerification.Missing
		}

		/**
		 * Save role amounts. Roles that are not in the list keep their amount; values that cannot be used are not saved.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param int    $coupon_id Coupon ID.
		 * @param array  $posted    role => typed amount ('' removes it).
		 * @param string $type      Discount type.
		 *
		 * @return array Names of roles whose amount was refused.
		 */
		public static function save_amounts( $coupon_id, $posted, $type ) {
			$saved = get_post_meta( $coupon_id, '_alg_wc_coupon_by_user_role_amount', true );
			$saved = ( is_array( $saved ) ? $saved : array() );
			$names = alg_wc_coupon_by_user_role()->core->get_user_roles_options( array_keys( $saved ) );
			$bad   = array();
			foreach ( $posted as $role => $value ) {
				if ( ! isset( $names[ $role ] ) || ! is_scalar( $value ) ) {
					continue;
				}
				if ( '' === trim( (string) $value ) ) {
					unset( $saved[ $role ] );
					continue;
				}
				$amount = Alg_WC_Coupon_By_User_Role_Core::clean_amount( $value );
				if ( null === $amount || ( 'percent' === $type && (float) $amount > 100 ) ) {
					$bad[] = $names[ $role ];
					continue;
				}
				$saved[ $role ] = $amount;
			}
			if ( array_filter( $saved, 'strlen' ) ) {
				update_post_meta( $coupon_id, '_alg_wc_coupon_by_user_role_amount', $saved );
			} else {
				delete_post_meta( $coupon_id, '_alg_wc_coupon_by_user_role_amount' );
			}
			if ( $bad ) {
				self::error(
					sprintf(
						/* translators: %s: role names. */
						__( 'Amount not saved for: %s. Use a number from 0, for example 12.5, and not more than 100 for a percentage.', 'coupon-by-user-role-for-woocommerce' ),
						implode( ', ', $bad )
					)
				);
			}
			return $bad;
		}

		/**
		 * Coupon list: "User roles" column before the usage column.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $columns Columns.
		 *
		 * @return array
		 */
		public function list_column( $columns ) {
			$out = array();
			foreach ( $columns as $key => $title ) {
				if ( 'usage' === $key ) {
					$out['alg_wc_cbur'] = __( 'User roles', 'coupon-by-user-role-for-woocommerce' );
				}
				$out[ $key ] = $title;
			}
			if ( ! isset( $out['alg_wc_cbur'] ) ) {
				$out['alg_wc_cbur'] = __( 'User roles', 'coupon-by-user-role-for-woocommerce' );
			}
			return $out;
		}

		/**
		 * Coupon list: cell.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $column    Column.
		 * @param int    $coupon_id Coupon ID.
		 */
		public function list_cell( $column, $coupon_id ) {
			if ( 'alg_wc_cbur' !== $column ) {
				return;
			}
			$lines = self::summary( new WC_Coupon( $coupon_id ) );
			echo ( $lines ? wp_kses( implode( '<br>', array_map( 'esc_html', $lines ) ), array( 'br' => array() ) ) : '-' );
		}

		/**
		 * Role rules of a coupon in words.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param WC_Coupon $coupon Coupon.
		 *
		 * @return array Lines of plain text.
		 */
		public static function summary( $coupon ) {
			$core    = alg_wc_coupon_by_user_role()->core;
			$id      = $coupon->get_id();
			$amounts = get_post_meta( $id, '_alg_wc_coupon_by_user_role_amount', true );
			$amounts = ( is_array( $amounts ) && $core->amounts_on() ? $amounts : array() );
			$lists   = array(
				/* translators: %s: role names. */
				'_alg_wc_cbur_allowed_roles'            => __( 'Only: %s', 'coupon-by-user-role-for-woocommerce' ),
				/* translators: %s: role names. */
				'_wpjup_wc_coupon_by_user_role_invalid' => __( 'Not: %s', 'coupon-by-user-role-for-woocommerce' ),
			);
			$lines   = array();
			$parts   = array();
			$names   = $core->get_user_roles_options( array_keys( $amounts ) );
			foreach ( $amounts as $role => $amount ) {
				$amount = Alg_WC_Coupon_By_User_Role_Core::clean_amount( $amount, $coupon->get_discount_type() );
				if ( null !== $amount && isset( $names[ $role ] ) ) {
					$parts[] = $names[ $role ] . ' ' . Alg_WC_Coupon_By_User_Role_Core::format_amount( $amount, $coupon->get_discount_type() );
				}
			}
			if ( $parts ) {
				$lines[] = implode( ', ', $parts );
			}
			if ( $core->per_coupon_rules_on() ) {
				foreach ( $lists as $key => $text ) {
					$roles = Alg_WC_Coupon_By_User_Role_Core::role_list( get_post_meta( $id, $key, true ) );
					if ( $roles ) {
						$lines[] = sprintf( $text, implode( ', ', array_intersect_key( $core->get_user_roles_options( $roles ), array_flip( $roles ) ) ) );
					}
				}
			}

			/**
			 * Role rules of a coupon in words.
			 *
			 * @since 3.0.0
			 */
			return (array) apply_filters( 'alg_wc_cbur_coupon_summary', $lines, $coupon );
		}
	}

endif;
