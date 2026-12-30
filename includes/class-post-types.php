<?php
/**
 * Register Custom Post Types
 *
 * @package Bloom_Desktop_Announcement_Bar
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Bloom_Desktop_Announcement_Bar_Post_Types
 */
class Bloom_Desktop_Announcement_Bar_Post_Types {

	/**
	 * Instance of this class.
	 *
	 * @var object
	 */
	protected static $instance = null;

	/**
	 * Return an instance of this class.
	 *
	 * @return object A single instance of this class.
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Initialize the class.
	 */
	private function __construct() {
		add_action( 'init', array( $this, 'register_banners_post_type' ) );
	}

	/**
	 * Register the Banners custom post type.
	 */
	public function register_banners_post_type() {
		$labels = array(
			'name'               => _x( 'Banners', 'Post Type General Name', 'bloom-desktop-announcement-bar' ),
			'singular_name'      => _x( 'Banner', 'Post Type Singular Name', 'bloom-desktop-announcement-bar' ),
			'menu_name'          => __( 'Banners', 'bloom-desktop-announcement-bar' ),
			'name_admin_bar'     => __( 'Banner', 'bloom-desktop-announcement-bar' ),
			'add_new'            => __( 'Add New Banner', 'bloom-desktop-announcement-bar' ),
			'add_new_item'       => __( 'Add New Banner', 'bloom-desktop-announcement-bar' ),
			'new_item'           => __( 'New Banner', 'bloom-desktop-announcement-bar' ),
			'edit_item'          => __( 'Edit Banner', 'bloom-desktop-announcement-bar' ),
			'view_item'          => __( 'View Banner', 'bloom-desktop-announcement-bar' ),
			'view_items'         => __( 'View Banners', 'bloom-desktop-announcement-bar' ),
			'all_items'          => __( 'All Banners', 'bloom-desktop-announcement-bar' ),
			'search_items'       => __( 'Search Banners', 'bloom-desktop-announcement-bar' ),
			'not_found'          => __( 'No banners found', 'bloom-desktop-announcement-bar' ),
			'not_found_in_trash' => __( 'No banners found in Trash', 'bloom-desktop-announcement-bar' ),
		);

		$args = array(
			'label'               => __( 'Banners', 'bloom-desktop-announcement-bar' ),
			'description'         => __( 'Announcement banners', 'bloom-desktop-announcement-bar' ),
			'labels'              => $labels,
			'supports'            => array( 'title' ),
			'hierarchical'        => false,
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'menu_position'       => 22,
			'menu_icon'           => 'dashicons-megaphone',
			'show_in_admin_bar'   => true,
			'show_in_nav_menus'   => false,
			'can_export'          => true,
			'has_archive'         => false,
			'exclude_from_search' => true,
			'publicly_queryable'  => false,
			'show_in_rest'        => false,
			'rewrite'             => false,
			// Editors and administrators manage banners, as they do pages.
			'capability_type'     => 'page',
			'map_meta_cap'        => true,
		);

		register_post_type( Bloom_Desktop_Announcement_Bar_Banner::POST_TYPE, $args );
	}
}
