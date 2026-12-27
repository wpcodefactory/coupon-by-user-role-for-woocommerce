<?php
/**
 * Coupon by User Role for WooCommerce - Admin screens
 *
 * @version 3.0.0
 * @since   3.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Coupon_By_User_Role\Admin
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_CBUR_Screens' ) ) :

	/**
	 * Alg_WC_CBUR_Screens class.
	 *
	 * @version 3.0.0
	 * @since   3.0.0
	 */
	class Alg_WC_CBUR_Screens {

		/**
		 * Coupons per page.
		 */
		const PER_PAGE = 20;

		/**
		 * A GET value.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $key     Key.
		 * @param string $default Default.
		 *
		 * @return string
		 */
		public static function get( $key, $default = '' ) {
			return isset( $_GET[ $key ] ) && is_scalar( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : $default; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen state.
		}

		/**
		 * Tabs.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @return array
		 */
		public function tabs() {
			return array(
				'coupons'   => __( 'Coupons', 'coupon-by-user-role-for-woocommerce' ),
				'store'     => __( 'Store rules', 'coupon-by-user-role-for-woocommerce' ),
				'automatic' => __( 'Automatic discounts', 'coupon-by-user-role-for-woocommerce' ),
				'test'      => __( 'Test', 'coupon-by-user-role-for-woocommerce' ),
				'report'    => __( 'Report', 'coupon-by-user-role-for-woocommerce' ),
				'settings'  => __( 'Settings', 'coupon-by-user-role-for-woocommerce' ),
			);
		}

		/**
		 * Render the screen.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		public function render() {
			if ( ! current_user_can( Alg_WC_CBUR_Admin::cap() ) ) {
				wp_die( esc_html__( 'You cannot change coupon rules.', 'coupon-by-user-role-for-woocommerce' ) );
			}
			$tab = sanitize_key( self::get( 'tab', 'coupons' ) );
			$tab = ( isset( $this->tabs()[ $tab ] ) ? $tab : 'coupons' );

			$this->header( $tab );
			echo '<div class="wrap wpf-cbur"><hr class="wp-header-end">';
			$flash = Alg_WC_CBUR_Admin::take_flash();
			if ( $flash ) {
				self::banner( $flash['type'], esc_html( $flash['text'] ) );
			}
			if ( ! wc_coupons_enabled() ) {
				self::banner( 'warn', esc_html__( 'Coupons are switched off in WooCommerce > Settings > General, so no coupon or discount on this screen works in your shop.', 'coupon-by-user-role-for-woocommerce' ) );
			}
			$free = Alg_WC_CBUR_Admin::is_free();
			echo '<div class="wpf-cbur-layout' . ( $free ? ' has-pro-box' : '' ) . '"><main>';
			if ( has_action( 'alg_wc_cbur_tab_' . $tab ) ) {
				/**
				 * Render a tab.
				 *
				 * @since 3.0.0
				 */
				do_action( 'alg_wc_cbur_tab_' . $tab );
			} else {
				$method = 'view_' . $tab;
				$this->$method();
			}
			echo '</main>';
			if ( $free ) {
				self::pro_box();
			}
			echo '</div></div>';
		}

		/**
		 * White bar at the top of the page: logo, name, version, links and tabs.
		 *
		 * @version 3.1.0
		 * @since   3.1.0
		 *
		 * @param string $tab Open tab.
		 */
		protected function header( $tab ) {
			$name = ( Alg_WC_CBUR_Admin::is_free() ? __( 'Coupons by User Role', 'coupon-by-user-role-for-woocommerce' ) : __( 'Coupons by User Role Pro', 'coupon-by-user-role-for-woocommerce' ) );
			echo '<div class="wpf-cbur-header"><div class="wpf-cbur-header__top">';
			echo '<img src="' . esc_url( alg_wc_coupon_by_user_role()->plugin_url() . '/assets/icon.svg' ) . '" width="40" height="40" alt="">';
			/* translators: %s: version number. */
			echo '<div class="wpf-cbur-header__name"><a href="' . esc_url( Alg_WC_CBUR_Admin::url() ) . '">' . esc_html( $name ) . '</a><span>' . esc_html( sprintf( __( 'Version %s', 'coupon-by-user-role-for-woocommerce' ), ALG_WC_COUPON_BY_USER_ROLE_VERSION ) ) . '</span></div>';
			echo '<div class="wpf-cbur-header__links">' . Alg_WC_CBUR_AI::pill(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in pill().
			echo '<a target="_blank" rel="noopener" href="' . esc_url( Alg_WC_CBUR_Admin::DOCS_URL ) . '">' . esc_html__( 'Documentation', 'coupon-by-user-role-for-woocommerce' ) . '</a>';
			echo '<a target="_blank" rel="noopener" href="' . esc_url( Alg_WC_CBUR_Admin::SUPPORT_URL ) . '">' . esc_html__( 'Support', 'coupon-by-user-role-for-woocommerce' ) . '</a></div></div>';
			echo '<nav class="wpf-cbur-header__tabs" aria-label="' . esc_attr__( 'Coupons by User Role sections', 'coupon-by-user-role-for-woocommerce' ) . '">';
			foreach ( $this->tabs() as $key => $label ) {
				printf(
					'<a href="%s"%s>%s</a>',
					esc_url( Alg_WC_CBUR_Admin::url( array( 'tab' => $key ) ) ),
					( $key === $tab ? ' class="current" aria-current="page"' : '' ),
					esc_html( $label )
				);
			}
			echo '</nav></div>';
		}

		/**
		 * Banner.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $type ok, info, warn or bad.
		 * @param string $html HTML.
		 */
		public static function banner( $type, $html ) {
			$notices = array(
				'ok'   => 'success',
				'warn' => 'warning',
				'bad'  => 'error',
			);
			echo '<div class="notice notice-' . esc_attr( $notices[ $type ] ?? 'info' ) . ' inline wpf-cbur-banner" role="' . ( 'bad' === $type ? 'alert' : 'status' ) . '"><p>' . wp_kses_post( $html ) . '</p></div>';
		}

		/**
		 * Page head.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $title Title.
		 * @param string $lead  Lead.
		 */
		public static function head( $title, $lead ) {
			echo '<div class="wpf-cbur-head"><h1>' . esc_html( $title ) . '</h1><p>' . esc_html( $lead ) . '</p></div>';
		}

		/**
		 * Start a form that posts to one of our actions.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $action Action without prefix.
		 * @param string $class  Class.
		 * @param bool   $file   Whether it uploads a file.
		 */
		public static function form_open( $action, $class = '', $file = false ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="' . esc_attr( $class ) . '"' . ( $file ? ' enctype="multipart/form-data"' : '' ) . '>';
			echo '<input type="hidden" name="action" value="alg_wc_cbur_' . esc_attr( $action ) . '">';
			wp_nonce_field( 'alg_wc_cbur_' . $action );
		}

		/**
		 * HTML attributes from an array.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param array $attrs Attributes.
		 *
		 * @return string Escaped.
		 */
		public static function attrs( $attrs ) {
			$out = '';
			foreach ( $attrs as $key => $value ) {
				$out .= ' ' . esc_attr( $key ) . '="' . esc_attr( $value ) . '"';
			}
			return $out;
		}

		/**
		 * Switch.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $name  Field name.
		 * @param bool   $on    State.
		 * @param string $label Accessible label.
		 * @param array  $attrs Extra attributes.
		 */
		public static function toggle( $name, $on, $label, $attrs = array() ) {
			echo '<input type="checkbox" class="wpf-cbur-switch" name="' . esc_attr( $name ) . '" value="1"' . checked( $on, true, false ) . self::attrs( $attrs ) . ' aria-label="' . esc_attr( $label ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attrs() escapes.
		}

		/**
		 * Role picker.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $name  Field name.
		 * @param string $label Label.
		 * @param mixed  $value Saved roles.
		 * @param string $help  Help text.
		 * @param array  $attrs Extra attributes.
		 */
		public static function roles_field( $name, $label, $value, $help = '', $attrs = array() ) {
			$value = Alg_WC_Coupon_By_User_Role_Core::role_list( $value );
			$id    = 'cbur-' . substr( md5( $name ), 0, 8 );
			echo '<div class="wpf-cbur-field"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
			echo '<select multiple="multiple" class="wc-enhanced-select" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '[]" data-placeholder="' . esc_attr__( 'Choose roles', 'coupon-by-user-role-for-woocommerce' ) . '"' . self::attrs( $attrs ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attrs() escapes.
			foreach ( alg_wc_coupon_by_user_role()->core->get_user_roles_options( $value ) as $role => $title ) {
				echo '<option value="' . esc_attr( $role ) . '"' . selected( in_array( (string) $role, $value, true ), true, false ) . '>' . esc_html( $title ) . '</option>';
			}
			echo '</select>' . ( $help ? '<span class="help">' . esc_html( $help ) . '</span>' : '' ) . '</div>';
		}

		/**
		 * Save button.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $label Label.
		 * @param array  $attrs Extra attributes.
		 */
		public static function save_bar( $label, $attrs = array() ) {
			echo '<div class="wpf-cbur-actions wpf-cbur-save"><button type="submit" class="button button-primary"' . self::attrs( $attrs ) . '>' . esc_html( $label ) . '</button></div></form>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attrs() escapes.
		}

		/**
		 * Head of a card that is only in Pro: badge and "Unlock with Pro" button.
		 *
		 * @version 3.1.0
		 * @since   3.1.0
		 *
		 * @param string $title Title.
		 */
		public static function pro_head( $title ) {
			echo '<div class="wpf-cbur-card-head"><div><h2>' . esc_html( $title ) . ' <a class="wpf-cbur-pro-badge" target="_blank" rel="noopener" href="' . esc_url( Alg_WC_CBUR_Admin::PRO_URL ) . '">' . esc_html__( 'Pro', 'coupon-by-user-role-for-woocommerce' ) . '</a></h2></div>';
			echo '<a class="button button-primary" target="_blank" rel="noopener" href="' . esc_url( Alg_WC_CBUR_Admin::PRO_URL ) . '">' . esc_html__( 'Unlock with Pro', 'coupon-by-user-role-for-woocommerce' ) . '</a></div>';
		}

		/**
		 * "Do more with Pro" box of the free plugin.
		 *
		 * @version 3.1.0
		 * @since   3.1.0
		 */
		public static function pro_box() {
			echo '<aside class="wpf-cbur-card wpf-cbur-pro-box"><h2>' . esc_html__( 'Do more with Pro', 'coupon-by-user-role-for-woocommerce' ) . '</h2><ul>';
			foreach ( array(
				__( 'Automatic discounts for a role, without a code', 'coupon-by-user-role-for-woocommerce' ),
				__( 'Coupons that apply by themselves for the roles you choose', 'coupon-by-user-role-for-woocommerce' ),
				__( 'Minimum spend, first day and last day for each role', 'coupon-by-user-role-for-woocommerce' ),
				__( 'A limit of uses per customer for each role', 'coupon-by-user-role-for-woocommerce' ),
				__( 'Allow or refuse named customers, with their own amount', 'coupon-by-user-role-for-woocommerce' ),
				__( 'Report by coupon and role, and copy, export and import of role rules', 'coupon-by-user-role-for-woocommerce' ),
			) as $line ) {
				echo '<li>' . esc_html( $line ) . '</li>';
			}
			echo '</ul><a class="button button-primary" target="_blank" rel="noopener" href="' . esc_url( Alg_WC_CBUR_Admin::PRO_URL ) . '">' . esc_html__( 'Get Pro', 'coupon-by-user-role-for-woocommerce' ) . '</a></aside>';
		}

		/*
		 * Coupons.
		 */

		/**
		 * Coupons against roles.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		protected function view_coupons() {
			$this->switched_off_banner();
			self::head(
				__( 'Coupons by role', 'coupon-by-user-role-for-woocommerce' ),
				__( 'What each role gets from each coupon. Open a coupon to change it: amounts are in the General tab, who may use it is in Usage restriction.', 'coupon-by-user-role-for-woocommerce' )
			);
			Alg_WC_CBUR_AI::card();

			$search = self::get( 's' );
			$rules  = ( '1' === self::get( 'rules' ) );
			$paged  = max( 1, absint( self::get( 'paged', '1' ) ) );
			$args   = array(
				'post_type'      => 'shop_coupon',
				'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
				'posts_per_page' => self::PER_PAGE,
				'paged'          => $paged,
				's'              => $search,
				'orderby'        => 'date',
				'order'          => 'DESC',
			);
			if ( $rules ) {
				$args['meta_query'] = array( 'relation' => 'OR' ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Admin list, only when the filter is chosen.
				/**
				 * Coupon meta keys that count as a role rule in the "Only coupons with role rules" filter.
				 *
				 * @since 3.1.1
				 */
				$keys = apply_filters( 'alg_wc_cbur_rule_meta_keys', array( '_alg_wc_coupon_by_user_role_amount', '_wpjup_wc_coupon_by_user_role_invalid', '_alg_wc_cbur_allowed_roles' ) );
				foreach ( $keys as $key ) {
					$args['meta_query'][] = array(
						'key'     => $key,
						'value'   => array( '', 'a:0:{}' ),
						'compare' => 'NOT IN',
					);
				}
			}
			$query = new WP_Query( $args );

			echo '<section class="wpf-cbur-card"><div class="wpf-cbur-card-head"><div><h2>' . esc_html__( 'All coupons', 'coupon-by-user-role-for-woocommerce' ) . '</h2></div>';
			echo '<a class="button" href="' . esc_url( admin_url( 'post-new.php?post_type=shop_coupon' ) ) . '">' . esc_html__( 'Add coupon', 'coupon-by-user-role-for-woocommerce' ) . '</a></div>';
			echo '<form method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '" class="wpf-cbur-filter"><input type="hidden" name="page" value="' . esc_attr( Alg_WC_CBUR_Admin::PAGE ) . '">';
			echo '<input type="search" name="s" value="' . esc_attr( $search ) . '" placeholder="' . esc_attr__( 'Coupon code', 'coupon-by-user-role-for-woocommerce' ) . '" aria-label="' . esc_attr__( 'Search coupons', 'coupon-by-user-role-for-woocommerce' ) . '">';
			echo '<label class="wpf-cbur-check"><input type="checkbox" name="rules" value="1"' . checked( $rules, true, false ) . '> ' . esc_html__( 'Only coupons with role rules', 'coupon-by-user-role-for-woocommerce' ) . '</label>';
			echo '<button class="button" type="submit">' . esc_html__( 'Show', 'coupon-by-user-role-for-woocommerce' ) . '</button></form>';

			if ( ! $query->posts ) {
				echo '<div class="wpf-cbur-empty"><h2>' . esc_html( $search || $rules ? __( 'No coupon matches', 'coupon-by-user-role-for-woocommerce' ) : __( 'No coupons yet', 'coupon-by-user-role-for-woocommerce' ) ) . '</h2>' .
					esc_html( $search || $rules ? __( 'Change the search or show all coupons.', 'coupon-by-user-role-for-woocommerce' ) : __( 'Add a coupon, then give each role its own amount.', 'coupon-by-user-role-for-woocommerce' ) ) . '</div></section>';
				return;
			}
			$this->matrix( array_map( function ( $post ) { return new WC_Coupon( $post->ID ); }, $query->posts ) );
			if ( $query->max_num_pages > 1 ) {
				echo '<nav class="wpf-cbur-pages" aria-label="' . esc_attr__( 'Pages', 'coupon-by-user-role-for-woocommerce' ) . '">';
				for ( $i = 1; $i <= $query->max_num_pages; $i++ ) {
					if ( $i > 2 && $i < $query->max_num_pages - 1 && abs( $i - $paged ) > 2 ) {
						continue;
					}
					$url = Alg_WC_CBUR_Admin::url( array_filter( array( 's' => rawurlencode( $search ), 'rules' => ( $rules ? '1' : '' ), 'paged' => $i ) ) );
					echo ( $i === $paged ? '<span aria-current="page">' . esc_html( number_format_i18n( $i ) ) . '</span>' : '<a href="' . esc_url( $url ) . '">' . esc_html( number_format_i18n( $i ) ) . '</a>' );
				}
				echo '</nav>';
			}
			echo '</section>';
		}

		/**
		 * Table: coupons against the roles that have a rule somewhere (plus guests and customers).
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param WC_Coupon[] $coupons Coupons.
		 */
		protected function matrix( $coupons ) {
			$core = alg_wc_coupon_by_user_role()->core;
			$used = array( 'guest', 'customer' );
			foreach ( Alg_WC_CBUR_Admin::store_role_options() as $option ) {
				$used = array_merge( $used, Alg_WC_Coupon_By_User_Role_Core::role_list( get_option( $option, array() ) ) );
			}
			foreach ( $coupons as $coupon ) {
				$amounts = get_post_meta( $coupon->get_id(), '_alg_wc_coupon_by_user_role_amount', true );
				$used    = array_merge( $used, ( is_array( $amounts ) ? array_keys( array_filter( $amounts, 'strlen' ) ) : array() ) );
				foreach ( array( '_alg_wc_cbur_allowed_roles', '_wpjup_wc_coupon_by_user_role_invalid' ) as $key ) {
					$used = array_merge( $used, Alg_WC_Coupon_By_User_Role_Core::role_list( get_post_meta( $coupon->get_id(), $key, true ) ) );
				}
			}
			$roles = array_intersect_key( $core->get_user_roles_options(), array_flip( $used ) );

			echo '<div class="wpf-cbur-table-wrap" tabindex="0" role="region" aria-label="' . esc_attr__( 'Coupons by role', 'coupon-by-user-role-for-woocommerce' ) . '"><table class="wpf-cbur-table wpf-cbur-matrix"><thead><tr><th scope="col">' . esc_html__( 'Coupon', 'coupon-by-user-role-for-woocommerce' ) . '</th><th scope="col">' . esc_html__( 'Normal amount', 'coupon-by-user-role-for-woocommerce' ) . '</th>';
			foreach ( $roles as $name ) {
				echo '<th scope="col">' . esc_html( $name ) . '</th>';
			}
			echo '</tr></thead><tbody>';
			foreach ( $coupons as $coupon ) {
				$type   = $coupon->get_discount_type();
				$normal = Alg_WC_Coupon_By_User_Role_Core::format_amount( $coupon->get_amount( 'edit' ), $type );
				$edit   = get_edit_post_link( $coupon->get_id() );
				$code   = ( '' !== $coupon->get_code() ? $coupon->get_code() : __( '(no code)', 'coupon-by-user-role-for-woocommerce' ) );
				echo '<tr><th scope="row">' . ( $edit ? '<a href="' . esc_url( $edit ) . '">' . esc_html( $code ) . '</a>' : esc_html( $code ) );
				if ( 'publish' !== get_post_status( $coupon->get_id() ) ) {
					echo ' <span class="wpf-cbur-state">' . esc_html__( 'Not published', 'coupon-by-user-role-for-woocommerce' ) . '</span>';
				} elseif ( $coupon->get_date_expires() && $coupon->get_date_expires()->getTimestamp() < time() ) {
					echo ' <span class="wpf-cbur-state">' . esc_html__( 'Expired', 'coupon-by-user-role-for-woocommerce' ) . '</span>';
				}
				echo '</th><td>' . esc_html( $normal ) . '</td>';
				foreach ( array_keys( $roles ) as $role ) {
					$customer = array(
						'id'    => 0,
						'roles' => array( (string) $role ),
					);
					$check    = $core->check( $coupon, $customer );
					if ( ! $check['ok'] ) {
						echo '<td><span class="wpf-cbur-state bad">' . esc_html( 'disabled' === $check['reason'] ? __( 'No coupons', 'coupon-by-user-role-for-woocommerce' ) : ( 'not_allowed' === $check['reason'] ? __( 'Not allowed', 'coupon-by-user-role-for-woocommerce' ) : __( 'Blocked', 'coupon-by-user-role-for-woocommerce' ) ) ) . '</span></td>';
						continue;
					}
					$own = ( $core->amounts_on() ? $core->role_amount( $coupon, $customer ) : null );
					echo ( $own ? '<td class="own">' . esc_html( Alg_WC_Coupon_By_User_Role_Core::format_amount( $own['amount'], $type ) ) . '</td>' : '<td class="wpf-cbur-mute">' . esc_html( $normal ) . '</td>' );
				}
				echo '</tr>';
			}
			echo '</tbody></table></div>';
			echo '<p class="wpf-cbur-mute wpf-cbur-table-note">' . esc_html__( 'Bold: the role has its own amount. Roles without any rule are not shown; they get the normal amount.', 'coupon-by-user-role-for-woocommerce' ) . '</p>';
		}

		/**
		 * Banner for stores whose coupons hold role data that was switched off in 2.x.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		protected function switched_off_banner() {
			$setup    = (array) get_option( 'alg_wc_cbur_setup', array() );
			$switches = array_intersect_key( Alg_WC_Coupon_By_User_Role::per_coupon_switches(), array_flip( (array) ( $setup['off'] ?? array() ) ) );
			if ( ! $switches ) {
				return;
			}
			$count = Alg_WC_Coupon_By_User_Role::count_coupons_with( array_merge( ...array_values( $switches ) ) );
			if ( ! $count ) {
				return;
			}
			echo '<div class="notice notice-warning inline wpf-cbur-banner" role="status"><p>' . esc_html(
				sprintf(
					/* translators: %s: number of coupons. */
					_n( '%s coupon has saved role amounts or blocked roles that were switched off before this update, so they still change nothing in your shop.', '%s coupons have saved role amounts or blocked roles that were switched off before this update, so they still change nothing in your shop.', $count, 'coupon-by-user-role-for-woocommerce' ),
					number_format_i18n( $count )
				)
			) . '</p>';
			self::form_open( 'switched_off', 'wpf-cbur-inline' );
			echo '<button class="button button-primary" name="turn_on" value="1">' . esc_html__( 'Turn them on', 'coupon-by-user-role-for-woocommerce' ) . '</button>';
			echo '<button class="button" name="keep_off" value="1">' . esc_html__( 'Keep them off', 'coupon-by-user-role-for-woocommerce' ) . '</button></form></div>';
		}

		/*
		 * Store rules.
		 */

		/**
		 * Rules for every coupon.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		protected function view_store() {
			self::head(
				__( 'Store rules', 'coupon-by-user-role-for-woocommerce' ),
				__( 'Rules for every coupon in the shop. To allow or block roles for one coupon, open that coupon.', 'coupon-by-user-role-for-woocommerce' )
			);
			if ( ! alg_wc_coupon_by_user_role()->core->availability_on() ) {
				self::banner( 'warn', esc_html__( 'Role rules are switched off in Settings, so these rules change nothing right now.', 'coupon-by-user-role-for-woocommerce' ) );
			}
			$except = __( 'For customers with two roles: one of these roles lifts the rule above.', 'coupon-by-user-role-for-woocommerce' );
			self::form_open( 'save_store' );
			echo '<section class="wpf-cbur-card"><div class="wpf-cbur-card-head"><div><h2>' . esc_html__( 'No coupons at all', 'coupon-by-user-role-for-woocommerce' ) . '</h2><p>' . esc_html__( 'These roles do not see the coupon box in the cart and checkout, and no coupon works for them. Useful for wholesale customers who already have their own prices.', 'coupon-by-user-role-for-woocommerce' ) . '</p></div></div><div class="wpf-cbur-card-body">';
			self::roles_field( 'wpjup_wc_coupon_by_user_role_disabled', __( 'Hide coupons for', 'coupon-by-user-role-for-woocommerce' ), get_option( 'wpjup_wc_coupon_by_user_role_disabled', array() ) );
			self::roles_field( 'alg_wc_coupon_by_user_role_disabled_exceptions', __( 'Except customers who also have', 'coupon-by-user-role-for-woocommerce' ), get_option( 'alg_wc_coupon_by_user_role_disabled_exceptions', array() ), $except );
			echo '</div></section>';
			echo '<section class="wpf-cbur-card"><div class="wpf-cbur-card-head"><div><h2>' . esc_html__( 'Refuse every coupon with a message', 'coupon-by-user-role-for-woocommerce' ) . '</h2><p>' . esc_html__( 'These roles still see the coupon box, and get the message below when they enter a code.', 'coupon-by-user-role-for-woocommerce' ) . '</p></div></div><div class="wpf-cbur-card-body">';
			self::roles_field( 'wpjup_wc_coupon_by_user_role_invalid', __( 'Refuse coupons for', 'coupon-by-user-role-for-woocommerce' ), get_option( 'wpjup_wc_coupon_by_user_role_invalid', array() ) );
			self::roles_field( 'alg_wc_coupon_by_user_role_invalid_exceptions', __( 'Except customers who also have', 'coupon-by-user-role-for-woocommerce' ), get_option( 'alg_wc_coupon_by_user_role_invalid_exceptions', array() ), $except );
			echo '</div></section>';
			echo '<section class="wpf-cbur-card"><div class="wpf-cbur-card-head"><div><h2>' . esc_html__( 'Message when refused', 'coupon-by-user-role-for-woocommerce' ) . '</h2><p>' . esc_html__( 'Shown when a role cannot use a coupon. A coupon can have its own message in its Usage restriction tab.', 'coupon-by-user-role-for-woocommerce' ) . '</p></div></div><div class="wpf-cbur-card-body">';
			echo '<textarea name="wpjup_wc_coupon_by_user_role_invalid_message" rows="2" aria-label="' . esc_attr__( 'Message when refused', 'coupon-by-user-role-for-woocommerce' ) . '" placeholder="' . esc_attr__( 'Coupon is not valid for your user role.', 'coupon-by-user-role-for-woocommerce' ) . '">' . esc_textarea( (string) get_option( 'wpjup_wc_coupon_by_user_role_invalid_message', '' ) ) . '</textarea>';
			echo '<p class="help">' . esc_html__( 'You can use:', 'coupon-by-user-role-for-woocommerce' ) . ' <code>%coupon_code%</code> <code>%discount%</code> ' . esc_html__( '(for example 10% or $5)', 'coupon-by-user-role-for-woocommerce' ) . ' <code>%coupon_amount%</code> ' . esc_html__( '(only the number)', 'coupon-by-user-role-for-woocommerce' ) . '</p>';
			echo '</div></section>';
			self::save_bar( __( 'Save store rules', 'coupon-by-user-role-for-woocommerce' ) );
		}

		/*
		 * Test.
		 */

		/**
		 * Why a coupon is refused, in words for the merchant.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $reason Reason key.
		 *
		 * @return string
		 */
		public static function reason_text( $reason ) {
			$texts = (array) apply_filters(
				'alg_wc_cbur_reasons',
				array(
					'disabled'    => __( 'Store rules hide coupons for this role.', 'coupon-by-user-role-for-woocommerce' ),
					'blocked'     => __( 'This role is refused, either in Store rules or under "Not these roles" in the coupon.', 'coupon-by-user-role-for-woocommerce' ),
					'not_allowed' => __( 'The coupon has "Only these roles", and this customer has none of them.', 'coupon-by-user-role-for-woocommerce' ),
				)
			);
			return ( $texts[ $reason ] ?? __( 'Refused by a role rule.', 'coupon-by-user-role-for-woocommerce' ) );
		}

		/**
		 * The customer chosen on the Test screen.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param string $visitor `guest`, `role:<role>` or `user`.
		 * @param int    $user_id User ID for `user`.
		 *
		 * @return array
		 */
		public static function visitor( $visitor, $user_id ) {
			if ( 'user' === $visitor && $user_id ) {
				return alg_wc_coupon_by_user_role()->core->customer( $user_id );
			}
			return array(
				'id'    => 0,
				'roles' => array( 0 === strpos( $visitor, 'role:' ) ? substr( $visitor, 5 ) : 'guest' ),
			);
		}

		/**
		 * Result for a coupon and a customer.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 *
		 * @param WC_Coupon $coupon   Coupon.
		 * @param array     $customer Customer.
		 *
		 * @return array array( 'ok', 'reason', 'message', 'amount', 'role' ).
		 */
		public static function test( $coupon, $customer ) {
			$core                = alg_wc_coupon_by_user_role()->core;
			$core->test_customer = $customer;
			$result              = $core->check( $coupon, $customer );
			$own                 = ( $core->amounts_on() ? $core->role_amount( $coupon, $customer ) : null );
			$result['amount']    = ( $own ? $own['amount'] : $coupon->get_amount( 'edit' ) );
			$result['role']      = ( $own ? $own['role'] : '' );
			if ( ! $result['ok'] && '' === $result['message'] ) {
				$result['message'] = $core->get_coupon_not_valid_message( $coupon );
			}
			$core->test_customer = null;
			return $result;
		}

		/**
		 * Test a coupon.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		protected function view_test() {
			self::head(
				__( 'Test a coupon', 'coupon-by-user-role-for-woocommerce' ),
				__( 'See what a customer gets from a coupon and which rule decides. Nothing is changed.', 'coupon-by-user-role-for-woocommerce' )
			);
			$core    = alg_wc_coupon_by_user_role()->core;
			$code    = self::get( 'code' );
			$visitor = self::get( 'visitor', 'guest' );
			$user_id = absint( self::get( 'user' ) );
			$user    = ( $user_id ? get_userdata( $user_id ) : false );
			$codes   = get_posts(
				array(
					'post_type'      => 'shop_coupon',
					'post_status'    => 'publish',
					'posts_per_page' => 200,
					'orderby'        => 'date',
				)
			);

			echo '<section class="wpf-cbur-card"><form method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '" class="wpf-cbur-preview-form"><input type="hidden" name="page" value="' . esc_attr( Alg_WC_CBUR_Admin::PAGE ) . '"><input type="hidden" name="tab" value="test"><div class="wpf-cbur-pair">';
			echo '<label for="cbur-code"><span>' . esc_html__( 'Coupon code', 'coupon-by-user-role-for-woocommerce' ) . '</span><input type="text" id="cbur-code" name="code" list="cbur-codes" required value="' . esc_attr( $code ) . '"></label><datalist id="cbur-codes">';
			foreach ( $codes as $post ) {
				echo '<option value="' . esc_attr( $post->post_title ) . '"></option>';
			}
			echo '</datalist><label for="cbur-visitor"><span>' . esc_html__( 'Customer', 'coupon-by-user-role-for-woocommerce' ) . '</span><select id="cbur-visitor" name="visitor">';
			foreach ( $core->get_user_roles_options() as $role => $name ) {
				$value = ( 'guest' === $role ? 'guest' : 'role:' . $role );
				/* translators: %s: role name. */
				echo '<option value="' . esc_attr( $value ) . '"' . selected( $visitor, $value, false ) . '>' . esc_html( 'guest' === $role ? $name : sprintf( __( 'Role: %s', 'coupon-by-user-role-for-woocommerce' ), $name ) ) . '</option>';
			}
			echo '<option value="user"' . selected( $visitor, 'user', false ) . '>' . esc_html__( 'One customer', 'coupon-by-user-role-for-woocommerce' ) . '</option></select></label></div>';
			echo '<div class="wpf-cbur-field wpf-cbur-one-customer"><label for="cbur-user">' . esc_html__( 'Find the customer', 'coupon-by-user-role-for-woocommerce' ) . '</label><select id="cbur-user" name="user" class="wc-customer-search" data-placeholder="' . esc_attr__( 'Name or email', 'coupon-by-user-role-for-woocommerce' ) . '" data-allow_clear="true">';
			if ( $user ) {
				echo '<option value="' . esc_attr( $user_id ) . '" selected="selected">' . esc_html( $user->display_name . ' (' . $user->user_email . ')' ) . '</option>';
			}
			echo '</select></div>';

			/**
			 * More fields of the Test form.
			 *
			 * @since 3.0.0
			 */
			do_action( 'alg_wc_cbur_test_fields' );
			echo '<div class="wpf-cbur-actions"><button class="button button-primary" type="submit">' . esc_html__( 'Test', 'coupon-by-user-role-for-woocommerce' ) . '</button></div></form></section>';

			if ( '' === $code ) {
				return;
			}
			if ( 'user' === $visitor && ! $user ) {
				self::banner( 'warn', esc_html__( 'Choose the customer to test with.', 'coupon-by-user-role-for-woocommerce' ) );
				return;
			}
			$id = wc_get_coupon_id_by_code( $code );
			if ( ! $id ) {
				self::banner( 'bad', esc_html__( 'There is no published coupon with this code.', 'coupon-by-user-role-for-woocommerce' ) );
				return;
			}
			$coupon   = new WC_Coupon( $id );
			$customer = self::visitor( $visitor, $user_id );
			$r        = self::test( $coupon, $customer );
			$names    = $core->get_user_roles_options( $customer['roles'] );
			$mine     = implode( ', ', array_intersect_key( $names, array_flip( $customer['roles'] ) ) );

			echo '<section class="wpf-cbur-card" aria-live="polite"><div class="wpf-cbur-result">';
			if ( $r['ok'] ) {
				/* translators: %s: discount, for example 10%. */
				echo '<p class="big">' . esc_html( (float) $r['amount'] > 0 ? sprintf( __( 'Gets %s off', 'coupon-by-user-role-for-woocommerce' ), Alg_WC_Coupon_By_User_Role_Core::format_amount( $r['amount'], $coupon->get_discount_type() ) ) : __( 'Gets no discount (amount 0)', 'coupon-by-user-role-for-woocommerce' ) ) . '</p>';
				if ( '' !== $r['role'] ) {
					/* translators: %s: role name. */
					$why = sprintf( __( 'From the amount for the role %s.', 'coupon-by-user-role-for-woocommerce' ), $names[ $r['role'] ] ?? $r['role'] );
				} else {
					$why = __( 'No amount for this role, so the normal coupon amount is used.', 'coupon-by-user-role-for-woocommerce' );
				}
				echo '<p>' . esc_html( apply_filters( 'alg_wc_cbur_test_why', $why, $r ) ) . '</p>';
			} else {
				echo '<p class="big">' . esc_html__( 'Refused', 'coupon-by-user-role-for-woocommerce' ) . '</p><p>' . esc_html( self::reason_text( $r['reason'] ) ) . '</p>';
				if ( 'disabled' !== $r['reason'] ) {
					echo '<p>' . esc_html__( 'The customer reads:', 'coupon-by-user-role-for-woocommerce' ) . ' <strong>' . wp_kses_post( $r['message'] ) . '</strong></p>';
				}
			}
			/* translators: %s: role names. */
			echo '<p class="wpf-cbur-mute">' . esc_html( sprintf( __( 'Roles of this customer: %s.', 'coupon-by-user-role-for-woocommerce' ), $mine ) ) . ' ' . esc_html__( 'WooCommerce\'s own limits, such as the expiry date, products and total uses, are checked in the cart as always.', 'coupon-by-user-role-for-woocommerce' ) . '</p>';
			echo '<p><a href="' . esc_url( (string) get_edit_post_link( $id ) ) . '">' . esc_html__( 'Open this coupon', 'coupon-by-user-role-for-woocommerce' ) . '</a></p></div></section>';
		}

		/*
		 * Pro tabs, as disabled fields.
		 */

		/**
		 * Automatic discounts.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		protected function view_automatic() {
			$pro = Alg_WC_CBUR_Admin::pro_attributes();
			self::head(
				__( 'Automatic discounts', 'coupon-by-user-role-for-woocommerce' ),
				__( 'Give a role a discount without a coupon code. It shows as its own line in the cart.', 'coupon-by-user-role-for-woocommerce' )
			);
			echo '<section class="wpf-cbur-card is-pro">';
			self::pro_head( __( 'New automatic discount', 'coupon-by-user-role-for-woocommerce' ) );
			echo '<div class="wpf-cbur-card-body"><div class="wpf-cbur-pair">';
			echo '<label><span>' . esc_html__( 'Name in the cart', 'coupon-by-user-role-for-woocommerce' ) . '</span><input type="text"' . self::attrs( $pro ) . ' placeholder="' . esc_attr__( 'Wholesale discount', 'coupon-by-user-role-for-woocommerce' ) . '"></label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attrs() escapes.
			echo '<label><span>' . esc_html__( 'Percent off', 'coupon-by-user-role-for-woocommerce' ) . '</span><input type="text"' . self::attrs( $pro ) . ' placeholder="15"></label></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attrs() escapes.
			self::roles_field( 'cbur_pro_roles', __( 'For these roles', 'coupon-by-user-role-for-woocommerce' ), array(), __( 'Also by category, product, minimum spend and dates.', 'coupon-by-user-role-for-woocommerce' ), $pro );
			echo '</div></section>';
		}

		/**
		 * Report.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		protected function view_report() {
			self::head(
				__( 'Coupon use by role', 'coupon-by-user-role-for-woocommerce' ),
				__( 'Orders, discount and sales for each coupon and role.', 'coupon-by-user-role-for-woocommerce' )
			);
			echo '<section class="wpf-cbur-card is-pro">';
			self::pro_head( __( 'Choose a period', 'coupon-by-user-role-for-woocommerce' ) );
			echo '<div class="wpf-cbur-card-body"><select aria-label="' . esc_attr__( 'Period', 'coupon-by-user-role-for-woocommerce' ) . '"' . self::attrs( Alg_WC_CBUR_Admin::pro_attributes() ) . '><option>' . esc_html__( 'Last 30 days', 'coupon-by-user-role-for-woocommerce' ) . '</option></select></div></section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attrs() escapes.
		}

		/*
		 * Settings.
		 */

		/**
		 * Settings.
		 *
		 * @version 3.0.0
		 * @since   3.0.0
		 */
		protected function view_settings() {
			$core = alg_wc_coupon_by_user_role()->core;
			$best = ( 'best' === get_option( 'alg_wc_cbur_two_roles', 'first' ) );
			self::head( __( 'Settings', 'coupon-by-user-role-for-woocommerce' ), __( 'How role amounts and role rules work in the whole shop.', 'coupon-by-user-role-for-woocommerce' ) );
			self::form_open( 'save_settings' );
			echo '<section class="wpf-cbur-card"><div class="wpf-cbur-row"><div class="wpf-cbur-label">' . esc_html__( 'Customers with two roles', 'coupon-by-user-role-for-woocommerce' ) . '<span>' . esc_html__( 'Which amount counts when both roles have their own amount in a coupon.', 'coupon-by-user-role-for-woocommerce' ) . '</span></div><div class="wpf-cbur-control"><select name="two_roles" aria-label="' . esc_attr__( 'Customers with two roles', 'coupon-by-user-role-for-woocommerce' ) . '">';
			echo '<option value="best"' . selected( $best, true, false ) . '>' . esc_html__( 'The highest amount', 'coupon-by-user-role-for-woocommerce' ) . '</option><option value="first"' . selected( $best, false, false ) . '>' . esc_html__( 'The first role of the account', 'coupon-by-user-role-for-woocommerce' ) . '</option></select></div></div>';
			foreach ( array(
				array( 'amounts', $core->amounts_on(), __( 'Amounts by role', 'coupon-by-user-role-for-woocommerce' ), __( 'Off: every customer gets the normal coupon amount. Saved role amounts are kept.', 'coupon-by-user-role-for-woocommerce' ) ),
				array( 'rules', $core->availability_on(), __( 'Role rules', 'coupon-by-user-role-for-woocommerce' ), __( 'Off: no store rule and no coupon rule about roles is used. Everything is kept.', 'coupon-by-user-role-for-woocommerce' ) ),
				array( 'coupon_rules', 'yes' === get_option( 'wpjup_wc_coupon_by_user_role_invalid_per_coupon', 'no' ), __( 'Role rules saved on coupons', 'coupon-by-user-role-for-woocommerce' ), __( 'Off: only the store rules are used.', 'coupon-by-user-role-for-woocommerce' ) ),
			) as $row ) {
				echo '<div class="wpf-cbur-row"><div class="wpf-cbur-label">' . esc_html( $row[2] ) . '<span>' . esc_html( $row[3] ) . '</span></div><div class="wpf-cbur-control">';
				self::toggle( $row[0], $row[1], $row[2] );
				echo '</div></div>';
			}
			echo '</section>';
			self::save_bar( __( 'Save settings', 'coupon-by-user-role-for-woocommerce' ) );

			if ( has_action( 'alg_wc_cbur_settings_cards' ) ) {
				/**
				 * More cards on the Settings tab.
				 *
				 * @since 3.0.0
				 */
				do_action( 'alg_wc_cbur_settings_cards' );
			} else {
				echo '<section class="wpf-cbur-card is-pro">';
				self::pro_head( __( 'Copy, export and import role rules', 'coupon-by-user-role-for-woocommerce' ) );
				echo '<div class="wpf-cbur-card-body"><button type="button" class="button"' . self::attrs( Alg_WC_CBUR_Admin::pro_attributes() ) . '>' . esc_html__( 'Export', 'coupon-by-user-role-for-woocommerce' ) . '</button></div></section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attrs() escapes.
			}

			echo '<section class="wpf-cbur-card"><div class="wpf-cbur-card-head"><div><h2>' . esc_html__( 'Reset store rules', 'coupon-by-user-role-for-woocommerce' ) . '</h2><p>' . esc_html__( 'Deletes the roles and the message on the Store rules tab. Amounts and rules on coupons stay.', 'coupon-by-user-role-for-woocommerce' ) . '</p></div></div><div class="wpf-cbur-card-body">';
			self::form_open( 'reset' );
			echo '<label class="wpf-cbur-check"><input type="checkbox" name="confirm" value="1"> ' . esc_html__( 'Yes, delete the store rules', 'coupon-by-user-role-for-woocommerce' ) . '</label><button type="submit" class="button wpf-cbur-delete">' . esc_html__( 'Reset store rules', 'coupon-by-user-role-for-woocommerce' ) . '</button></form></div></section>';
		}
	}

endif;
