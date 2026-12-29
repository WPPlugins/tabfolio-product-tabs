<?php
/**
 * Plugin Name:       TabFolio — Product Tabs & FAQ for WooCommerce
 * Description:       Custom product tabs, global tab rules, and a one-click import from older Custom Product Tabs plugins. Works with classic and block themes.
 * Version:           0.2.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            TabFolio
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tabfolio-product-tabs
 * Domain Path:       /languages
 * WC requires at least: 7.0
 * WC tested up to:   11.3
 *
 * @package TabFolio
 */

defined( 'ABSPATH' ) || exit;

if ( function_exists( 'tpt_fs' ) ) {
	// The Freemius SDK is already initialized (for example by TabFolio Pro).
	tpt_fs()->set_basename( true, __FILE__ );
} else {
	/**
	 * DO NOT REMOVE THIS IF, IT IS ESSENTIAL FOR THE
	 * `function_exists` CALL ABOVE TO PROPERLY WORK.
	 */
	if ( ! function_exists( 'tpt_fs' ) ) {
		// Create a helper function for easy SDK access.
		function tpt_fs() {
			global $tpt_fs;

			if ( ! isset( $tpt_fs ) ) {
				// Include Freemius SDK.
				require_once dirname( __FILE__ ) . '/vendor/freemius/start.php';

				$tpt_fs = fs_dynamic_init(
					array(
						'id'               => '49407',
						'slug'             => 'tabfolio-product-tabs',
						'premium_slug'     => 'tabfolio-product-tabs-premium',
						'type'             => 'plugin',
						'public_key'       => 'pk_74f9a1d13259a971f028944d2ce0a',
						'is_premium'       => false,
						'premium_suffix'   => 'Pro',
						'has_addons'       => false,
						'has_paid_plans'   => true,
						'is_org_compliant' => true,
						'menu'             => array(
							'support' => false,
						),
						'is_live'          => true,
					)
				);
			}

			return $tpt_fs;
		}

		// Init Freemius.
		tpt_fs();
		// Signal that SDK was initiated.
		do_action( 'tpt_fs_loaded' );
	}

	define( 'TABFOLIO_VERSION', '0.2.0' );
	define( 'TABFOLIO_FILE', __FILE__ );
	define( 'TABFOLIO_PATH', plugin_dir_path( __FILE__ ) );
	define( 'TABFOLIO_URL', plugin_dir_url( __FILE__ ) );
	define( 'TABFOLIO_META_KEY', '_tabfolio_tabs' );
	define( 'TABFOLIO_OPTION_GLOBAL', 'tabfolio_global_tabs' );
	define( 'TABFOLIO_OPTION_SETTINGS', 'tabfolio_settings' );

	require_once TABFOLIO_PATH . 'includes/class-tabfolio-store.php';
	require_once TABFOLIO_PATH . 'includes/class-tabfolio-pro.php';
	require_once TABFOLIO_PATH . 'includes/class-tabfolio-migrator.php';
	require_once TABFOLIO_PATH . 'includes/class-tabfolio-admin.php';
	require_once TABFOLIO_PATH . 'includes/class-tabfolio-frontend.php';

	/**
	 * Main plugin bootstrap.
	 */
	final class TabFolio_Plugin {

		/**
		 * Singleton instance.
		 *
		 * @var TabFolio_Plugin|null
		 */
		private static $instance = null;

		/**
		 * Get instance.
		 *
		 * @return TabFolio_Plugin
		 */
		public static function instance() {
			if ( null === self::$instance ) {
				self::$instance = new self();
			}
			return self::$instance;
		}

		/**
		 * Constructor.
		 */
		private function __construct() {
			add_action( 'before_woocommerce_init', array( $this, 'declare_compatibility' ) );
			add_action( 'plugins_loaded', array( $this, 'boot' ) );
		}

		/**
		 * Declare HPOS / block compatibility with WooCommerce.
		 */
		public function declare_compatibility() {
			if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
				\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', TABFOLIO_FILE, true );
				\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', TABFOLIO_FILE, true );
			}
		}

		/**
		 * Boot the admin and frontend modules once WooCommerce is known.
		 */
		public function boot() {
			if ( ! class_exists( 'WooCommerce' ) ) {
				add_action( 'admin_notices', array( $this, 'notice_missing_woocommerce' ) );
				return;
			}

			new TabFolio_Admin();
			new TabFolio_Frontend();
		}

		/**
		 * Admin notice when WooCommerce is not active. Shown on the Plugins screen
		 * only, dismissible, and it disappears once WooCommerce is active.
		 */
		public function notice_missing_woocommerce() {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}

			$screen = get_current_screen();
			if ( ! $screen || 'plugins' !== $screen->id ) {
				return;
			}

			$message = esc_html__( 'TabFolio needs WooCommerce to be installed and active.', 'tabfolio-product-tabs' );
			if ( current_user_can( 'install_plugins' ) ) {
				$message .= ' <a href="' . esc_url( admin_url( 'plugin-install.php?s=woocommerce&tab=search&type=term' ) ) . '">' . esc_html__( 'Install WooCommerce', 'tabfolio-product-tabs' ) . '</a>';
			}

			printf(
				'<div class="notice notice-error is-dismissible"><p>%s</p></div>',
				wp_kses_post( $message )
			);
		}
	}

	register_activation_hook( TABFOLIO_FILE, array( 'TabFolio_Store', 'on_activate' ) );

	TabFolio_Plugin::instance();

}
