<?php
/**
 * Import tabs from the abandoned "Custom Product Tabs" plugins.
 *
 * Supported sources:
 *  - Custom Product Tabs for WooCommerce (YIKES): post meta yikes_woo_products_tabs,
 *    reusable tabs in option yikes_woo_reusable_products_tabs.
 *  - Custom Product Tabs Lite (SkyVerge): post meta
 *    _wc_custom_product_tabs_lite_product_tabs (JSON) and legacy frs_woo_product_tabs.
 *
 * @package TabFolio
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class TabFolio_Migrator
 */
class TabFolio_Migrator {

	const SOURCE_YIKES     = 'yikes';
	const SOURCE_SKYVERGE  = 'skyverge';

	/**
	 * Meta keys per source.
	 *
	 * @var array
	 */
	private static $meta_keys = array(
		self::SOURCE_YIKES    => array( 'yikes_woo_products_tabs' ),
		self::SOURCE_SKYVERGE => array( '_wc_custom_product_tabs_lite_product_tabs', 'frs_woo_product_tabs' ),
	);

	/**
	 * Plugin basenames of the legacy plugins.
	 *
	 * @var array
	 */
	private static $plugin_files = array(
		self::SOURCE_YIKES    => 'yikes-inc-easy-custom-woocommerce-product-tabs/yikes-inc-easy-custom-woocommerce-product-tabs.php',
		self::SOURCE_SKYVERGE => 'woocommerce-custom-product-tabs-lite/woocommerce-custom-product-tabs-lite.php',
	);

	/**
	 * Whether a legacy plugin is still active (its own tabs would render twice).
	 *
	 * @param string $source Source key.
	 * @return bool
	 */
	public static function is_source_active( $source ) {
		if ( ! isset( self::$plugin_files[ $source ] ) ) {
			return false;
		}
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		return is_plugin_active( self::$plugin_files[ $source ] );
	}

	/**
	 * Legacy sources that are still active.
	 *
	 * @return string[]
	 */
	public static function active_sources() {
		return array_values(
			array_filter(
				array_keys( self::$plugin_files ),
				array( __CLASS__, 'is_source_active' )
			)
		);
	}

	/**
	 * Products that hold tabs for a source.
	 *
	 * @param string $source Source key.
	 * @return int[]
	 */
	public static function find_product_ids( $source ) {
		global $wpdb;

		$keys = isset( self::$meta_keys[ $source ] ) ? self::$meta_keys[ $source ] : array();
		if ( ! $keys ) {
			return array();
		}

		$placeholders = implode( ',', array_fill( 0, count( $keys ), '%s' ) );
		$sql          = "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key IN ($placeholders)";

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off listing of legacy meta; placeholders are built from a fixed list.
		$ids = $wpdb->get_col( $wpdb->prepare( $sql, $keys ) );

		return array_map( 'absint', $ids );
	}

	/**
	 * Count importable products for a source.
	 *
	 * @param string $source Source key.
	 * @return int
	 */
	public static function count_products( $source ) {
		return count( self::find_product_ids( $source ) );
	}

	/**
	 * Convert one raw tab array of any source into TabFolio's shape.
	 *
	 * @param array  $tab    Raw tab.
	 * @param int    $index  Order.
	 * @param string $source Source key.
	 * @return array|null
	 */
	private static function convert_tab( $tab, $index, $source ) {
		if ( ! is_array( $tab ) ) {
			return null;
		}

		$title = '';
		foreach ( array( 'title', 'tab_title', 'name', 'tab_name' ) as $field ) {
			if ( ! empty( $tab[ $field ] ) ) {
				$title = $tab[ $field ];
				break;
			}
		}
		if ( '' === trim( (string) $title ) ) {
			return null;
		}

		$content = '';
		foreach ( array( 'content', 'tab_content' ) as $field ) {
			if ( isset( $tab[ $field ] ) ) {
				$content = $tab[ $field ];
				break;
			}
		}

		$id = '';
		foreach ( array( 'id', 'tab_slug', 'tab_id' ) as $field ) {
			if ( ! empty( $tab[ $field ] ) && is_string( $tab[ $field ] ) ) {
				$id = sanitize_key( $tab[ $field ] );
				break;
			}
		}

		return array(
			'title'    => $title,
			'content'  => $content,
			'priority' => isset( $tab['priority'] ) ? (int) $tab['priority'] : ( 20 + $index ),
			'id'       => $id,
			'enabled'  => true,
			'source'   => 'import-' . $source,
		);
	}

