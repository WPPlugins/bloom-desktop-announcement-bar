<?php
/**
 * Uninstall handler.
 *
 * Data is only removed when "Delete all banners and settings when the plugin
 * is deleted" is enabled in the plugin settings, so banners survive an
 * accidental uninstall.
 *
 * @package Bloom_Desktop_Announcement_Bar
 */

// Exit if not called by WordPress during uninstall.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$bloom_desktop_announcement_bar_settings = get_option( 'bloom_desktop_announcement_bar_settings', array() );

if ( empty( $bloom_desktop_announcement_bar_settings['delete_data_on_uninstall'] ) ) {
	return;
}

$bloom_desktop_announcement_bar_ids = get_posts(
	array(
		'post_type'   => 'bloom_desktop_banner',
		'post_status' => array_keys( get_post_stati() ),
		'numberposts' => -1,
		'fields'      => 'ids',
	)
);

foreach ( $bloom_desktop_announcement_bar_ids as $bloom_desktop_announcement_bar_id ) {
	wp_delete_post( $bloom_desktop_announcement_bar_id, true );
}

delete_option( 'bloom_desktop_announcement_bar_settings' );
