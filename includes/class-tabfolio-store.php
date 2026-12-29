<?php
/**
 * Data layer: product tabs, global tabs, settings, sanitisation.
 *
 * @package TabFolio
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class TabFolio_Store
 */
class TabFolio_Store {

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function default_settings() {
		return array(
			'hide_description'   => false,
			'hide_additional'    => false,
			'hide_reviews'       => false,
			'empty_tab_message'  => '',
			'remove_data_on_uninstall' => false,
		);
	}

	/**
	 * Activation: seed settings so get_option() has a stable shape.
	 */
	public static function on_activate() {
		if ( false === get_option( TABFOLIO_OPTION_SETTINGS, false ) ) {
			add_option( TABFOLIO_OPTION_SETTINGS, self::default_settings() );
		}
		if ( false === get_option( TABFOLIO_OPTION_GLOBAL, false ) ) {
			add_option( TABFOLIO_OPTION_GLOBAL, array() );
		}
	}

	/**
	 * Read settings.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$saved = get_option( TABFOLIO_OPTION_SETTINGS, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::default_settings() );
	}

	/**
	 * Persist settings.
	 *
	 * @param array $settings Raw settings.
	 * @return array
	 */
	public static function update_settings( $settings ) {
		$clean = array(
			'hide_description'         => ! empty( $settings['hide_description'] ),
			'hide_additional'          => ! empty( $settings['hide_additional'] ),
			'hide_reviews'             => ! empty( $settings['hide_reviews'] ),
			'empty_tab_message'        => isset( $settings['empty_tab_message'] ) ? sanitize_textarea_field( $settings['empty_tab_message'] ) : '',
			'remove_data_on_uninstall' => ! empty( $settings['remove_data_on_uninstall'] ),
		);
		update_option( TABFOLIO_OPTION_SETTINGS, $clean );
		return $clean;
	}

	/**
	 * Sanitise one tab definition.
	 *
	 * @param array $tab     Raw tab.
	 * @param int   $index   Fallback order.
	 * @return array|null
	 */
	public static function sanitize_tab( $tab, $index = 0 ) {
		if ( ! is_array( $tab ) ) {
			return null;
		}

		// Callers pass unslashed data (request handlers call wp_unslash() once).
		$title = isset( $tab['title'] ) && is_scalar( $tab['title'] ) ? sanitize_text_field( $tab['title'] ) : '';
		if ( '' === $title ) {
			return null;
		}

		$key = isset( $tab['id'] ) && is_scalar( $tab['id'] ) ? sanitize_key( $tab['id'] ) : '';
		if ( '' === $key ) {
			$key = 'tabfolio-' . substr( md5( $title . '|' . $index . '|' . wp_rand() ), 0, 8 );
		}

		return array(
			'id'       => $key,
			'title'    => $title,
			'content'  => isset( $tab['content'] ) && is_scalar( $tab['content'] ) ? wp_kses_post( $tab['content'] ) : '',
			'priority' => isset( $tab['priority'] ) ? (int) $tab['priority'] : ( 20 + $index ),
			'enabled'  => ! isset( $tab['enabled'] ) || ! empty( $tab['enabled'] ),
			'source'   => isset( $tab['source'] ) && is_scalar( $tab['source'] ) ? sanitize_key( $tab['source'] ) : 'custom',
		);
	}

	/**
	 * Sanitise a list of tabs.
	 *
	 * @param array $tabs Raw tabs.
	 * @return array
	 */
	public static function sanitize_tabs( $tabs ) {
		if ( is_string( $tabs ) ) {
			$decoded = json_decode( $tabs, true );
			$tabs    = is_array( $decoded ) ? $decoded : array();
		}
		if ( ! is_array( $tabs ) ) {
			return array();
		}

		$clean = array();
		$i     = 0;
		foreach ( $tabs as $tab ) {
			$tab = self::sanitize_tab( $tab, $i );
			if ( $tab ) {
				$clean[] = $tab;
			}
			$i++;
		}

		usort(
			$clean,
			static function ( $a, $b ) {
				return $a['priority'] <=> $b['priority'];
			}
		);

		return $clean;
	}

