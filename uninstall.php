<?php
/**
 * Uninstall: removes the plugin's own option (the site defaults).
 *
 * The Motion settings of each element live inside that element's Bricks data,
 * which belongs to the page and is left untouched (Bricks ignores unknown keys).
 *
 * @package qaiyo-motion
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'qaimo_settings' );

if ( is_multisite() ) {
	$qaimo_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $qaimo_sites as $qaimo_site_id ) {
		switch_to_blog( (int) $qaimo_site_id );
		delete_option( 'qaimo_settings' );
		restore_current_blog();
	}
}
