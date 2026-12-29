<?php
/**
 * Frontend rendering: product tabs, shortcode, block-theme support.
 *
 * @package TabFolio
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class TabFolio_Frontend
 */
class TabFolio_Frontend {

	/**
	 * Content per tab key for the product being rendered.
	 *
	 * @var array
	 */
	private $panel_content = array();

	/**
	 * Whether the shortcode already printed tabs on this request.
	 *
	 * @var bool
	 */
	private $printed = false;

	/**
	 * Whether WooCommerce already rendered our tabs through the classic
	 * woocommerce_product_tabs filter on this request (block themes do this
	 * inside the Product Details block).
	 *
	 * @var bool
	 */
	private $classic_rendered = false;

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter( 'woocommerce_product_tabs', array( $this, 'filter_product_tabs' ), 20 );
		add_filter( 'woocommerce_product_tabs', array( $this, 'maybe_hide_default_tabs' ), 99 );
		add_shortcode( 'tabfolio_tabs', array( $this, 'shortcode_tabs' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'render_block', array( $this, 'append_to_block_product_details' ), 10, 2 );
	}

	/**
	 * Assets (tiny, only on product pages).
	 */
	public function enqueue_assets() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		wp_enqueue_style( 'tabfolio-front', TABFOLIO_URL . 'assets/front.css', array(), TABFOLIO_VERSION );
		wp_enqueue_script( 'tabfolio-front', TABFOLIO_URL . 'assets/front.js', array(), TABFOLIO_VERSION, true );
	}

	/**
	 * Add TabFolio tabs to the WooCommerce tab list.
	 *
	 * @param array $tabs WooCommerce tabs.
	 * @return array
	 */
	public function filter_product_tabs( $tabs ) {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return $tabs;
		}

		$product_id = get_queried_object_id();
		if ( ! $product_id ) {
			return $tabs;
		}

		$product_tabs = TabFolio_Store::get_tabs_for_product( $product_id );
		if ( ! $product_tabs ) {
			return $tabs;
		}

		$max_priority = 20;
		foreach ( $tabs as $tab ) {
			$max_priority = max( $max_priority, isset( $tab['priority'] ) ? (int) $tab['priority'] : 20 );
		}

		$active_legacy = 'import-' . implode( ',import-', TabFolio_Migrator::active_sources() );

		foreach ( $product_tabs as $tab ) {
			if ( empty( $tab['enabled'] ) ) {
				continue;
			}

			// The legacy plugin is still active, so it renders these tabs itself.
			if ( ! empty( $tab['source'] ) && false !== strpos( $active_legacy, $tab['source'] ) ) {
				continue;
			}
			$key = 'tabfolio_' . $tab['id'];

			$this->panel_content[ $key ] = $tab['content'];

			$tabs[ $key ] = array(
				'title'    => $tab['title'],
				'priority' => $max_priority + ( (int) $tab['priority'] - 20 ),
				'callback' => array( $this, 'render_panel' ),
			);
		}

		$this->classic_rendered = true;

		return $tabs;
	}

	/**
	 * Remove default tabs the shop owner chose to hide.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public function maybe_hide_default_tabs( $tabs ) {
		$settings = TabFolio_Store::get_settings();

		if ( ! empty( $settings['hide_description'] ) ) {
			unset( $tabs['description'] );
		}
		if ( ! empty( $settings['hide_additional'] ) ) {
			unset( $tabs['additional_information'] );
		}
		if ( ! empty( $settings['hide_reviews'] ) ) {
			unset( $tabs['reviews'] );
		}

		return $tabs;
	}

	/**
	 * Render one tab panel (WooCommerce callback).
	 *
	 * @param string $key  Tab key.
	 * @param array  $tab  Tab data.
	 */
	public function render_panel( $key, $tab = array() ) {
		$content = isset( $this->panel_content[ $key ] ) ? $this->panel_content[ $key ] : '';

		if ( '' === trim( (string) $content ) ) {
			$settings = TabFolio_Store::get_settings();
			$content  = $settings['empty_tab_message'];
		}

		echo '<div class="tabfolio-panel" data-tabfolio-tab="' . esc_attr( $key ) . '">';
		echo wp_kses_post( do_shortcode( wpautop( $content ) ) );
		echo '</div>';
	}

	/**
	 * Shortcode: [tabfolio_tabs] renders TabFolio tabs as a standalone tabbed block.
	 * Useful with block themes, Elementor, and page builders.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode_tabs( $atts ) {
		$atts = shortcode_atts(
			array(
				'product_id' => 0,
				'layout'     => 'tabs',
			),
			$atts,
			'tabfolio_tabs'
		);

		$product_id = $atts['product_id'] ? absint( $atts['product_id'] ) : get_the_ID();
		if ( ! $product_id ) {
			return '';
		}

		$tabs = TabFolio_Store::get_tabs_for_product( $product_id );
		if ( ! $tabs ) {
			return '';
		}

		$uid = 'tabfolio-' . wp_rand( 1000, 9999 );
		ob_start();
		echo '<div class="tabfolio-standalone" id="' . esc_attr( $uid ) . '">';
		echo '<div class="tabfolio-nav" role="tablist">';
		foreach ( $tabs as $index => $tab ) {
			if ( empty( $tab['enabled'] ) ) {
				continue;
			}
			printf(
				'<button type="button" class="tabfolio-nav-item%s" role="tab" data-tabfolio-target="%s">%s</button>',
				0 === $index ? ' is-active' : '',
				esc_attr( $uid . '-panel-' . $index ),
				esc_html( $tab['title'] )
			);
		}
		echo '</div>';

		foreach ( $tabs as $index => $tab ) {
			if ( empty( $tab['enabled'] ) ) {
				continue;
			}
			printf(
				'<div class="tabfolio-standalone-panel" id="%s" role="tabpanel"%s>%s</div>',
				esc_attr( $uid . '-panel-' . $index ),
				0 === $index ? '' : ' hidden',
				wp_kses_post( do_shortcode( wpautop( $tab['content'] ) ) )
			);
		}
		echo '</div>';

		$this->printed = true;

		return ob_get_clean();
	}

	/**
	 * Block themes: append the shortcode output to the Product Details block
	 * when the theme does not run the classic tab filter.
	 *
	 * @param string $block_content Block HTML.
	 * @param array  $block         Block data.
	 * @return string
	 */
	public function append_to_block_product_details( $block_content, $block ) {
		if ( empty( $block['blockName'] ) || 'woocommerce/product-details' !== $block['blockName'] ) {
			return $block_content;
		}
		if ( $this->printed || $this->classic_rendered || ! function_exists( 'is_product' ) || ! is_product() ) {
			return $block_content;
		}

		$product_id = get_queried_object_id();
		if ( ! TabFolio_Store::get_tabs_for_product( $product_id ) ) {
			return $block_content;
		}

		return $block_content . do_shortcode( '[tabfolio_tabs]' );
	}
}
