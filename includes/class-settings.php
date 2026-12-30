<?php
/**
 * Plugin Settings Page
 *
 * @package Bloom_Desktop_Announcement_Bar
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Bloom_Desktop_Announcement_Bar_Settings
 */
class Bloom_Desktop_Announcement_Bar_Settings {

	/**
	 * Name of the option, and of the array its fields are sent in.
	 */
	const OPTION = 'bloom_desktop_announcement_bar_settings';

	/**
	 * Instance of this class.
	 *
	 * @var object
	 */
	protected static $instance = null;

	/**
	 * Hook suffix of the settings page.
	 *
	 * @var string
	 */
	private $page_hook = '';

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
	 * Get the URL of the settings page.
	 *
	 * @param array $args Optional query arguments to add.
	 * @return string Settings page URL.
	 */
	public static function get_page_url( $args = array() ) {
		$args = array_merge(
			array(
				'post_type' => Bloom_Desktop_Announcement_Bar_Banner::POST_TYPE,
				'page'      => 'bloom-desktop-announcement-bar',
			),
			$args
		);
		return add_query_arg( $args, admin_url( 'edit.php' ) );
	}

	/**
	 * Initialize the class.
	 */
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'add_settings_page' ), 20 );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Enqueue admin assets.
	 *
	 * @param string $hook Current admin page.
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( $this->page_hook !== $hook ) {
			return;
		}

		$ver = ( defined( 'WP_DEBUG' ) && WP_DEBUG ) ? time() : BLOOM_DESKTOP_ANNOUNCEMENT_BAR_VERSION;

		wp_enqueue_style(
			'bloom-desktop-announcement-bar-admin',
			BLOOM_DESKTOP_ANNOUNCEMENT_BAR_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			$ver
		);

		self::enqueue_color_pickers();

		// The live preview uses the same styles and script as the site.
		wp_enqueue_style( 'bloom-desktop-announcement-bar' );
		wp_enqueue_script( 'bloom-desktop-announcement-bar' );

		Bloom_Desktop_Announcement_Bar_Editor::enqueue_admin_banner_script(
			array(
				'postId'       => 0,
				'field'        => self::OPTION,
				// The look as the plugin ships it: what "Reset to defaults" puts back.
				'lookDefaults' => array_intersect_key( Bloom_Desktop_Announcement_Bar_Banner::base_options(), array_flip( Bloom_Desktop_Announcement_Bar_Banner::look_keys() ) ),
			)
		);
	}

	/**
	 * Enqueue the WordPress color picker with the plugin's additions (Done
	 * button, Escape to close).
	 */
	public static function enqueue_color_pickers() {
		$ver = ( defined( 'WP_DEBUG' ) && WP_DEBUG ) ? time() : BLOOM_DESKTOP_ANNOUNCEMENT_BAR_VERSION;

		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script(
			'bloom-desktop-announcement-bar-colors',
			BLOOM_DESKTOP_ANNOUNCEMENT_BAR_PLUGIN_URL . 'assets/js/admin-colors.js',
			array( 'wp-color-picker' ),
			$ver,
			true
		);
		wp_add_inline_script(
			'bloom-desktop-announcement-bar-colors',
			'window.bloomDesktopAnnouncementBarColorsI18n = ' . wp_json_encode(
				array(
					'done' => __( 'Done', 'bloom-desktop-announcement-bar' ),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Add settings page under the Banners menu.
	 */
	public function add_settings_page() {
		$this->page_hook = add_submenu_page(
			'edit.php?post_type=' . Bloom_Desktop_Announcement_Bar_Banner::POST_TYPE,
			__( 'Banner Settings', 'bloom-desktop-announcement-bar' ),
			__( 'Settings', 'bloom-desktop-announcement-bar' ),
			'manage_options',
			'bloom-desktop-announcement-bar',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register plugin settings.
	 */
	public function register_settings() {
		register_setting(
			'bloom_desktop_announcement_bar_settings_group',
			self::OPTION,
			array( $this, 'sanitize_settings' )
		);
	}

	/**
	 * Sanitize settings before saving.
	 *
	 * @param array $input Raw input data.
	 * @return array Sanitized data.
	 */
	public function sanitize_settings( $input ) {
		$input = is_array( $input ) ? $input : array();

		// The look for new banners uses the same rules as the options of a banner.
		$look      = Bloom_Desktop_Announcement_Bar_Banner::sanitize_options( $input );
		$sanitized = array_intersect_key( $look, array_flip( Bloom_Desktop_Announcement_Bar_Banner::look_keys() ) );

		$sanitized['enabled']                  = ! empty( $input['enabled'] );
		$sanitized['render_shortcodes']        = ! empty( $input['render_shortcodes'] );
		$sanitized['delete_data_on_uninstall'] = ! empty( $input['delete_data_on_uninstall'] );

		return $sanitized;
	}

	/**
	 * Render settings page with tabs.
	 */
	public function render_settings_page() {
		// Check user capabilities.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = get_option( self::OPTION, array() );
		$look     = array_merge( Bloom_Desktop_Announcement_Bar_Banner::base_options(), Bloom_Desktop_Announcement_Bar_Banner::settings_look() );

		$enabled             = isset( $settings['enabled'] ) ? ! empty( $settings['enabled'] ) : true;
		$render_shortcodes   = isset( $settings['render_shortcodes'] ) ? ! empty( $settings['render_shortcodes'] ) : true;
		$delete_on_uninstall = ! empty( $settings['delete_data_on_uninstall'] );

		$sample = array(
			'id'       => 0,
			'title'    => '',
			'status'   => 'publish',
			'text'     => Bloom_Desktop_Announcement_Bar_Banner::default_text(),
			'modified' => 0,
			'options'  => array_merge( Bloom_Desktop_Announcement_Bar_Banner::default_options(), Bloom_Desktop_Announcement_Bar_Banner::settings_look() ),
		);

		// Outside the Settings menu WordPress does not print the "Settings saved" notice itself.
		settings_errors();
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<nav class="nav-tab-wrapper">
				<a href="#tab-general" class="nav-tab bloom-desktop-tab-link"><?php esc_html_e( 'General', 'bloom-desktop-announcement-bar' ); ?></a>
				<a href="#tab-layout" class="nav-tab bloom-desktop-tab-link"><?php esc_html_e( 'Layout &amp; Styles', 'bloom-desktop-announcement-bar' ); ?></a>
				<a href="#tab-guide" class="nav-tab bloom-desktop-tab-link"><?php esc_html_e( 'Guide', 'bloom-desktop-announcement-bar' ); ?></a>
			</nav>

			<form action="options.php" method="post" class="bloom-desktop-settings-form">
				<?php settings_fields( 'bloom_desktop_announcement_bar_settings_group' ); ?>

				<!-- Tab: General -->
				<div id="tab-general" class="bloom-desktop-tab-panel">

					<div class="bloom-desktop-card">
						<h3><?php esc_html_e( 'Banners on the site', 'bloom-desktop-announcement-bar' ); ?></h3>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><?php esc_html_e( 'Show banners', 'bloom-desktop-announcement-bar' ); ?></th>
								<td>
									<label>
										<input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[enabled]" value="1" <?php checked( $enabled ); ?> />
										<?php esc_html_e( 'Show published banners on the site', 'bloom-desktop-announcement-bar' ); ?>
									</label>
									<p class="description"><?php esc_html_e( 'Turn off to hide every banner at once, without unpublishing them. Banners added with a block or shortcode keep showing.', 'bloom-desktop-announcement-bar' ); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Shortcodes', 'bloom-desktop-announcement-bar' ); ?></th>
								<td>
									<label>
										<input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[render_shortcodes]" value="1" <?php checked( $render_shortcodes ); ?> />
										<?php esc_html_e( 'Run shortcodes typed in the banner text (icons, prices, other plugins)', 'bloom-desktop-announcement-bar' ); ?>
									</label>
									<p class="description"><?php esc_html_e( 'Turn off to show them as plain text.', 'bloom-desktop-announcement-bar' ); ?></p>
								</td>
							</tr>
						</table>
					</div>

					<div class="bloom-desktop-card">
						<h3><?php esc_html_e( 'Plugin data', 'bloom-desktop-announcement-bar' ); ?></h3>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><?php esc_html_e( 'On uninstall', 'bloom-desktop-announcement-bar' ); ?></th>
								<td>
									<label>
										<input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[delete_data_on_uninstall]" value="1" <?php checked( $delete_on_uninstall ); ?> />
										<?php esc_html_e( 'Delete all banners and settings when the plugin is deleted', 'bloom-desktop-announcement-bar' ); ?>
									</label>
									<p class="description"><?php esc_html_e( 'Off by default, so your banners survive if the plugin is removed by mistake. Deactivating never deletes anything.', 'bloom-desktop-announcement-bar' ); ?></p>
								</td>
							</tr>
						</table>
					</div>
				</div>

				<!-- Tab: Layout & Styles -->
				<div id="tab-layout" class="bloom-desktop-tab-panel bloom-desktop-tab-panel--wide">
					<div class="bloom-desktop-card">
						<div class="bloom-desktop-announcement-bar-look-head">
							<div>
								<h3><?php esc_html_e( 'Look of new banners', 'bloom-desktop-announcement-bar' ); ?></h3>
								<p><?php esc_html_e( 'New banners start with this look, so they all match. Each banner can then change it in its Design box; existing banners are not affected.', 'bloom-desktop-announcement-bar' ); ?></p>
							</div>
							<div class="bloom-desktop-announcement-bar-reset">
								<button type="button" class="button" data-action="reset-look">
									<span class="dashicons dashicons-image-rotate" aria-hidden="true"></span>
									<?php esc_html_e( 'Reset to defaults', 'bloom-desktop-announcement-bar' ); ?>
								</button>
								<span class="bloom-desktop-announcement-bar-reset-status description" role="status"></span>
							</div>
						</div>

						<div class="bloom-desktop-announcement-bar-look-layout">
							<div class="bloom-desktop-announcement-bar-look">
								<?php Bloom_Desktop_Announcement_Bar_Fields::look( self::OPTION, $look ); ?>
							</div>
							<?php
							Bloom_Desktop_Announcement_Bar_Fields::preview_box(
								$sample,
								__( 'Changes show here as you make them. Click Save Changes to keep them.', 'bloom-desktop-announcement-bar' )
							);
							?>
						</div>
					</div>

					<div class="notice notice-info inline bloom-desktop-tab-note">
						<p><?php esc_html_e( 'Need more control? Every color and spacing is a CSS variable; see the CSS section of the Guide tab.', 'bloom-desktop-announcement-bar' ); ?></p>
					</div>
				</div>

				<div id="bloom-desktop-save-btn">
					<?php submit_button(); ?>
				</div>
			</form>

			<!-- Tab: Guide -->
			<div id="tab-guide" class="bloom-desktop-tab-panel">
				<?php $this->render_guide(); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the Guide tab.
	 */
	private function render_guide() {
		?>
		<div class="bloom-desktop-guide">

			<div class="bloom-desktop-guide-intro">
				<h2><?php esc_html_e( 'How to use Bloom Desktop Announcement Bar', 'bloom-desktop-announcement-bar' ); ?></h2>
				<p><?php esc_html_e( 'Write a banner once, choose where and when it shows, and publish. You can have as many banners as you like.', 'bloom-desktop-announcement-bar' ); ?></p>
			</div>

			<div class="bloom-desktop-guide-grid">
				<div class="bloom-desktop-card">
					<span class="bloom-desktop-guide-tag"><?php esc_html_e( 'Step 1', 'bloom-desktop-announcement-bar' ); ?></span>
					<h3><?php esc_html_e( 'Write it', 'bloom-desktop-announcement-bar' ); ?></h3>
					<ol>
						<li>
							<?php
							printf(
								/* translators: %s: link to the Add New Banner screen */
								esc_html__( 'Go to %s.', 'bloom-desktop-announcement-bar' ),
								'<a href="' . esc_url( admin_url( 'post-new.php?post_type=' . Bloom_Desktop_Announcement_Bar_Banner::POST_TYPE ) ) . '">' . esc_html__( 'Banners → Add New Banner', 'bloom-desktop-announcement-bar' ) . '</a>'
							);
							?>
						</li>
						<li><?php esc_html_e( 'Write the text, and add up to two buttons, an icon or image, and a countdown.', 'bloom-desktop-announcement-bar' ); ?></li>
						<li><?php esc_html_e( 'Pick a style and colors. The preview shows every change, on a computer or a phone.', 'bloom-desktop-announcement-bar' ); ?></li>
					</ol>
				</div>

				<div class="bloom-desktop-card">
					<span class="bloom-desktop-guide-tag"><?php esc_html_e( 'Step 2', 'bloom-desktop-announcement-bar' ); ?></span>
					<h3><?php esc_html_e( 'Choose where and when', 'bloom-desktop-announcement-bar' ); ?></h3>
					<ul>
						<li><?php esc_html_e( 'At the top of every page, always visible, at the bottom of the screen, or inside an element of your theme.', 'bloom-desktop-announcement-bar' ); ?></li>
						<li><?php esc_html_e( 'On every page, the homepage only, some pages, or all but some.', 'bloom-desktop-announcement-bar' ); ?></li>
						<li><?php esc_html_e( 'From a start date to an end date, for everyone or only logged-in users or visitors.', 'bloom-desktop-announcement-bar' ); ?></li>
						<li><?php esc_html_e( 'Publish. Banners show newest first when several share a position.', 'bloom-desktop-announcement-bar' ); ?></li>
					</ul>
				</div>
			</div>

			<div class="bloom-desktop-card">
				<h3><?php esc_html_e( 'Inside a page', 'bloom-desktop-announcement-bar' ); ?></h3>
				<p><?php esc_html_e( 'In "Where it shows", choose "Only where I add it". Then, in the block editor, click + and search for "bloom" to add the Bloom Desktop Banner block. In page builders (Elementor, Divi, WPBakery...), widgets or the classic editor, paste the shortcode shown on the banner:', 'bloom-desktop-announcement-bar' ); ?></p>
				<code class="bloom-desktop-code">[bloom_desktop_banner id="123"]</code>
			</div>

			<div class="bloom-desktop-card">
				<h3><?php esc_html_e( 'Accessibility', 'bloom-desktop-announcement-bar' ); ?></h3>
				<ul>
					<li><?php esc_html_e( 'Each banner is a named page region, so screen reader users can find it or skip it. Give it a name in its Content box.', 'bloom-desktop-announcement-bar' ); ?></li>
					<li><?php esc_html_e( 'The close button is a real button with a visible focus ring, reachable with the keyboard. After closing, the focus moves to the page content.', 'bloom-desktop-announcement-bar' ); ?></li>
					<li><?php esc_html_e( 'The preview warns when the colors are hard to read and fixes them in one click.', 'bloom-desktop-announcement-bar' ); ?></li>
					<li><?php esc_html_e( 'Links are underlined, buttons and the close button are at least 44 px tall on phones, and animations are off for visitors who ask for less motion.', 'bloom-desktop-announcement-bar' ); ?></li>
					<li><?php esc_html_e( 'Screen readers hear the end date of a countdown, not a number changing every second.', 'bloom-desktop-announcement-bar' ); ?></li>
				</ul>
			</div>

			<div class="bloom-desktop-card">
				<h3><?php esc_html_e( 'Caching plugins', 'bloom-desktop-announcement-bar' ); ?></h3>
				<p><?php esc_html_e( 'Closed banners, end dates and countdowns are handled in the visitor\'s browser, so they work on cached pages. A banner that starts later, or a change to the pages a banner shows on, appears once the cache is cleared.', 'bloom-desktop-announcement-bar' ); ?></p>
			</div>

			<div class="bloom-desktop-card">
				<h3><?php esc_html_e( 'Customizing with CSS', 'bloom-desktop-announcement-bar' ); ?></h3>
				<p><?php esc_html_e( 'Add CSS in Appearance → Customize → Additional CSS (classic themes) or Appearance → Editor → Styles → Additional CSS (block themes). Colors and sizes are CSS variables:', 'bloom-desktop-announcement-bar' ); ?></p>
				<code class="bloom-desktop-code bloom-desktop-code--block">.bloom-desktop-banner {
	--bloom-desktop-banner-bg: #0f766e;
	--bloom-desktop-banner-text: #ffffff;
	--bloom-desktop-banner-radius: 12px;
	--bloom-desktop-banner-z-index: 1000;
}</code>
				<p><?php esc_html_e( 'Main classes:', 'bloom-desktop-announcement-bar' ); ?></p>
				<ul>
					<li><code>.bloom-desktop-banner</code> — <?php esc_html_e( 'the whole banner; #bloom-desktop-banner-123-1 is one banner', 'bloom-desktop-announcement-bar' ); ?></li>
					<li><code>.bloom-desktop-banner--top</code>, <code>--sticky</code>, <code>--bottom</code>, <code>--inline</code> — <?php esc_html_e( 'by position', 'bloom-desktop-announcement-bar' ); ?></li>
					<li><code>.bloom-desktop-banner-text</code>, <code>.bloom-desktop-banner-countdown</code> — <?php esc_html_e( 'text and countdown', 'bloom-desktop-announcement-bar' ); ?></li>
					<li><code>.bloom-desktop-banner-button</code>, <code>--primary</code>, <code>--outline</code>, <code>--link</code> — <?php esc_html_e( 'buttons', 'bloom-desktop-announcement-bar' ); ?></li>
					<li><code>.bloom-desktop-banner-close</code> — <?php esc_html_e( 'the close button', 'bloom-desktop-announcement-bar' ); ?></li>
				</ul>
				<p><?php esc_html_e( 'If your theme has a fixed header that covers an "always visible" banner, raise the banner above it:', 'bloom-desktop-announcement-bar' ); ?></p>
				<code class="bloom-desktop-code bloom-desktop-code--block">.bloom-desktop-banner--sticky {
	--bloom-desktop-banner-z-index: 100000;
}</code>
			</div>
		</div>
		<?php
	}
}
