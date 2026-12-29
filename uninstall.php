<?php
/**
 * Uninstall: remove TabFolio data.
 *
 * Product tabs and global tabs are deleted only when the shop owner confirms
 * the "Remove all data" option, so an accidental delete does not lose content.
 *
 * @package TabFolio
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$tabfolio_settings = get_option( 'tabfolio_settings', array() );

if ( ! is_array( $tabfolio_settings ) || empty( $tabfolio_settings['remove_data_on_uninstall'] ) ) {
	return;
}

delete_post_meta_by_key( '_tabfolio_tabs' );
delete_option( 'tabfolio_global_tabs' );
delete_option( 'tabfolio_settings' );