	/**
	 * Tabs saved on a single product.
	 *
	 * @param int $product_id Product ID.
	 * @return array
	 */
	public static function get_product_tabs( $product_id ) {
		$raw = get_post_meta( (int) $product_id, TABFOLIO_META_KEY, true );
		if ( '' === $raw || false === $raw ) {
			return array();
		}
		$tabs = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
		return self::sanitize_tabs( is_array( $tabs ) ? $tabs : array() );
	}

	/**
	 * Save tabs for a product.
	 *
	 * @param int   $product_id Product ID.
	 * @param array $tabs       Raw tabs.
	 * @return array Saved tabs.
	 */
	public static function save_product_tabs( $product_id, $tabs ) {
		$clean = self::sanitize_tabs( $tabs );
		update_post_meta( (int) $product_id, TABFOLIO_META_KEY, wp_json_encode( $clean ) );
		return $clean;
	}

	/**
	 * Global (reusable) tabs.
	 *
	 * @return array
	 */
	public static function get_global_tabs() {
		$raw = get_option( TABFOLIO_OPTION_GLOBAL, array() );
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$tabs = array();
		$i    = 0;
		foreach ( $raw as $entry ) {
			$tab = self::sanitize_tab( $entry, $i );
			$i++;
			if ( ! $tab ) {
				continue;
			}
			$entry             = (array) $entry;
			$tab['apply_all']  = ! empty( $entry['apply_all'] );
			$tab['categories'] = isset( $entry['categories'] ) && is_array( $entry['categories'] )
				? array_map( 'absint', $entry['categories'] )
				: array();
			$tabs[] = $tab;
		}
		return $tabs;
	}

	/**
	 * Save global tabs.
	 *
	 * @param array $tabs Raw tabs.
	 * @return array
	 */
	public static function save_global_tabs( $tabs ) {
		$clean = array();
		$i     = 0;
		foreach ( (array) $tabs as $tab ) {
			$one = self::sanitize_tab( $tab, $i );
			if ( ! $one ) {
				$i++;
				continue;
			}
			$one['apply_all']  = ! empty( $tab['apply_all'] );
			$one['categories'] = isset( $tab['categories'] ) && is_array( $tab['categories'] )
				? array_map( 'absint', $tab['categories'] )
				: array();
			$clean[] = $one;
			$i++;
		}
		update_option( TABFOLIO_OPTION_GLOBAL, $clean );
		return $clean;
	}

	/**
	 * Global tabs that apply to a given product.
	 *
	 * @param int $product_id Product ID.
	 * @return array
	 */
	public static function get_global_tabs_for_product( $product_id ) {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return array();
		}

		$product_cats = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'ids' ) );
		$product_cats = is_wp_error( $product_cats ) ? array() : array_map( 'absint', $product_cats );

		$out = array();
		foreach ( self::get_global_tabs() as $tab ) {
			if ( empty( $tab['enabled'] ) ) {
				continue;
			}
			if ( ! empty( $tab['apply_all'] ) ) {
				$out[] = $tab;
				continue;
			}
			if ( $tab['categories'] && array_intersect( $product_cats, $tab['categories'] ) ) {
				$out[] = $tab;
			}
		}
		return $out;
	}

	/**
	 * Every tab to render for a product: own tabs first, then global ones,
	 * with a per-product tab winning over a global tab that shares its id.
	 *
	 * @param int $product_id Product ID.
	 * @return array
	 */
	public static function get_tabs_for_product( $product_id ) {
		$own    = self::get_product_tabs( $product_id );
		$global = self::get_global_tabs_for_product( $product_id );

		$merged = array();
		foreach ( $own as $tab ) {
			$merged[ $tab['id'] ] = $tab;
		}
		foreach ( $global as $tab ) {
			$global_key = 'global-' . $tab['id'];
			if ( ! isset( $merged[ $global_key ] ) ) {
				$tab['id']      = $global_key;
				$merged[ $global_key ] = $tab;
			}
		}

		$tabs = array_values( $merged );
		usort(
			$tabs,
			static function ( $a, $b ) {
				return $a['priority'] <=> $b['priority'];
			}
		);
		return $tabs;
	}
}
