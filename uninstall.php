<?php
/**
 * Cleanup when the plugin is deleted.
 *
 * Options are always removed. Projects, project types, technologies and clients are content: they are deleted only
 * when the administrator ticked "Delete every project..." in the settings.
 *
 * @package Projectarium
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Cleans the current site.
 *
 * @return void
 */
function projectarium_uninstall_site() {
	global $wpdb;
	$settings = get_option( 'projectarium_settings' );
	if ( is_array( $settings ) && ! empty( $settings['delete_data'] ) ) {
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- the post type and taxonomies are no longer registered.
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", 'projectarium' ) );
		foreach ( $ids as $id ) {
			wp_delete_post( (int) $id, true );
		}
		foreach ( array( 'projectarium_type', 'projectarium_tag', 'projectarium_client' ) as $taxonomy ) {
			$terms = $wpdb->get_col( $wpdb->prepare( "SELECT t.term_id FROM {$wpdb->terms} t INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id WHERE tt.taxonomy = %s", $taxonomy ) );
			foreach ( $terms as $term_id ) {
				$wpdb->delete( $wpdb->termmeta, array( 'term_id' => (int) $term_id ) );
				$wpdb->delete(
					$wpdb->term_taxonomy,
					array(
						'term_id'  => (int) $term_id,
						'taxonomy' => $taxonomy,
					)
				);
				$wpdb->delete( $wpdb->terms, array( 'term_id' => (int) $term_id ) );
			}
			delete_option( $taxonomy . '_children' );
		}
		// phpcs:enable
		delete_option( 'projectarium_jetpack_migration' );
		delete_option( 'projectarium_link_buttons_migration' );
	}
	// The record of a Jetpack migration stays with the content: reinstalling the plugin can still revert it.
	foreach ( array( 'projectarium_settings', 'projectarium_flush_rewrite', 'projectarium_polylang_defaults', 'projectarium_link_buttons_lock', 'projectarium_link_buttons_retry' ) as $option ) {
		delete_option( $option );
	}
}

if ( is_multisite() ) {
	$projectarium_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $projectarium_sites as $projectarium_site_id ) {
		switch_to_blog( $projectarium_site_id );
		projectarium_uninstall_site();
		restore_current_blog();
	}
} else {
	projectarium_uninstall_site();
}