	/**
	 * Read the raw tab list of one product.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $source     Source key.
	 * @return array
	 */
	private static function read_product_tabs( $product_id, $source ) {
		$keys = isset( self::$meta_keys[ $source ] ) ? self::$meta_keys[ $source ] : array();
		foreach ( $keys as $key ) {
			$raw = get_post_meta( $product_id, $key, true );
			if ( empty( $raw ) ) {
				continue;
			}
			if ( is_string( $raw ) ) {
				$maybe = json_decode( $raw, true );
				if ( is_array( $maybe ) ) {
					$raw = $maybe;
				} elseif ( is_serialized( $raw ) ) {
					$raw = maybe_unserialize( $raw );
				}
			}
			if ( is_array( $raw ) && $raw ) {
				return $raw;
			}
		}
		return array();
	}

	/**
	 * Import product tabs.
	 *
	 * @param string $source    Source key.
	 * @param bool   $overwrite Replace tabs already saved by TabFolio.
	 * @param int    $limit     Max products per run (0 = all).
	 * @return array Report: imported, skipped, failed.
	 */
	public static function import_products( $source, $overwrite = false, $limit = 0 ) {
		$ids     = self::find_product_ids( $source );
		$report  = array(
			'imported' => 0,
			'skipped'  => 0,
			'failed'   => 0,
			'tabs'     => 0,
		);
		$counter = 0;

		foreach ( $ids as $product_id ) {
			if ( $limit && $counter >= $limit ) {
				break;
			}
			$counter++;

			if ( ! $overwrite && get_post_meta( $product_id, TABFOLIO_META_KEY, true ) ) {
				$report['skipped']++;
				continue;
			}

			$raw  = self::read_product_tabs( $product_id, $source );
			$tabs = array();
			$i    = 0;
			foreach ( $raw as $tab ) {
				$one = self::convert_tab( $tab, $i, $source );
				if ( $one ) {
					$tabs[] = $one;
				}
				$i++;
			}

			if ( ! $tabs ) {
				$report['skipped']++;
				continue;
			}

			$saved = TabFolio_Store::save_product_tabs( $product_id, $tabs );
			if ( $saved ) {
				$report['imported']++;
				$report['tabs'] += count( $saved );
			} else {
				$report['failed']++;
			}
		}

		return $report;
	}

	/**
	 * Import the YIKES reusable tabs as TabFolio global tabs.
	 *
	 * @return array Report: imported, skipped.
	 */
	public static function import_global_tabs_yikes() {
		$raw     = get_option( 'yikes_woo_reusable_products_tabs', array() );
		$report  = array(
			'imported' => 0,
			'skipped'  => 0,
		);

		if ( ! is_array( $raw ) || ! $raw ) {
			return $report;
		}

		$existing = TabFolio_Store::get_global_tabs();
		$titles   = wp_list_pluck( $existing, 'title' );
		$to_add   = array();
		$i        = 0;

		foreach ( $raw as $entry ) {
			$tab = self::convert_tab( $entry, $i, self::SOURCE_YIKES );
			$i++;
			if ( ! $tab ) {
				$report['skipped']++;
				continue;
			}
			if ( in_array( $tab['title'], $titles, true ) ) {
				$report['skipped']++;
				continue;
			}

			$categories = array();
			if ( ! empty( $entry['taxonomies'] ) && is_array( $entry['taxonomies'] ) ) {
				foreach ( $entry['taxonomies'] as $term ) {
					$term_obj = is_numeric( $term ) ? get_term( (int) $term, 'product_cat' ) : get_term_by( 'slug', $term, 'product_cat' );
					if ( $term_obj && ! is_wp_error( $term_obj ) ) {
						$categories[] = (int) $term_obj->term_id;
					}
				}
			}

			$tab['categories'] = $categories;
			$tab['apply_all']  = ( ! empty( $entry['global_tab'] ) ) || ! $categories;
			$to_add[]          = $tab;
		}

		if ( $to_add ) {
			TabFolio_Store::save_global_tabs( array_merge( $existing, $to_add ) );
			$report['imported'] = count( $to_add );
		}

		return $report;
	}
}
