<?php
/**
 * Banner Editor Screen
 *
 * @package Bloom_Desktop_Announcement_Bar
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Bloom_Desktop_Announcement_Bar_Editor
 *
 * The edit screen of a banner (preview, content, where and when, design,
 * shortcode) and the extras of the banner list: position, schedule and
 * shortcode columns, and the Duplicate action.
 */
class Bloom_Desktop_Announcement_Bar_Editor {

	/**
	 * Name of the array the banner options are sent in.
	 */
	const FIELD = 'bloom_desktop_announcement_bar';

	/**
	 * Name of the field the banner text is sent in.
	 */
	const TEXT_FIELD = 'bloom_desktop_announcement_bar_text';

	/**
	 * Entries listed of each content type before searching. Pages are all listed.
	 */
	const LISTED = 10;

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
		$post_type = Bloom_Desktop_Announcement_Bar_Banner::POST_TYPE;

		add_action( 'add_meta_boxes_' . $post_type, array( $this, 'add_banner_metaboxes' ) );
		add_action( 'save_post_' . $post_type, array( $this, 'save_banner' ), 10, 2 );
		add_filter( 'wp_insert_post_data', array( $this, 'save_text' ), 10, 2 );
		add_filter( 'enter_title_here', array( $this, 'title_placeholder' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
		add_filter( 'post_updated_messages', array( $this, 'updated_messages' ) );
		add_action( 'admin_notices', array( $this, 'disabled_notice' ) );

		add_filter( 'manage_' . $post_type . '_posts_columns', array( $this, 'list_columns' ) );
		add_action( 'manage_' . $post_type . '_posts_custom_column', array( $this, 'render_list_column' ), 10, 2 );
		add_filter( 'post_row_actions', array( $this, 'row_actions' ), 10, 2 );

		add_action( 'admin_post_bloom_desktop_announcement_bar_duplicate', array( $this, 'handle_duplicate' ) );
		add_action( 'wp_ajax_bloom_desktop_announcement_bar_preview', array( $this, 'ajax_preview' ) );
		add_action( 'wp_ajax_bloom_desktop_announcement_bar_search', array( $this, 'ajax_search' ) );
	}

	/**
	 * Whether the current admin screen belongs to banners.
	 *
	 * @param string $base Screen base ('post' for the editor, 'edit' for the list).
	 * @return bool
	 */
	private function is_banner_screen( $base ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && Bloom_Desktop_Announcement_Bar_Banner::POST_TYPE === $screen->post_type && $base === $screen->base;
	}

	/**
	 * Enqueue admin scripts and styles.
	 */
	public function enqueue_admin_scripts() {
		$is_editor = $this->is_banner_screen( 'post' );
		$is_list   = $this->is_banner_screen( 'edit' );

		if ( ! $is_editor && ! $is_list ) {
			return;
		}

		$ver = ( defined( 'WP_DEBUG' ) && WP_DEBUG ) ? time() : BLOOM_DESKTOP_ANNOUNCEMENT_BAR_VERSION;

		wp_enqueue_style(
			'bloom-desktop-announcement-bar-admin',
			BLOOM_DESKTOP_ANNOUNCEMENT_BAR_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			$ver
		);

		if ( ! $is_editor ) {
			return;
		}

		wp_enqueue_media();
		Bloom_Desktop_Announcement_Bar_Settings::enqueue_color_pickers();

		// The preview uses the same styles and script as the site.
		wp_enqueue_style( 'bloom-desktop-announcement-bar' );
		wp_enqueue_script( 'bloom-desktop-announcement-bar' );

		self::enqueue_admin_banner_script(
			array(
				'postId'      => (int) get_the_ID(),
				'field'       => self::FIELD,
				'textEditor'  => self::TEXT_FIELD,
				'defaultLook' => Bloom_Desktop_Announcement_Bar_Banner::settings_look(),
			)
		);
	}

	/**
	 * Enqueue the script of the banner editor and of the look settings.
	 *
	 * @param array $data Data of the screen: 'field' (name of the options array),
	 *                    'postId', 'textEditor', 'defaultLook', 'lookDefaults'.
	 */
	public static function enqueue_admin_banner_script( $data ) {
		$ver = ( defined( 'WP_DEBUG' ) && WP_DEBUG ) ? time() : BLOOM_DESKTOP_ANNOUNCEMENT_BAR_VERSION;

		wp_enqueue_script(
			'bloom-desktop-announcement-bar-admin',
			BLOOM_DESKTOP_ANNOUNCEMENT_BAR_PLUGIN_URL . 'assets/js/admin-banner.js',
			array( 'bloom-desktop-announcement-bar-colors', 'bloom-desktop-announcement-bar' ),
			$ver,
			true
		);

		wp_add_inline_script(
			'bloom-desktop-announcement-bar-admin',
			'window.bloomDesktopAnnouncementBarAdmin = ' . wp_json_encode(
				array_merge(
					array(
						'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
						'previewNonce' => wp_create_nonce( 'bloom_desktop_announcement_bar_preview' ),
						'searchNonce'  => wp_create_nonce( 'bloom_desktop_announcement_bar_search' ),
						'styleColors'  => Bloom_Desktop_Announcement_Bar_Banner::style_colors(),
						'i18n'         => array(
							/* translators: 1: what is hard to read, such as "Text", 2: contrast ratio of the chosen colors, 3: minimum recommended ratio. */
							'low'          => __( '%1$s is hard to read: contrast %2$s:1, aim for at least %3$s:1.', 'bloom-desktop-announcement-bar' ),
							/* translators: 1: what is hard to read, such as "Text", 2: contrast ratio of the chosen colors, 3: minimum recommended ratio. */
							'noFix'        => __( '%1$s: contrast %2$s:1, aim for at least %3$s:1. No color is readable on both ends of this gradient: change one of its two background colors.', 'bloom-desktop-announcement-bar' ),
							'lowTitle'     => __( 'Visitors may not be able to read this banner', 'bloom-desktop-announcement-bar' ),
							'fix'          => __( 'Fix the color', 'bloom-desktop-announcement-bar' ),
							'text'         => __( 'Text', 'bloom-desktop-announcement-bar' ),
							'links'        => __( 'Links', 'bloom-desktop-announcement-bar' ),
							'button'       => __( 'Button text', 'bloom-desktop-announcement-bar' ),
							'previewError' => __( 'The preview could not be loaded. Your changes are still here.', 'bloom-desktop-announcement-bar' ),
							'empty'        => __( 'Add a text, a button or a countdown to see the banner.', 'bloom-desktop-announcement-bar' ),
							'chooseImage'  => __( 'Choose an image', 'bloom-desktop-announcement-bar' ),
							'useImage'     => __( 'Use this image', 'bloom-desktop-announcement-bar' ),
							'copied'       => __( 'Copied!', 'bloom-desktop-announcement-bar' ),
							'resetConfirm' => __( 'Reset the look to the default values? Nothing is saved until you save.', 'bloom-desktop-announcement-bar' ),
							'resetDone'    => __( 'Default look restored. Save to keep it, or reload the page to undo.', 'bloom-desktop-announcement-bar' ),
							/* translators: %d: number of entries shown in the list */
							'pagesShown'   => __( '%d shown', 'bloom-desktop-announcement-bar' ),
						),
					),
					$data
				),
				JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
			) . ';',
			'before'
		);
	}

	/**
	 * Add banner metaboxes.
	 */
	public function add_banner_metaboxes() {
		$post_type = Bloom_Desktop_Announcement_Bar_Banner::POST_TYPE;

		add_meta_box( 'bloom_desktop_announcement_bar_preview', __( 'Preview', 'bloom-desktop-announcement-bar' ), array( $this, 'render_preview_metabox' ), $post_type, 'normal', 'high' );
		add_meta_box( 'bloom_desktop_announcement_bar_content', __( 'Content', 'bloom-desktop-announcement-bar' ), array( $this, 'render_content_metabox' ), $post_type, 'normal', 'high' );
		add_meta_box( 'bloom_desktop_announcement_bar_display', __( 'Where and when', 'bloom-desktop-announcement-bar' ), array( $this, 'render_display_metabox' ), $post_type, 'normal', 'default' );
		add_meta_box( 'bloom_desktop_announcement_bar_look', __( 'Design', 'bloom-desktop-announcement-bar' ), array( $this, 'render_look_metabox' ), $post_type, 'normal', 'default' );
		add_meta_box( 'bloom_desktop_announcement_bar_status', __( 'Where it shows', 'bloom-desktop-announcement-bar' ), array( $this, 'render_status_metabox' ), $post_type, 'side', 'high' );

		remove_meta_box( 'slugdiv', $post_type, 'normal' );
	}

	/**
	 * Get the banner being edited, with starter content for a new one.
	 *
	 * @param WP_Post $post Current post.
	 * @return array Banner.
	 */
	private function get_editing_banner( $post ) {
		$banner = Bloom_Desktop_Announcement_Bar_Banner::get( $post );

		if ( 'auto-draft' === $post->post_status || ! metadata_exists( 'post', $post->ID, Bloom_Desktop_Announcement_Bar_Banner::META_OPTIONS ) ) {
			$banner['options'] = Bloom_Desktop_Announcement_Bar_Banner::default_options();
			if ( '' === $banner['text'] ) {
				$banner['text'] = Bloom_Desktop_Announcement_Bar_Banner::default_text();
			}
		}

		return $banner;
	}

	/**
	 * Placeholder of the title field.
	 *
	 * @param string  $placeholder Placeholder.
	 * @param WP_Post $post        Current post.
	 * @return string Placeholder.
	 */
	public function title_placeholder( $placeholder, $post ) {
		if ( Bloom_Desktop_Announcement_Bar_Banner::POST_TYPE === $post->post_type ) {
			return __( 'Banner name, only for you (e.g. Black Friday sale)', 'bloom-desktop-announcement-bar' );
		}
		return $placeholder;
	}

	/**
	 * Render the live preview.
	 *
	 * @param WP_Post $post Current post.
	 */
	public function render_preview_metabox( $post ) {
		wp_nonce_field( 'bloom_desktop_announcement_bar_save', 'bloom_desktop_announcement_bar_nonce' );

		$banner = $this->get_editing_banner( $post );

		Bloom_Desktop_Announcement_Bar_Fields::preview_box(
			$banner,
			__( 'Unsaved changes included. Your theme fonts apply on the site, so it may look slightly different there.', 'bloom-desktop-announcement-bar' )
		);
	}

	/**
	 * Render the content fields: text, icon or image, buttons and countdown.
	 *
	 * @param WP_Post $post Current post.
	 */
	public function render_content_metabox( $post ) {
		$banner  = $this->get_editing_banner( $post );
		$options = $banner['options'];
		$name    = self::FIELD;
		?>
		<div class="bloom-desktop-announcement-bar-panel">
			<div class="bloom-desktop-announcement-bar-field bloom-desktop-announcement-bar-text-field">
				<span class="bloom-desktop-announcement-bar-field-label" id="bloom-desktop-announcement-bar-text-label"><?php esc_html_e( 'Text', 'bloom-desktop-announcement-bar' ); ?></span>
				<?php
				wp_editor(
					$banner['text'],
					self::TEXT_FIELD,
					array(
						'textarea_name' => self::TEXT_FIELD,
						'textarea_rows' => 3,
						'media_buttons' => false,
						'teeny'         => true,
						'wpautop'       => false,
						'quicktags'     => array( 'buttons' => 'strong,em,link' ),
						'tinymce'       => array(
							'toolbar1'      => 'bold,italic,underline,strikethrough,link,unlink,removeformat,undo,redo',
							'toolbar2'      => '',
							'height'        => 90,
							'statusbar'     => false,
							'block_formats' => 'Paragraph=p',
						),
					)
				);
				?>
				<p class="description"><?php esc_html_e( 'Keep it short: one or two sentences. Bold, italics and links are allowed; links are underlined so they stand out without relying on color.', 'bloom-desktop-announcement-bar' ); ?></p>
			</div>

			<?php
			Bloom_Desktop_Announcement_Bar_Fields::section_start( 'visual', __( 'Before the text', 'bloom-desktop-announcement-bar' ) );
			Bloom_Desktop_Announcement_Bar_Fields::tiles( $name, 'visual', __( 'Show', 'bloom-desktop-announcement-bar' ), Bloom_Desktop_Announcement_Bar_Banner::visuals(), $options['visual'], null, 'bloom-desktop-announcement-bar-tiles--compact' );
			?>
			<div<?php Bloom_Desktop_Announcement_Bar_Fields::show_if( 'visual:icon' ); ?>>
				<?php
				$icons = Bloom_Desktop_Announcement_Bar_Banner::icons();
				Bloom_Desktop_Announcement_Bar_Fields::tiles(
					$name,
					'icon',
					__( 'Icon', 'bloom-desktop-announcement-bar' ),
					wp_list_pluck( $icons, 'label' ),
					$options['icon'],
					function ( $icon ) use ( $icons ) {
						echo '<svg viewBox="0 0 24 24" width="24" height="24" focusable="false">' . wp_kses( $icons[ $icon ]['svg'], array(
							'path'   => array( 'd' => true ),
							'circle' => array(
								'cx' => true,
								'cy' => true,
								'r'  => true,
							),
							'rect'   => array(
								'x'      => true,
								'y'      => true,
								'width'  => true,
								'height' => true,
								'rx'     => true,
							),
						) ) . '</svg>';
					},
					'bloom-desktop-announcement-bar-tiles--icons'
				);
				?>
			</div>
			<div class="bloom-desktop-announcement-bar-image-field"<?php Bloom_Desktop_Announcement_Bar_Fields::show_if( 'visual:image' ); ?>>
				<input type="hidden" name="<?php echo esc_attr( Bloom_Desktop_Announcement_Bar_Fields::name( $name, 'image_id' ) ); ?>" value="<?php echo (int) $options['image_id']; ?>" data-option="image_id" />
				<div class="bloom-desktop-announcement-bar-image-preview">
					<?php
					if ( $options['image_id'] ) {
						echo wp_get_attachment_image( $options['image_id'], 'thumbnail' );
					}
					?>
				</div>
				<button type="button" class="button" data-action="choose-image"><?php esc_html_e( 'Choose an image', 'bloom-desktop-announcement-bar' ); ?></button>
				<button type="button" class="button-link button-link-delete" data-action="remove-image"<?php echo $options['image_id'] ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'bloom-desktop-announcement-bar' ); ?></button>
				<p class="description"><?php esc_html_e( 'Shown up to 48 px high. Screen readers read its alternative text from the Media Library; leave that empty when the image only decorates.', 'bloom-desktop-announcement-bar' ); ?></p>
			</div>
			<?php
			Bloom_Desktop_Announcement_Bar_Fields::section_end();

			// Buttons stay folded away until added, so a banner without them keeps a short form.
			$base_options = Bloom_Desktop_Announcement_Bar_Banner::base_options();
			echo '<div class="bloom-desktop-announcement-bar-buttons">';
			for ( $i = 1; $i <= Bloom_Desktop_Announcement_Bar_Banner::BUTTONS; $i++ ) {
				$has_button = '' !== $options[ 'button' . $i . '_text' ] || '' !== $options[ 'button' . $i . '_url' ];
				/* translators: %d: button number */
				$button_title = sprintf( __( 'Button %d', 'bloom-desktop-announcement-bar' ), $i );
				?>
				<div class="bloom-desktop-announcement-bar-button-slot" data-button-slot="<?php echo (int) $i; ?>" data-default-style="<?php echo esc_attr( $base_options[ 'button' . $i . '_style' ] ); ?>"<?php echo $has_button ? '' : ' hidden'; ?>>
				<?php
				Bloom_Desktop_Announcement_Bar_Fields::section_start( 'button' . $i, $button_title );
				?>
				<button type="button" class="button-link button-link-delete bloom-desktop-announcement-bar-button-remove" data-action="remove-button">
					<?php
					/* translators: %d: button number */
					echo esc_html( sprintf( __( 'Remove button %d', 'bloom-desktop-announcement-bar' ), $i ) );
					?>
				</button>
				<?php
				echo '<div class="bloom-desktop-announcement-bar-field-grid">';
				Bloom_Desktop_Announcement_Bar_Fields::input(
					$name,
					'button' . $i . '_text',
					__( 'Text', 'bloom-desktop-announcement-bar' ),
					$options[ 'button' . $i . '_text' ],
					array(
						'maxlength'   => Bloom_Desktop_Announcement_Bar_Banner::MAX_BUTTON_LENGTH,
						'placeholder' => 1 === $i ? __( 'e.g. Shop now', 'bloom-desktop-announcement-bar' ) : __( 'e.g. See details', 'bloom-desktop-announcement-bar' ),
						'description' => __( 'Say where it leads: "Read the terms" rather than "Click here".', 'bloom-desktop-announcement-bar' ),
					)
				);
				Bloom_Desktop_Announcement_Bar_Fields::input(
					$name,
					'button' . $i . '_url',
					__( 'Address', 'bloom-desktop-announcement-bar' ),
					$options[ 'button' . $i . '_url' ],
					array(
						'placeholder' => 'https://',
						'description' => __( 'A web address, /a-page-of-this-site, #an-anchor, mailto: or tel:. Leave empty for no button.', 'bloom-desktop-announcement-bar' ),
					)
				);
				Bloom_Desktop_Announcement_Bar_Fields::select( $name, 'button' . $i . '_style', __( 'Style', 'bloom-desktop-announcement-bar' ), Bloom_Desktop_Announcement_Bar_Banner::button_styles(), $options[ 'button' . $i . '_style' ] );
				echo '</div>';
				Bloom_Desktop_Announcement_Bar_Fields::checkbox( $name, 'button' . $i . '_new_tab', __( 'Open in a new tab', 'bloom-desktop-announcement-bar' ), $options[ 'button' . $i . '_new_tab' ], __( 'Screen readers announce it. Best kept for other sites.', 'bloom-desktop-announcement-bar' ) );
				Bloom_Desktop_Announcement_Bar_Fields::section_end();
				echo '</div>';
			}
			?>
				<p class="bloom-desktop-announcement-bar-button-add">
					<button type="button" class="button" data-action="add-button">
						<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
						<?php
						/* translators: %d: most buttons a banner can have */
						echo esc_html( sprintf( __( 'Add button (up to %d)', 'bloom-desktop-announcement-bar' ), Bloom_Desktop_Announcement_Bar_Banner::BUTTONS ) );
						?>
					</button>
				</p>
			</div>
			<?php

			Bloom_Desktop_Announcement_Bar_Fields::section_start( 'countdown', __( 'Countdown', 'bloom-desktop-announcement-bar' ) );
			Bloom_Desktop_Announcement_Bar_Fields::checkbox( $name, 'countdown', __( 'Show a countdown', 'bloom-desktop-announcement-bar' ), $options['countdown'] );
			?>
			<div class="bloom-desktop-announcement-bar-field-grid"<?php Bloom_Desktop_Announcement_Bar_Fields::show_if( 'countdown:1' ); ?>>
				<?php
				Bloom_Desktop_Announcement_Bar_Fields::input(
					$name,
					'countdown_date',
					__( 'Counts down to', 'bloom-desktop-announcement-bar' ),
					Bloom_Desktop_Announcement_Bar_Banner::to_field_date( $options['countdown_date'] ),
					array(
						/* translators: %s: name of the site time zone, such as Europe/Madrid or UTC+1 */
						'description' => sprintf( __( 'Time zone of the site: %s.', 'bloom-desktop-announcement-bar' ), wp_timezone_string() ),
						'type'        => 'datetime-local',
					)
				);
				Bloom_Desktop_Announcement_Bar_Fields::input(
					$name,
					'countdown_label',
					__( 'Text before the numbers', 'bloom-desktop-announcement-bar' ),
					$options['countdown_label'],
					array(
						'maxlength'   => Bloom_Desktop_Announcement_Bar_Banner::MAX_LABEL_LENGTH,
						'placeholder' => __( 'e.g. Ends in', 'bloom-desktop-announcement-bar' ),
					)
				);
				Bloom_Desktop_Announcement_Bar_Fields::select( $name, 'countdown_action', __( 'When it reaches zero', 'bloom-desktop-announcement-bar' ), Bloom_Desktop_Announcement_Bar_Banner::countdown_actions(), $options['countdown_action'] );
				?>
			</div>
			<?php
			Bloom_Desktop_Announcement_Bar_Fields::section_end();

			Bloom_Desktop_Announcement_Bar_Fields::section_start( 'accessibility', __( 'For screen readers', 'bloom-desktop-announcement-bar' ) );
			Bloom_Desktop_Announcement_Bar_Fields::input(
				$name,
				'label',
				__( 'Name of the banner', 'bloom-desktop-announcement-bar' ),
				$options['label'],
				array(
					'maxlength'   => Bloom_Desktop_Announcement_Bar_Banner::MAX_LABEL_LENGTH,
					'placeholder' => __( 'Announcement', 'bloom-desktop-announcement-bar' ),
					'description' => __( 'The banner is a page region with this name, so screen reader users can find it and skip it. Leave empty for "Announcement".', 'bloom-desktop-announcement-bar' ),
				)
			);
			Bloom_Desktop_Announcement_Bar_Fields::section_end();
			?>
		</div>
		<?php
	}

