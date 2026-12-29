<?php
/**
 * Pro boundary.
 *
 * All Pro code is delivered as a separate premium package by Freemius, so the
 * free plugin in the WordPress.org directory stays fully functional on its own
 * and contains no locked code. Pro features register themselves through the
 * `tabfolio_feature_enabled` filter below.
 *
 * @package TabFolio
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class TabFolio_Pro
 */
class TabFolio_Pro {

	/**
	 * Features that only exist in the Pro package.
	 *
	 * @return string[]
	 */
	public static function features() {
		return array(
			'layouts_accordion',
			'layouts_vertical',
			'rules_attribute',
			'schema_faq',
			'ai_writer',
			'tab_templates',
			'csv_import_export',
			'wp_all_import',
		);
	}

	/**
	 * Whether a Pro feature is available.
	 *
	 * @param string $feature Feature key.
	 * @return bool
	 */
	public static function has( $feature ) {
		if ( ! in_array( $feature, self::features(), true ) ) {
			return true;
		}

		return (bool) apply_filters( 'tabfolio_feature_enabled', false, $feature );
	}

	/**
	 * Whether the Pro package is active.
	 *
	 * @return bool
	 */
	public static function is_active() {
		return (bool) apply_filters( 'tabfolio_is_pro', false );
	}
}
