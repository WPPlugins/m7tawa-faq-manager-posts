<?php
/**
 * Uninstall cleanup.
 *
 * @package M7tawa_FAQ_Manager_Posts
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) { exit; }

delete_option( 'm7tawafaq_settings' );
delete_option( 'm7tawafaq_settings_migration_version' );
delete_option( 'sffp_settings' ); // Legacy option from versions before 2.0.4.

$m7tawafaq_post_types = get_post_types( array(), 'names' );
$m7tawafaq_meta_keys  = array(
	'_m7tawafaq_faq_items',
	'_m7tawafaq_faq_options',
	'_sffp_faq_items', // Legacy post meta from versions before 2.0.4.
	'_sffp_faq_options', // Legacy post meta from versions before 2.0.4.
);

foreach ( $m7tawafaq_post_types as $m7tawafaq_post_type ) {
	foreach ( $m7tawafaq_meta_keys as $m7tawafaq_meta_key ) {
		do {
			$m7tawafaq_posts = get_posts(
				array(
					'post_type'              => $m7tawafaq_post_type,
					'post_status'            => 'any',
					'posts_per_page'         => 200,
					'fields'                 => 'ids',
					'orderby'                => 'ID',
					'order'                  => 'ASC',
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
					'meta_key'               => $m7tawafaq_meta_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				)
			);

			foreach ( $m7tawafaq_posts as $m7tawafaq_post_id ) {
				delete_post_meta( $m7tawafaq_post_id, $m7tawafaq_meta_key );
			}
		} while ( 200 === count( $m7tawafaq_posts ) );
	}
}