	/**
	 * Render where, to whom and when the banner is shown, and its close button.
	 *
	 * @param WP_Post $post Current post.
	 */
	public function render_display_metabox( $post ) {
		$options = $this->get_editing_banner( $post )['options'];
		$name    = self::FIELD;
		?>
		<div class="bloom-desktop-announcement-bar-panel">
			<?php
			Bloom_Desktop_Announcement_Bar_Fields::section_start( 'pages', __( 'Where it shows', 'bloom-desktop-announcement-bar' ) );
			$rules = Bloom_Desktop_Announcement_Bar_Banner::page_rules();
			Bloom_Desktop_Announcement_Bar_Fields::tiles(
				$name,
				'page_rule',
				__( 'Show the banner on', 'bloom-desktop-announcement-bar' ),
				$rules,
				$options['page_rule'],
				function ( $rule ) use ( $rules ) {
					echo '<span class="dashicons dashicons-' . esc_attr( $rules[ $rule ]['icon'] ) . '"></span>';
				},
				'bloom-desktop-announcement-bar-tiles--pages'
			);
			?>
			<p class="bloom-desktop-announcement-bar-choose" role="alert" hidden><?php esc_html_e( 'Choose where the banner shows before publishing it.', 'bloom-desktop-announcement-bar' ); ?></p>
			<?php
			$this->render_content_list( $options );
			?>
			<div class="bloom-desktop-announcement-bar-shortcode-hint"<?php Bloom_Desktop_Announcement_Bar_Fields::show_if( 'page_rule:manual' ); ?>>
				<p><?php esc_html_e( 'Add the Bloom Desktop Banner block to a page (search for "bloom"), or paste the shortcode shown in the "Where it shows" box.', 'bloom-desktop-announcement-bar' ); ?></p>
			</div>
			<div class="bloom-desktop-announcement-bar-exceptions"<?php Bloom_Desktop_Announcement_Bar_Fields::show_if( 'page_rule:all,exclude' ); ?>>
			<?php
			Bloom_Desktop_Announcement_Bar_Fields::checkbox( $name, 'hide_on_posts', __( 'Never on single blog posts', 'bloom-desktop-announcement-bar' ), $options['hide_on_posts'], '', 'page_rule:all' );
			$id = Bloom_Desktop_Announcement_Bar_Fields::id( $name, 'exclude_paths' );
			?>
			<div class="bloom-desktop-announcement-bar-field">
				<label for="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Never on these addresses', 'bloom-desktop-announcement-bar' ); ?></label>
				<textarea id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( Bloom_Desktop_Announcement_Bar_Fields::name( $name, 'exclude_paths' ) ); ?>" rows="3" data-option="exclude_paths" placeholder="<?php echo esc_attr( "/checkout/\n/shop/*" ); ?>" aria-describedby="<?php echo esc_attr( $id ); ?>-description"><?php echo esc_textarea( $options['exclude_paths'] ); ?></textarea>
				<p class="description" id="<?php echo esc_attr( $id ); ?>-description"><?php esc_html_e( 'One per line, starting with a slash. * matches anything: /shop/* is every page under /shop/.', 'bloom-desktop-announcement-bar' ); ?></p>
			</div>
			</div>
			<?php
			Bloom_Desktop_Announcement_Bar_Fields::section_end();

			Bloom_Desktop_Announcement_Bar_Fields::section_start( 'position', __( 'Position on the page', 'bloom-desktop-announcement-bar' ), 'page_rule:all,front,include,exclude' );
			Bloom_Desktop_Announcement_Bar_Fields::tiles(
				$name,
				'position',
				__( 'Where the banner goes', 'bloom-desktop-announcement-bar' ),
				Bloom_Desktop_Announcement_Bar_Banner::positions(),
				$options['position'],
				function ( $position ) {
					echo '<span class="bloom-desktop-announcement-bar-mock bloom-desktop-announcement-bar-mock--' . esc_attr( $position ) . '"><span class="bloom-desktop-announcement-bar-mock-bar"></span><span class="bloom-desktop-announcement-bar-mock-header"></span><span class="bloom-desktop-announcement-bar-mock-lines"></span></span>';
				},
				'bloom-desktop-announcement-bar-tiles--positions'
			);
			Bloom_Desktop_Announcement_Bar_Fields::input(
				$name,
				'selector',
				__( 'Theme element (CSS selector)', 'bloom-desktop-announcement-bar' ),
				$options['selector'],
				array(
					'placeholder' => __( 'e.g. .site-header or #masthead', 'bloom-desktop-announcement-bar' ),
					'description' => __( 'The banner goes at the start of the first element that matches. If none does, it shows at the top of the page.', 'bloom-desktop-announcement-bar' ),
					'maxlength'   => Bloom_Desktop_Announcement_Bar_Banner::MAX_SELECTOR_LENGTH,
					'condition'   => 'position:selector',
				)
			);
			Bloom_Desktop_Announcement_Bar_Fields::section_end();

			Bloom_Desktop_Announcement_Bar_Fields::section_start( 'audience', __( 'Visitors', 'bloom-desktop-announcement-bar' ) );
			echo '<div class="bloom-desktop-announcement-bar-field-grid">';
			Bloom_Desktop_Announcement_Bar_Fields::select( $name, 'audience', __( 'Who sees it', 'bloom-desktop-announcement-bar' ), Bloom_Desktop_Announcement_Bar_Banner::audiences(), $options['audience'] );
			Bloom_Desktop_Announcement_Bar_Fields::select( $name, 'devices', __( 'Devices', 'bloom-desktop-announcement-bar' ), Bloom_Desktop_Announcement_Bar_Banner::devices(), $options['devices'] );
			echo '</div>';
			Bloom_Desktop_Announcement_Bar_Fields::section_end();

			Bloom_Desktop_Announcement_Bar_Fields::section_start( 'schedule', __( 'Schedule', 'bloom-desktop-announcement-bar' ) );
			echo '<div class="bloom-desktop-announcement-bar-field-grid">';
			Bloom_Desktop_Announcement_Bar_Fields::input(
				$name,
				'start',
				__( 'Starts', 'bloom-desktop-announcement-bar' ),
				Bloom_Desktop_Announcement_Bar_Banner::to_field_date( $options['start'] ),
				array(
					'type'        => 'datetime-local',
					'description' => __( 'Empty: as soon as it is published.', 'bloom-desktop-announcement-bar' ),
				)
			);
			Bloom_Desktop_Announcement_Bar_Fields::input(
				$name,
				'end',
				__( 'Ends', 'bloom-desktop-announcement-bar' ),
				Bloom_Desktop_Announcement_Bar_Banner::to_field_date( $options['end'] ),
				array(
					'type'        => 'datetime-local',
					'description' => __( 'Empty: never.', 'bloom-desktop-announcement-bar' ),
				)
			);
			echo '</div>';
			/* translators: %s: name of the site time zone, such as Europe/Madrid or UTC+1 */
			echo '<p class="description">' . esc_html( sprintf( __( 'Dates use the time zone of the site: %s.', 'bloom-desktop-announcement-bar' ), wp_timezone_string() ) ) . '</p>';
			Bloom_Desktop_Announcement_Bar_Fields::section_end();

			Bloom_Desktop_Announcement_Bar_Fields::section_start( 'close', __( 'Close button', 'bloom-desktop-announcement-bar' ) );
			Bloom_Desktop_Announcement_Bar_Fields::checkbox( $name, 'closable', __( 'Visitors can close the banner', 'bloom-desktop-announcement-bar' ), $options['closable'], __( 'Recommended: a banner that can\'t be closed keeps covering the page, which is hard on phones and for people who zoom in.', 'bloom-desktop-announcement-bar' ) );
			Bloom_Desktop_Announcement_Bar_Fields::input(
				$name,
				'close_days',
				__( 'Keep it closed for (days)', 'bloom-desktop-announcement-bar' ),
				(string) $options['close_days'],
				array(
					'type'        => 'number',
					'min'         => 0,
					'max'         => 365,
					'class'       => 'bloom-desktop-announcement-bar-field--short',
					'description' => __( '0: until the browser tab is closed. Remembered in the visitor\'s browser, without cookies. Editing the banner shows it again to everyone.', 'bloom-desktop-announcement-bar' ),
					'condition'   => 'closable:1',
				)
			);
			Bloom_Desktop_Announcement_Bar_Fields::section_end();
			?>
		</div>
		<?php
	}

