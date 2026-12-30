<?php
/**
 * Gutenberg Block
 *
 * @package Bloom_Desktop_Announcement_Bar
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Bloom_Desktop_Announcement_Bar_Gutenberg_Block
 */
class Bloom_Desktop_Announcement_Bar_Gutenberg_Block {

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
		// After the frontend stylesheet is registered, so the editor can use it.
		add_action( 'init', array( $this, 'register_block' ), 20 );
	}

	/**
	 * Register the block.
	 */
	public function register_block() {
		// Check if Block Editor is available.
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		// Register block with server-side rendering.
		register_block_type(
			'bloom-desktop/banner',
			array(
				'attributes'      => array(
					'bannerId' => array(
						'type'    => 'number',
						'default' => 0,
					),
					// Only set for the preview in the block inserter.
					'isExample' => array(
						'type'    => 'boolean',
						'default' => false,
					),
				),
				'editor_style'    => 'bloom-desktop-announcement-bar',
				'render_callback' => array( $this, 'render_block' ),
			)
		);

		// Enqueue block editor assets.
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_block_editor_assets' ) );
	}

	/**
	 * Enqueue the block editor script.
	 */
	public function enqueue_block_editor_assets() {
		$ver = ( defined( 'WP_DEBUG' ) && WP_DEBUG ) ? time() : BLOOM_DESKTOP_ANNOUNCEMENT_BAR_VERSION;

		wp_enqueue_script(
			'bloom-desktop-announcement-bar-block-editor',
			BLOOM_DESKTOP_ANNOUNCEMENT_BAR_PLUGIN_URL . 'assets/js/block-editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
			$ver,
			true
		);

		// Loads the language pack strings used by wp.i18n in the block editor script.
		wp_set_script_translations( 'bloom-desktop-announcement-bar-block-editor', 'bloom-desktop-announcement-bar' );

		wp_localize_script(
			'bloom-desktop-announcement-bar-block-editor',
			'bloomDesktopAnnouncementBarBlockData',
			array(
				'title'        => __( 'Bloom Desktop Banner', 'bloom-desktop-announcement-bar' ),
				'description'  => __( 'Show one of your Bloom Desktop banners inside the page.', 'bloom-desktop-announcement-bar' ),
				'icon'         => 'megaphone',
				'category'     => 'widgets',
				'banners'      => $this->get_banners(),
				'addBannerUrl' => admin_url( 'post-new.php?post_type=' . Bloom_Desktop_Announcement_Bar_Banner::POST_TYPE ),
				'editUrl'      => admin_url( 'post.php?action=edit&post=' ),
			)
		);
	}

	/**
	 * Get the banners offered in the block.
	 *
	 * @return array Banners with id, title and whether they also show on their own.
	 */
	private function get_banners() {
		$posts = get_posts(
			array(
				'post_type'   => Bloom_Desktop_Announcement_Bar_Banner::POST_TYPE,
				'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'numberposts' => 500,
				'orderby'     => 'title',
				'order'       => 'ASC',
			)
		);

		$banners = array();
		foreach ( $posts as $post ) {
			// Drafts and private banners are only offered to the people who can edit them.
			if ( 'publish' !== $post->post_status && ! current_user_can( 'edit_post', $post->ID ) ) {
				continue;
			}

			$title = Bloom_Desktop_Announcement_Bar_Banner::name( $post->post_title, $post->post_content, $post->ID );
			if ( 'publish' !== $post->post_status ) {
				/* translators: 1: banner name, 2: post status, such as Draft */
				$title = sprintf( __( '%1$s (%2$s)', 'bloom-desktop-announcement-bar' ), $title, get_post_status_object( $post->post_status )->label );
			}

			$banner = Bloom_Desktop_Announcement_Bar_Banner::get( $post );

			$banners[] = array(
				'id'     => $post->ID,
				'title'  => $title,
				'manual' => ! Bloom_Desktop_Announcement_Bar_Banner::is_automatic( $banner['options'] ),
				// Where it shows on its own, in words.
				'where'  => Bloom_Desktop_Announcement_Bar_Banner::describe_pages( $banner['options'] ),
			);
		}

		return $banners;
	}

	/**
	 * Render the block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string Block HTML.
	 */
	public function render_block( $attributes ) {
		if ( empty( $attributes['bannerId'] ) ) {
			return '';
		}

		// Render through the shortcode handler directly, so attribute values
		// are never parsed as shortcode text.
		return Bloom_Desktop_Announcement_Bar_Shortcode::get_instance()->render_shortcode(
			array( 'id' => absint( $attributes['bannerId'] ) )
		);
	}
}
