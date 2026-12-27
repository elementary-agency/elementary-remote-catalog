<?php
/**
 * Uninstall handler for Elementary Remote Catalog.
 *
 * Clears scheduled WP-Cron hooks and optionally removes catalog posts/metadata
 * when explicitly opted in via option or constant.
 *
 * @package ElementaryRemoteCatalog
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

wp_clear_scheduled_hook( 'elementary_rc_cron_sync' );

$elementary_rc_remove_data = (bool) get_option( 'elementary_rc_delete_data_on_uninstall', false )
	|| ( defined( 'ELEMENTARY_RC_REMOVE_ALL_DATA' ) && ELEMENTARY_RC_REMOVE_ALL_DATA );

if ( $elementary_rc_remove_data ) {
	do {
		$elementary_rc_ids = get_posts(
			array(
				'post_type'      => 'elementary_rc',
				'post_status'    => 'any',
				'posts_per_page' => 50,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);

		if ( empty( $elementary_rc_ids ) ) {
			break;
		}

		foreach ( $elementary_rc_ids as $elementary_rc_id ) {
			wp_delete_post( (int) $elementary_rc_id, true );
		}
	} while ( count( $elementary_rc_ids ) === 50 );

	delete_option( 'elementary_rc_delete_data_on_uninstall' );
}