	/**
	 * Render the list of content a banner can be limited to: every page, and
	 * the latest entries of the other content types. The search finds the rest.
	 *
	 * @param array $options Banner options.
	 */
	private function render_content_list( $options ) {
		$selected = array_map( 'intval', $options['pages'] );
		$name     = Bloom_Desktop_Announcement_Bar_Fields::name( self::FIELD, 'types' ) . '[]';
		?>
		<div class="bloom-desktop-announcement-bar-pages"<?php Bloom_Desktop_Announcement_Bar_Fields::show_if( 'page_rule:include,exclude' ); ?>>
			<label class="screen-reader-text" for="bloom-desktop-announcement-bar-page-search"><?php esc_html_e( 'Search by title', 'bloom-desktop-announcement-bar' ); ?></label>
			<input type="search" id="bloom-desktop-announcement-bar-page-search" class="bloom-desktop-announcement-bar-page-search" placeholder="<?php esc_attr_e( 'Search by title…', 'bloom-desktop-announcement-bar' ); ?>" aria-controls="bloom-desktop-announcement-bar-page-list" />
			<span class="bloom-desktop-announcement-bar-page-count screen-reader-text" role="status"></span>
			<fieldset id="bloom-desktop-announcement-bar-page-list" class="bloom-desktop-announcement-bar-page-list">
				<legend class="screen-reader-text"><?php esc_html_e( 'Content', 'bloom-desktop-announcement-bar' ); ?></legend>
				<?php
				foreach ( Bloom_Desktop_Announcement_Bar_Banner::content_types() as $slug => $type ) :
					list( $entries, $more ) = $this->list_entries( $slug, $selected );
					$heading_id = 'bloom-desktop-announcement-bar-type-' . $slug;
					?>
				<div class="bloom-desktop-announcement-bar-page-group" role="group" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>" data-type="<?php echo esc_attr( $slug ); ?>">
					<div class="bloom-desktop-announcement-bar-page-group-title" id="<?php echo esc_attr( $heading_id ); ?>"><?php echo esc_html( $type->labels->name ); ?></div>
					<label class="bloom-desktop-announcement-bar-page-all">
						<input type="checkbox" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $slug ); ?>" data-option="types" <?php checked( in_array( $slug, $options['types'], true ) ); ?> />
						<span><?php echo esc_html( Bloom_Desktop_Announcement_Bar_Banner::type_label( $type ) ); ?></span>
						<span class="description"><?php esc_html_e( 'Also the ones you add later.', 'bloom-desktop-announcement-bar' ); ?></span>
					</label>
					<?php
					foreach ( $entries as $entry ) {
						echo wp_kses( $this->entry_row( $entry, in_array( (int) $entry->ID, $selected, true ) ), self::snippet_html() );
					}
					?>
					<?php if ( $more ) : ?>
					<p class="bloom-desktop-announcement-bar-page-more description"><?php esc_html_e( 'These are the latest ones. Search to find the others.', 'bloom-desktop-announcement-bar' ); ?></p>
					<?php endif; ?>
				</div>
				<?php endforeach; ?>
				<p class="bloom-desktop-announcement-bar-page-none description" hidden><?php esc_html_e( 'Nothing found with that title.', 'bloom-desktop-announcement-bar' ); ?></p>
			</fieldset>
		</div>
		<?php
	}

	/**
	 * Entries of a content type listed before searching: the selected ones,
	 * then every page or the latest of the other types.
	 *
	 * @param string $type     Content type.
	 * @param array  $selected Selected IDs.
	 * @return array Posts, and whether there are more.
	 */
	private function list_entries( $type, $selected ) {
		if ( 'page' === $type ) {
			$pages = get_pages(
				array(
					'number'      => Bloom_Desktop_Announcement_Bar_Banner::MAX_PAGES,
					'sort_column' => 'menu_order,post_title',
					'post_status' => 'publish,private',
				)
			);
			$pages = $pages ? $pages : array();
			$more  = count( $pages ) >= Bloom_Desktop_Announcement_Bar_Banner::MAX_PAGES;
		} else {
			$pages = $this->find_entries( array( 'post_type' => $type, 'numberposts' => self::LISTED + 1 ) );
			$more  = count( $pages ) > self::LISTED;
			$pages = array_slice( $pages, 0, self::LISTED );
		}

		// Selected entries are always listed, whatever their date.
		$missing = array_diff( $selected, wp_list_pluck( $pages, 'ID' ) );
		if ( $missing ) {
			$pages = array_merge( $this->find_entries( array( 'post_type' => $type, 'include' => $missing ) ), $pages );
		}

		return array( $pages, $more );
	}

	/**
	 * Find published entries, and the private ones the user can read.
	 *
	 * @param array $args Arguments for get_posts().
	 * @return array Posts.
	 */
	private function find_entries( $args ) {
		return get_posts(
			array_merge(
				array(
					'post_status' => array( 'publish', 'private' ),
					'perm'        => 'readable',
				),
				$args
			)
		);
	}

	/**
	 * Render an entry of the content list.
	 *
	 * @param WP_Post $entry   Entry.
	 * @param bool    $checked Whether it is selected.
	 * @return string HTML.
	 */
	private function entry_row( $entry, $checked ) {
		$badge = '';
		if ( (int) get_option( 'page_on_front' ) === $entry->ID ) {
			$badge = __( 'Homepage', 'bloom-desktop-announcement-bar' );
		} elseif ( (int) get_option( 'page_for_posts' ) === $entry->ID ) {
			$badge = __( 'Posts page', 'bloom-desktop-announcement-bar' );
		}

		return '<label><input type="checkbox" name="' . esc_attr( Bloom_Desktop_Announcement_Bar_Fields::name( self::FIELD, 'pages' ) . '[]' ) . '" value="' . (int) $entry->ID . '" data-option="pages"' . checked( $checked, true, false ) . ' />'
			. '<span>' . esc_html( str_repeat( '— ', count( get_post_ancestors( $entry ) ) ) . ( '' !== $entry->post_title ? $entry->post_title : __( '(no title)', 'bloom-desktop-announcement-bar' ) ) ) . '</span>'
			. ( $badge ? '<span class="bloom-desktop-announcement-bar-badge">' . esc_html( $badge ) . '</span>' : '' )
			. '<code>' . esc_html( rawurldecode( wp_make_link_relative( get_permalink( $entry ) ) ) ) . '</code></label>';
	}

	/**
	 * Search the content a banner can be limited to, by title.
	 */
	public function ajax_search() {
		check_ajax_referer( 'bloom_desktop_announcement_bar_search', 'nonce' );

		$post_type_object = get_post_type_object( Bloom_Desktop_Announcement_Bar_Banner::POST_TYPE );
		if ( ! current_user_can( $post_type_object->cap->edit_posts ) ) {
			wp_send_json_error( null, 403 );
		}

		$term  = isset( $_POST['term'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['term'] ) ), 0, 100 ) : '';
		$found = array();

		if ( '' !== $term ) {
			$entries = $this->find_entries(
				array(
					'post_type'      => array_keys( Bloom_Desktop_Announcement_Bar_Banner::content_types() ),
					'numberposts'    => 30,
					's'              => $term,
					// Since WordPress 6.2; older versions search the text too.
					'search_columns' => array( 'post_title' ),
				)
			);
			foreach ( $entries as $entry ) {
				$found[] = array(
					'id'   => (int) $entry->ID,
					'type' => $entry->post_type,
					'html' => $this->entry_row( $entry, false ),
				);
			}
		}

		wp_send_json_success( $found );
	}

	/**
	 * Render the design fields.
	 *
	 * @param WP_Post $post Current post.
	 */
	public function render_look_metabox( $post ) {
		$options = $this->get_editing_banner( $post )['options'];
		?>
		<div class="bloom-desktop-announcement-bar-panel">
			<div class="bloom-desktop-announcement-bar-look-head">
				<p class="description">
					<?php
					printf(
						/* translators: %s: link to the Layout & Styles settings */
						esc_html__( 'New banners start with the look set in %s.', 'bloom-desktop-announcement-bar' ),
						'<a href="' . esc_url( Bloom_Desktop_Announcement_Bar_Settings::get_page_url() . '#tab-layout' ) . '">' . esc_html__( 'Banners → Settings → Layout & Styles', 'bloom-desktop-announcement-bar' ) . '</a>'
					);
					?>
				</p>
				<div class="bloom-desktop-announcement-bar-reset">
					<button type="button" class="button" data-action="reset-look">
						<span class="dashicons dashicons-image-rotate" aria-hidden="true"></span>
						<?php esc_html_e( 'Use the default look', 'bloom-desktop-announcement-bar' ); ?>
					</button>
					<span class="bloom-desktop-announcement-bar-reset-status description" role="status"></span>
				</div>
			</div>
			<div class="bloom-desktop-announcement-bar-look">
				<?php Bloom_Desktop_Announcement_Bar_Fields::look( self::FIELD, $options ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the status box: where the banner shows now and its shortcode.
	 *
	 * @param WP_Post $post Current post.
	 */
	public function render_status_metabox( $post ) {
		$banner = $this->get_editing_banner( $post );
		echo '<p class="bloom-desktop-announcement-bar-state">' . wp_kses( $this->state_html( $banner ), self::snippet_html() ) . '</p>';

		// Kept up to date by the admin script as the fields change.
		echo '<div class="bloom-desktop-announcement-bar-summary" role="status">' . wp_kses( $this->summary_html( $banner['options'] ), self::snippet_html() ) . '</div>';

		$this->render_placed_list( $post->ID );

		if ( 'auto-draft' === $post->post_status ) {
			echo '<p>' . esc_html__( 'Publish the banner to get its shortcode.', 'bloom-desktop-announcement-bar' ) . '</p>';
			return;
		}
		?>
		<p><?php esc_html_e( 'To show it inside a page, add the Bloom Desktop Banner block (search for "bloom") or paste this shortcode:', 'bloom-desktop-announcement-bar' ); ?></p>
		<div class="bloom-desktop-announcement-bar-shortcode">
			<input type="text" readonly value="<?php echo esc_attr( Bloom_Desktop_Announcement_Bar_Banner::shortcode( $post->ID ) ); ?>" aria-label="<?php esc_attr_e( 'Shortcode', 'bloom-desktop-announcement-bar' ); ?>" />
			<button type="button" class="button" data-copy><?php esc_html_e( 'Copy', 'bloom-desktop-announcement-bar' ); ?></button>
		</div>
		<span class="bloom-desktop-announcement-bar-copied description" role="status"></span>
		<?php
	}

	/**
	 * Say in words where, to whom and when a banner shows.
	 *
	 * @param array $options Banner options.
	 * @return string HTML.
	 */
	private function summary_html( $options ) {
		$html = '';
		foreach ( Bloom_Desktop_Announcement_Bar_Banner::describe( $options ) as $label => $text ) {
			$html .= '<p><strong>' . esc_html( $label ) . '</strong> <span>' . esc_html( $text ) . '</span></p>';
		}
		return $html;
	}

	/**
	 * List the pages the banner was added to with a block or shortcode.
	 *
	 * @param int $banner_id Banner ID.
	 */
	private function render_placed_list( $banner_id ) {
		$posts = Bloom_Desktop_Announcement_Bar_Display::posts_with( $banner_id );
		if ( ! $posts ) {
			return;
		}
		?>
		<div class="bloom-desktop-announcement-bar-placed">
			<strong><?php esc_html_e( 'Added with a block or shortcode to', 'bloom-desktop-announcement-bar' ); ?></strong>
			<ul>
				<?php foreach ( array_slice( $posts, 0, 10 ) as $placed ) : ?>
				<li>
					<?php $title = '' !== $placed->post_title ? $placed->post_title : '#' . $placed->ID; ?>
					<?php if ( current_user_can( 'edit_post', $placed->ID ) ) : ?>
					<a href="<?php echo esc_url( get_edit_post_link( $placed->ID, 'raw' ) ); ?>"><?php echo esc_html( $title ); ?></a>
					<?php else : ?>
						<?php echo esc_html( $title ); ?>
					<?php endif; ?>
				</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}

	/**
	 * Describe whether a banner shows on the site now.
	 *
	 * @param array $banner Banner.
	 * @return string HTML.
	 */
	private function state_html( $banner ) {
		$options  = $banner['options'];
		$format   = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		$settings = get_option( 'bloom_desktop_announcement_bar_settings', array() );

		// The switch only affects automatic placement: blocks and shortcodes keep showing.
		if ( 'manual' !== $options['page_rule'] && isset( $settings['enabled'] ) && empty( $settings['enabled'] ) ) {
			return $this->state_badge( 'off', __( 'Off: banners are turned off in the settings', 'bloom-desktop-announcement-bar' ) );
		}
		if ( 'publish' !== $banner['status'] ) {
			return $this->state_badge( 'off', __( 'Not shown until published', 'bloom-desktop-announcement-bar' ) );
		}

		if ( '' === $options['page_rule'] ) {
			return $this->state_badge( 'off', __( 'Not shown: choose where it shows', 'bloom-desktop-announcement-bar' ) );
		}
		if ( 'include' === $options['page_rule'] && ! $options['pages'] && ! $options['types'] ) {
			return $this->state_badge( 'off', __( 'Not shown: nothing is selected', 'bloom-desktop-announcement-bar' ) );
		}

		switch ( Bloom_Desktop_Announcement_Bar_Banner::schedule_state( $options ) ) {
			case 'scheduled':
				/* translators: %s: date and time */
				return $this->state_badge( 'scheduled', sprintf( __( 'Scheduled: starts %s', 'bloom-desktop-announcement-bar' ), wp_date( $format, $options['start'] ) ) );
			case 'ended':
				return $this->state_badge( 'off', __( 'Ended', 'bloom-desktop-announcement-bar' ) );
			case 'running':
				/* translators: %s: date and time */
				return $this->state_badge( 'on', sprintf( __( 'Showing until %s', 'bloom-desktop-announcement-bar' ), wp_date( $format, Bloom_Desktop_Announcement_Bar_Banner::effective_end( $options ) ) ) );
			default:
				return $this->state_badge( 'on', 'manual' === $options['page_rule'] ? __( 'Showing where you add it', 'bloom-desktop-announcement-bar' ) : __( 'Showing', 'bloom-desktop-announcement-bar' ) );
		}
	}

	/**
	 * Tags of the small admin snippets (state, summary, content list), for wp_kses().
	 *
	 * @return array Allowed tags and attributes.
	 */
	private static function snippet_html() {
		return array(
			'p'      => array(),
			'strong' => array(),
			'code'   => array(),
			'span'   => array( 'class' => true ),
			'label'  => array(),
			'input'  => array(
				'type'        => true,
				'name'        => true,
				'value'       => true,
				'checked'     => true,
				'data-option' => true,
			),
		);
	}

	/**
	 * A colored state label.
	 *
	 * @param string $state 'on', 'off' or 'scheduled'.
	 * @param string $text  Label.
	 * @return string HTML.
	 */
	private function state_badge( $state, $text ) {
		return '<span class="bloom-desktop-announcement-bar-state-badge bloom-desktop-announcement-bar-state-badge--' . esc_attr( $state ) . '">' . esc_html( $text ) . '</span>';
	}

	/**
	 * Whether the current request is a save from the banner editor.
	 *
	 * @return bool
	 */
	private function is_editor_save() {
		return isset( $_POST['bloom_desktop_announcement_bar_nonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST['bloom_desktop_announcement_bar_nonce'] ) ), 'bloom_desktop_announcement_bar_save' );
	}

	/**
	 * Save the banner text as the post content.
	 *
	 * @param array $data    Slashed post data about to be saved.
	 * @param array $postarr Slashed data sent.
	 * @return array Post data.
	 */
	public function save_text( $data, $postarr ) {
		if ( ! isset( $data['post_type'] ) || Bloom_Desktop_Announcement_Bar_Banner::POST_TYPE !== $data['post_type'] ) {
			return $data;
		}

		if ( isset( $data['post_title'] ) ) {
			$data['post_title'] = wp_slash( mb_substr( wp_unslash( $data['post_title'] ), 0, 200 ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by is_editor_save(), which runs first.
		if ( ! $this->is_editor_save() || ! isset( $_POST[ self::TEXT_FIELD ] ) || ! is_string( $_POST[ self::TEXT_FIELD ] ) ) {
			return $data;
		}

		if ( ! empty( $postarr['ID'] ) && ! current_user_can( 'edit_post', (int) $postarr['ID'] ) ) {
			return $data;
		}

		// Sanitized by Bloom_Desktop_Announcement_Bar_Banner::sanitize_text().
		$data['post_content'] = wp_slash( Bloom_Desktop_Announcement_Bar_Banner::sanitize_text( wp_unslash( $_POST[ self::TEXT_FIELD ] ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- Nonce verified by is_editor_save().

		// A banner saved without a name is listed by the start of its text, not as "(no title)".
		if ( '' === trim( wp_unslash( (string) $data['post_title'] ) ) && '' !== trim( wp_strip_all_tags( wp_unslash( $data['post_content'] ) ) ) ) {
			$data['post_title'] = wp_slash( sanitize_text_field( Bloom_Desktop_Announcement_Bar_Banner::name( '', wp_unslash( $data['post_content'] ) ) ) );
		}

		return $data;
	}

	/**
	 * Save the banner options.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post object.
	 */
	public function save_banner( $post_id, $post ) {
		// Only from the banner editor: duplicates save their own data.
		if ( ! $this->is_editor_save() ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Sanitized by Bloom_Desktop_Announcement_Bar_Banner::sanitize_options().
		$options = isset( $_POST[ self::FIELD ] ) && is_array( $_POST[ self::FIELD ] ) ? wp_unslash( $_POST[ self::FIELD ] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- Nonce verified by is_editor_save().

		Bloom_Desktop_Announcement_Bar_Banner::save_options( $post_id, $options );
	}

	/**
	 * Render a preview of the banner being edited, or of the look settings,
	 * with unsaved changes.
	 */
	public function ajax_preview() {
		check_ajax_referer( 'bloom_desktop_announcement_bar_preview', 'nonce' );

		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$allowed = $post_id
			? Bloom_Desktop_Announcement_Bar_Banner::POST_TYPE === get_post_type( $post_id ) && current_user_can( 'edit_post', $post_id )
			: current_user_can( 'manage_options' );
		if ( ! $allowed ) {
			wp_send_json_error( null, 403 );
		}

		// Sanitized below by the banner helpers.
		$options = isset( $_POST['options'] ) && is_string( $_POST['options'] ) ? json_decode( wp_unslash( $_POST['options'] ), true ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$text    = isset( $_POST['text'] ) && is_string( $_POST['text'] ) ? Bloom_Desktop_Announcement_Bar_Banner::sanitize_text( wp_unslash( $_POST['text'] ) ) : Bloom_Desktop_Announcement_Bar_Banner::default_text(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		if ( ! is_array( $options ) ) {
			wp_send_json_error( null, 400 );
		}

		// The look settings preview a sample banner: the plugin defaults with the look being edited.
		if ( ! $post_id ) {
			$options = array_merge( Bloom_Desktop_Announcement_Bar_Banner::default_options(), $options );
		}

		$options = Bloom_Desktop_Announcement_Bar_Banner::sanitize_options( $options, false );

		$html = Bloom_Desktop_Announcement_Bar_Shortcode::get_instance()->render_banner(
			array(
				'id'       => $post_id,
				'title'    => '',
				'status'   => 'publish',
				'text'     => $text,
				'modified' => 0,
				'options'  => $options,
			),
			'preview'
		);

		wp_send_json_success(
			array(
				'html'    => $html,
				'summary' => $this->summary_html( $options ),
			)
		);
	}

	/**
	 * Messages shown after saving a banner.
	 *
	 * @param array $messages Messages per post type.
	 * @return array Messages.
	 */
	public function updated_messages( $messages ) {
		$saved = __( 'Banner saved.', 'bloom-desktop-announcement-bar' );

		$messages[ Bloom_Desktop_Announcement_Bar_Banner::POST_TYPE ] = array(
			0  => '',
			1  => $saved,
			4  => $saved,
			6  => __( 'Banner published.', 'bloom-desktop-announcement-bar' ),
			7  => $saved,
			8  => $saved,
			10 => __( 'Banner draft saved.', 'bloom-desktop-announcement-bar' ),
		);

		return $messages;
	}

	/**
	 * Remind on the banner screens that banners are turned off.
	 */
	public function disabled_notice() {
		if ( ! $this->is_banner_screen( 'edit' ) && ! $this->is_banner_screen( 'post' ) ) {
			return;
		}

		$settings = get_option( 'bloom_desktop_announcement_bar_settings', array() );
		if ( ! isset( $settings['enabled'] ) || ! empty( $settings['enabled'] ) ) {
			return;
		}
		?>
		<div class="notice notice-warning">
			<p>
				<?php
				printf(
					/* translators: %s: link to the settings */
					esc_html__( 'Banners are turned off: only the ones added with a block or shortcode show on the site. Turn them on in %s.', 'bloom-desktop-announcement-bar' ),
					'<a href="' . esc_url( Bloom_Desktop_Announcement_Bar_Settings::get_page_url() ) . '">' . esc_html__( 'Banners → Settings', 'bloom-desktop-announcement-bar' ) . '</a>'
				);
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Add the position, schedule and shortcode columns to the banner list.
	 *
	 * @param array $columns List columns.
	 * @return array List columns.
	 */
	public function list_columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['bloom_desktop_announcement_bar_position'] = __( 'Where it shows', 'bloom-desktop-announcement-bar' );
				$new['bloom_desktop_announcement_bar_state']    = __( 'Status', 'bloom-desktop-announcement-bar' );
				$new['bloom_desktop_announcement_bar_shortcode'] = __( 'Shortcode', 'bloom-desktop-announcement-bar' );
			}
		}
		return $new;
	}

	/**
	 * Render a custom column of the banner list.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Post ID.
	 */
	public function render_list_column( $column, $post_id ) {
		$banner = Bloom_Desktop_Announcement_Bar_Banner::get( $post_id );
		if ( ! $banner ) {
			return;
		}

		if ( 'bloom_desktop_announcement_bar_position' === $column ) {
			$positions = Bloom_Desktop_Announcement_Bar_Banner::positions();
			echo '<strong>' . esc_html( Bloom_Desktop_Announcement_Bar_Banner::describe_pages( $banner['options'] ) ) . '</strong>';
			if ( Bloom_Desktop_Announcement_Bar_Banner::is_automatic( $banner['options'] ) ) {
				echo '<br><span class="description">' . esc_html( $positions[ $banner['options']['position'] ]['label'] ) . '</span>';
			}
		}

		if ( 'bloom_desktop_announcement_bar_state' === $column ) {
			echo wp_kses( $this->state_html( $banner ), self::snippet_html() );
		}

		if ( 'bloom_desktop_announcement_bar_shortcode' === $column ) {
			printf(
				'<input type="text" readonly class="bloom-desktop-announcement-bar-list-shortcode" value="%1$s" aria-label="%2$s" />',
				esc_attr( Bloom_Desktop_Announcement_Bar_Banner::shortcode( $post_id ) ),
				esc_attr__( 'Shortcode', 'bloom-desktop-announcement-bar' )
			);
		}
	}

	/**
	 * Add Duplicate to the row actions of the banner list.
	 *
	 * @param array   $actions Row actions.
	 * @param WP_Post $post    Post object.
	 * @return array Row actions.
	 */
	public function row_actions( $actions, $post ) {
		if ( Bloom_Desktop_Announcement_Bar_Banner::POST_TYPE !== $post->post_type || 'trash' === $post->post_status || ! current_user_can( 'edit_post', $post->ID ) ) {
			return $actions;
		}

		$url = wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'bloom_desktop_announcement_bar_duplicate',
					'banner' => $post->ID,
				),
				admin_url( 'admin-post.php' )
			),
			'bloom_desktop_announcement_bar_duplicate_' . $post->ID
		);

		$actions['bloom_desktop_announcement_bar_duplicate'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Duplicate', 'bloom-desktop-announcement-bar' ) . '</a>';

		return $actions;
	}

	/**
	 * Duplicate a banner, as a draft.
	 */
	public function handle_duplicate() {
		$banner_id = isset( $_GET['banner'] ) ? absint( $_GET['banner'] ) : 0;
		check_admin_referer( 'bloom_desktop_announcement_bar_duplicate_' . $banner_id );

		$post_type_object = get_post_type_object( Bloom_Desktop_Announcement_Bar_Banner::POST_TYPE );
		if ( ! current_user_can( 'edit_post', $banner_id ) || ! current_user_can( $post_type_object->cap->create_posts ) ) {
			wp_die( esc_html__( 'You are not allowed to duplicate this banner.', 'bloom-desktop-announcement-bar' ), 403 );
		}

		$banner = Bloom_Desktop_Announcement_Bar_Banner::get( $banner_id );
		if ( ! $banner ) {
			wp_die( esc_html__( 'Banner not found.', 'bloom-desktop-announcement-bar' ), 404 );
		}

		$new_id = wp_insert_post(
			array(
				'post_type'    => Bloom_Desktop_Announcement_Bar_Banner::POST_TYPE,
				// A draft, so the copy doesn't show on the site next to the original.
				'post_status'  => 'draft',
				/* translators: %s: banner name */
				'post_title'   => wp_slash( sprintf( __( '%s (copy)', 'bloom-desktop-announcement-bar' ), Bloom_Desktop_Announcement_Bar_Banner::name( $banner['title'], $banner['text'], $banner['id'] ) ) ),
				'post_content' => wp_slash( $banner['text'] ),
			),
			true
		);

		if ( is_wp_error( $new_id ) ) {
			wp_die( esc_html( $new_id->get_error_message() ) );
		}

		Bloom_Desktop_Announcement_Bar_Banner::save_options( $new_id, $banner['options'], false );

		wp_safe_redirect( get_edit_post_link( $new_id, 'raw' ) );
		exit;
	}
}
