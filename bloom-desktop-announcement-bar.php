<?php
/**
 * Plugin Name: Bloom Desktop Announcement Bar
 * Plugin URI: https://bloomdesktop.com/products/wordpress-plugins/announcement-bar
 * Description: Add a fully customizable announcement bar or sticky banner anywhere on your site: buttons, icons, countdown, scheduling and more. All free.
 * Version: 1.0.0
 * Requires at least: 5.9
 * Requires PHP: 7.4
 * Author: Bloom Desktop Ltd
 * Author URI: https://bloomdesktop.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: bloom-desktop-announcement-bar
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants.
define( 'BLOOM_DESKTOP_ANNOUNCEMENT_BAR_VERSION', '1.0.0' );
define( 'BLOOM_DESKTOP_ANNOUNCEMENT_BAR_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'BLOOM_DESKTOP_ANNOUNCEMENT_BAR_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'BLOOM_DESKTOP_ANNOUNCEMENT_BAR_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Main Bloom Desktop Announcement Bar Class
 */
class Bloom_Desktop_Announcement_Bar {

	/**
	 * Instance of this class.
	 *
	 * @var object
	 */
	protected static $instance = null;

	/**
	 * Initialize the plugin.
	 */
	private function __construct() {
		$this->load_dependencies();
		$this->init_hooks();
	}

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
	 * Load required dependencies.
	 */
	private function load_dependencies() {
		require_once BLOOM_DESKTOP_ANNOUNCEMENT_BAR_PLUGIN_DIR . 'includes/class-banner.php';
		require_once BLOOM_DESKTOP_ANNOUNCEMENT_BAR_PLUGIN_DIR . 'includes/class-post-types.php';
		require_once BLOOM_DESKTOP_ANNOUNCEMENT_BAR_PLUGIN_DIR . 'includes/class-fields.php';
		require_once BLOOM_DESKTOP_ANNOUNCEMENT_BAR_PLUGIN_DIR . 'includes/class-shortcode.php';
		require_once BLOOM_DESKTOP_ANNOUNCEMENT_BAR_PLUGIN_DIR . 'includes/class-display.php';
		require_once BLOOM_DESKTOP_ANNOUNCEMENT_BAR_PLUGIN_DIR . 'includes/class-editor.php';
		require_once BLOOM_DESKTOP_ANNOUNCEMENT_BAR_PLUGIN_DIR . 'includes/class-gutenberg-block.php';
		require_once BLOOM_DESKTOP_ANNOUNCEMENT_BAR_PLUGIN_DIR . 'includes/class-settings.php';
	}

	/**
	 * Initialize WordPress hooks.
	 */
	private function init_hooks() {
		$this->init_components();

		// Add settings link on plugin page.
		add_filter( 'plugin_action_links_' . BLOOM_DESKTOP_ANNOUNCEMENT_BAR_PLUGIN_BASENAME, array( $this, 'add_settings_link' ) );
	}

	/**
	 * Initialize plugin components.
	 */
	public function init_components() {
		Bloom_Desktop_Announcement_Bar_Post_Types::get_instance();
		Bloom_Desktop_Announcement_Bar_Shortcode::get_instance();
		Bloom_Desktop_Announcement_Bar_Display::get_instance();
		Bloom_Desktop_Announcement_Bar_Editor::get_instance();
		Bloom_Desktop_Announcement_Bar_Gutenberg_Block::get_instance();
		Bloom_Desktop_Announcement_Bar_Settings::get_instance();
	}

	/**
	 * Add settings link to plugin actions.
	 *
	 * @param array $links Existing plugin action links.
	 * @return array Modified plugin action links.
	 */
	public function add_settings_link( $links ) {
		$settings_link = '<a href="' . esc_url( Bloom_Desktop_Announcement_Bar_Settings::get_page_url() ) . '">' . __( 'Settings', 'bloom-desktop-announcement-bar' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}
}

/**
 * Initialize the plugin.
 */
function bloom_desktop_announcement_bar_init() {
	return Bloom_Desktop_Announcement_Bar::get_instance();
}

// Start the plugin.
bloom_desktop_announcement_bar_init();
