<?php
/**
 * Shortcode Handler and Banner Rendering
 *
 * @package Bloom_Desktop_Announcement_Bar
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Bloom_Desktop_Announcement_Bar_Shortcode
 *
 * Banners are rendered as HTML on the server, so their text, links and
 * buttons work without JavaScript. The frontend script only adds the close
 * button, the countdown and the placements that need it.
 */
class Bloom_Desktop_Announcement_Bar_Shortcode {

	/**
	 * Instance of this class.
	 *
	 * @var object
	 */
	protected static $instance = null;

	/**
	 * IDs of the banners being rendered, so one can't be placed inside itself.
	 *
	 * @var array
	 */
	private $rendering = array();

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
		add_shortcode( 'bloom_desktop_banner', array( $this, 'render_shortcode' ) );
		add_action( 'init', array( $this, 'register_assets' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Register the frontend assets. The block editor and the admin previews use the same stylesheet.
	 */
	public function register_assets() {
		$ver = ( defined( 'WP_DEBUG' ) && WP_DEBUG ) ? time() : BLOOM_DESKTOP_ANNOUNCEMENT_BAR_VERSION;

		wp_register_style(
			'bloom-desktop-announcement-bar',
			BLOOM_DESKTOP_ANNOUNCEMENT_BAR_PLUGIN_URL . 'assets/css/banner.css',
			array(),
			$ver
		);

		wp_register_script(
			'bloom-desktop-announcement-bar',
			BLOOM_DESKTOP_ANNOUNCEMENT_BAR_PLUGIN_URL . 'assets/js/banner.js',
			array(),
			$ver,
			true
		);

		// Hides banners the visitor closed before the page is drawn, so they never flash.
		// It runs in the head, before the banners exist, by adding a style rule for them.
		wp_register_script( 'bloom-desktop-announcement-bar-closed', false, array(), $ver, false );
		wp_add_inline_script(
			'bloom-desktop-announcement-bar-closed',
			'(function(){try{var p="bloom-desktop-banner:",r="",n=Date.now(),i,k,v,s=window.localStorage,t=window.sessionStorage;'
			. 'function add(x){r+=\'[data-dismiss-key="\'+x.slice(p.length).replace(/[^0-9-]/g,"")+\'"],\';}'
			. 'for(i=s.length-1;i>=0;i--){k=s.key(i);if(k&&0===k.indexOf(p)){v=parseInt(s.getItem(k),10);if(v>n){add(k);}else{s.removeItem(k);}}}'
			. 'for(i=0;i<t.length;i++){k=t.key(i);if(k&&0===k.indexOf(p)){add(k);}}'
			. 'if(r){var e=document.createElement("style");e.textContent=r.slice(0,-1)+"{display:none!important}";document.head.appendChild(e);}}catch(e){}})();'
		);
	}

	/**
	 * Enqueue all frontend assets.
	 * Called directly when needed (e.g. from render_banner) to guarantee
	 * assets are loaded regardless of page type or page builder context.
	 */
	public function enqueue_frontend_assets() {
		if ( wp_script_is( 'bloom-desktop-announcement-bar', 'enqueued' ) ) {
			return;
		}

		if ( ! wp_script_is( 'bloom-desktop-announcement-bar', 'registered' ) ) {
			$this->register_assets();
		}

		wp_enqueue_style( 'bloom-desktop-announcement-bar' );
		wp_enqueue_script( 'bloom-desktop-announcement-bar' );
		// In the head when enqueued in time; banners added later by a shortcode get it in the footer.
		wp_enqueue_script( 'bloom-desktop-announcement-bar-closed' );

		// Pass translatable strings to JS.
		wp_add_inline_script(
			'bloom-desktop-announcement-bar',
			'window.bloomDesktopAnnouncementBarI18n = ' . wp_json_encode(
				array(
					/* translators: Short for days, after a number in the countdown (3d). */
					'days'    => _x( 'd', 'countdown days', 'bloom-desktop-announcement-bar' ),
					/* translators: Short for hours, after a number in the countdown (4h). */
					'hours'   => _x( 'h', 'countdown hours', 'bloom-desktop-announcement-bar' ),
					/* translators: Short for minutes, after a number in the countdown (12m). */
					'minutes' => _x( 'm', 'countdown minutes', 'bloom-desktop-announcement-bar' ),
					/* translators: Short for seconds, after a number in the countdown (9s). */
					'seconds' => _x( 's', 'countdown seconds', 'bloom-desktop-announcement-bar' ),
				),
				JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
			) . ';',
			'before'
		);
	}

	/**
	 * Enqueue frontend assets via WordPress hook.
	 * Detects the shortcode or block in the current post content.
	 */
	public function enqueue_assets() {
		global $post;

		if ( ! is_a( $post, 'WP_Post' ) ) {
			return;
		}

		if (
			has_shortcode( $post->post_content, 'bloom_desktop_banner' ) ||
			has_block( 'bloom-desktop/banner', $post )
		) {
			$this->enqueue_frontend_assets();
		}
	}

	/**
	 * Render the shortcode.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string HTML output.
	 */
	public function render_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id' => '',
			),
			$atts,
			'bloom_desktop_banner'
		);

		$banner = Bloom_Desktop_Announcement_Bar_Banner::get( absint( $atts['id'] ) );
		if ( ! $banner || 'trash' === $banner['status'] ) {
			return '';
		}

		// Drafts and private banners are only shown to the people who can edit them.
		if ( 'publish' !== $banner['status'] && ! current_user_can( 'edit_post', $banner['id'] ) ) {
			return '';
		}

		// Placed by hand: the page rules don't apply, the schedule and the audience do.
		if ( ! Bloom_Desktop_Announcement_Bar_Display::is_shown_now( $banner['options'] ) ) {
			return '';
		}

		// Each banner shows once: at its own position or where it was added.
		$display = Bloom_Desktop_Announcement_Bar_Display::get_instance();
		if ( $display->was_printed( $banner['id'] ) ) {
			return '';
		}

		$html = $this->render_banner( $banner, 'inline' );
		if ( '' !== $html ) {
			$display->mark_placed( $banner['id'] );
		}

		return $html;
	}

	/**
	 * Render a banner, for the shortcode, the block and the preview request.
	 *
	 * @param array  $banner  Banner, as returned by Bloom_Desktop_Announcement_Bar_Banner::get().
	 * @param string $context 'auto' at its position on the site, 'inline' where a block or
	 *                        shortcode puts it, 'preview' in the admin.
	 * @return string HTML output.
	 */
	public function render_banner( $banner, $context = 'inline' ) {
		ob_start();
		$this->print_banner( $banner, $context );
		return trim( ob_get_clean() );
	}

	/**
	 * Print a banner. Every value is escaped where it is printed.
	 *
	 * @param array  $banner  Banner, as returned by Bloom_Desktop_Announcement_Bar_Banner::get().
	 * @param string $context 'auto' at its position on the site, 'inline' where a block or
	 *                        shortcode puts it, 'preview' in the admin.
	 */
	public function print_banner( $banner, $context = 'inline' ) {
		// A banner whose text holds its own shortcode, directly or through another
		// banner, would render forever.
		if ( isset( $this->rendering[ $banner['id'] ] ) ) {
			return;
		}
		$this->rendering[ $banner['id'] ] = true;

		$options = $banner['options'];
		$buttons = Bloom_Desktop_Announcement_Bar_Banner::buttons( $options );
		// Sanitized again here, as it is printed: the text may have been saved outside the banner editor.
		$text = $this->render_text( Bloom_Desktop_Announcement_Bar_Banner::sanitize_text( $banner['text'] ) );

		// Only the text can hold other banners.
		unset( $this->rendering[ $banner['id'] ] );

		$countdown = $options['countdown'] && $options['countdown_date'];

		if ( '' === trim( wp_strip_all_tags( $text ) ) && ! $buttons && ! $countdown ) {
			return;
		}

		if ( 'preview' !== $context ) {
			$this->enqueue_frontend_assets();
		}

		// Generate unique ID for this instance.
		static $instance = 0;
		$instance++;
		$block_id = 'bloom-desktop-banner-' . (int) $banner['id'] . '-' . $instance;

		// The preview draws a top or bottom banner in place, as a bar or a floating card.
		if ( 'auto' === $context ) {
			$position = $options['position'];
		} elseif ( 'preview' === $context && 'manual' !== $options['page_rule'] ) {
			$position = 'preview';
		} else {
			$position = 'inline';
		}

		$classes = array(
			'bloom-desktop-banner',
			'bloom-desktop-banner--' . $options['style'],
			'bloom-desktop-banner--' . $position,
			'bloom-desktop-banner--layout-' . $options['layout'],
			'bloom-desktop-banner--align-' . $options['align'],
			'bloom-desktop-banner--size-' . $options['size'],
			'bloom-desktop-banner--' . $options['density'],
			'bloom-desktop-banner--width-' . $options['width'],
			'bloom-desktop-banner--animation-' . $options['animation'],
		);
		if ( $options['shadow'] ) {
			$classes[] = 'bloom-desktop-banner--shadow';
		}
		if ( 'all' !== $options['devices'] && 'preview' !== $context ) {
			$classes[] = 'bloom-desktop-banner--only-' . $options['devices'];
		}
		if ( $options['closable'] ) {
			$classes[] = 'bloom-desktop-banner--closable';
		}

		// Colors and radius chosen for this banner override the ones of the style.
		$style = '';
		foreach ( Bloom_Desktop_Announcement_Bar_Banner::color_options() as $key => $color ) {
			// The second color of a gradient only applies to the Gradient style.
			if ( 'gradient_end' === $key && 'gradient' !== $options['style'] ) {
				continue;
			}
			if ( $options[ $key ] ) {
				$style .= $color['variable'] . ':' . $options[ $key ] . ';';
			}
		}
		if ( '' !== $options['radius'] ) {
			$style .= '--bloom-desktop-banner-radius:' . (int) $options['radius'] . 'px;';
		}

		$attributes = array(
			'id'               => $block_id,
			'class'            => implode( ' ', $classes ),
			'aria-label'       => '' !== $options['label'] ? $options['label'] : __( 'Announcement', 'bloom-desktop-announcement-bar' ),
			'data-banner'      => (int) $banner['id'],
			// Changes when the banner is edited, so a closed banner shows again after a change.
			'data-dismiss-key' => (int) $banner['id'] . '-' . (int) $banner['modified'],
		);
		if ( $style ) {
			$attributes['style'] = $style;
		}
		if ( $options['closable'] ) {
			$attributes['data-close-days'] = (int) $options['close_days'];
		}
		$end = Bloom_Desktop_Announcement_Bar_Banner::effective_end( $options );
		if ( $end && 'preview' !== $context ) {
			// Pages served from a cache keep showing a banner after its end; the script hides it.
			$attributes['data-end'] = $end * 1000;
		}
		if ( 'preview' === $context ) {
			$attributes['data-preview'] = '1';
		}
		if ( 'auto' === $context && 'selector' === $options['position'] ) {
			$attributes['data-target'] = $options['selector'];
			// Shown once the script has moved it into place.
			$attributes['hidden'] = 'hidden';
		}

		?>
		<section<?php $this->print_attributes( $attributes ); ?>>
			<div class="bloom-desktop-banner-inner">
				<?php $this->print_visual( $options ); ?>

				<div class="bloom-desktop-banner-body">
					<?php if ( '' !== trim( wp_strip_all_tags( $text ) ) ) : ?>
					<div class="bloom-desktop-banner-text"><?php echo wp_kses_post( $text ); ?></div>
					<?php endif; ?>

					<?php
					if ( $countdown ) {
						$this->print_countdown( $options );
					}
					?>
				</div>

				<?php if ( $buttons ) : ?>
				<div class="bloom-desktop-banner-actions">
					<?php foreach ( $buttons as $button ) : ?>
					<a class="bloom-desktop-banner-button bloom-desktop-banner-button--<?php echo esc_attr( $button['style'] ); ?>"
					   href="<?php echo esc_url( $button['url'] ); ?>"
						<?php if ( $button['new_tab'] ) : ?>target="_blank" rel="noopener noreferrer"<?php endif; ?>>
						<?php echo esc_html( $button['text'] ); ?>
						<?php if ( 'link' === $button['style'] ) : ?>
						<svg class="bloom-desktop-banner-arrow" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
						<?php endif; ?>
						<?php if ( $button['new_tab'] ) : ?>
						<span class="bloom-desktop-banner-sr"><?php esc_html_e( '(opens in a new tab)', 'bloom-desktop-announcement-bar' ); ?></span>
						<?php endif; ?>
					</a>
					<?php endforeach; ?>
				</div>
				<?php endif; ?>
			</div>

			<?php if ( $options['closable'] ) : ?>
			<?php // Shown by the script, which is what makes it work. ?>
			<button type="button" class="bloom-desktop-banner-close" hidden>
				<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M6 6l12 12"/><path d="M18 6 6 18"/></svg>
				<span class="bloom-desktop-banner-sr"><?php esc_html_e( 'Close this announcement', 'bloom-desktop-announcement-bar' ); ?></span>
			</button>
			<?php endif; ?>
		</section>
		<?php
	}

	/**
	 * Prepare the banner text: typography and, unless turned off, shortcodes.
	 *
	 * @param string $text Sanitized HTML.
	 * @return string HTML.
	 */
	private function render_text( $text ) {
		$settings       = get_option( 'bloom_desktop_announcement_bar_settings', array() );
		$run_shortcodes = isset( $settings['render_shortcodes'] ) ? ! empty( $settings['render_shortcodes'] ) : true;

		$text = wptexturize( convert_smilies( (string) $text ) );

		return $run_shortcodes ? do_shortcode( $text ) : $text;
	}

	/**
	 * Print the icon or image before the text.
	 *
	 * @param array $options Banner options.
	 */
	private function print_visual( $options ) {
		if ( 'icon' === $options['visual'] ) {
			$icons = Bloom_Desktop_Announcement_Bar_Banner::icons();
			if ( ! isset( $icons[ $options['icon'] ] ) ) {
				return;
			}
			// The icon decorates the text, which says it all.
			echo '<span class="bloom-desktop-banner-visual bloom-desktop-banner-visual--icon"><svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false">'
				. wp_kses( $icons[ $options['icon'] ]['svg'], self::svg_html() )
				. '</svg></span>';
			return;
		}

		if ( 'image' === $options['visual'] && $options['image_id'] ) {
			// The alt text of the Media Library; an image without one is treated as decorative.
			$image = wp_get_attachment_image(
				$options['image_id'],
				'medium',
				false,
				array(
					'class'    => 'bloom-desktop-banner-image',
					'loading'  => 'eager',
					'decoding' => 'async',
					'sizes'    => '96px',
				)
			);
			if ( $image ) {
				echo '<span class="bloom-desktop-banner-visual bloom-desktop-banner-visual--image">' . wp_kses_post( $image ) . '</span>';
			}
		}
	}

	/**
	 * Render the countdown. The numbers are hidden from screen readers, which
	 * read the end date instead: a number that changes every second is noise.
	 *
	 * @param array $options Banner options.
	 */
	private function print_countdown( $options ) {
		$target = (int) $options['countdown_date'];
		$left   = max( 0, $target - time() );

		$parts = array(
			'days'    => array( floor( $left / DAY_IN_SECONDS ), _x( 'd', 'countdown days', 'bloom-desktop-announcement-bar' ) ),
			'hours'   => array( floor( ( $left % DAY_IN_SECONDS ) / HOUR_IN_SECONDS ), _x( 'h', 'countdown hours', 'bloom-desktop-announcement-bar' ) ),
			'minutes' => array( floor( ( $left % HOUR_IN_SECONDS ) / MINUTE_IN_SECONDS ), _x( 'm', 'countdown minutes', 'bloom-desktop-announcement-bar' ) ),
			'seconds' => array( $left % MINUTE_IN_SECONDS, _x( 's', 'countdown seconds', 'bloom-desktop-announcement-bar' ) ),
		);

		$date = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $target );
		?>
		<p class="bloom-desktop-banner-countdown" data-countdown="<?php echo esc_attr( $target * 1000 ); ?>" data-action="<?php echo esc_attr( $options['countdown_action'] ); ?>">
			<?php if ( '' !== $options['countdown_label'] ) : ?>
			<span class="bloom-desktop-banner-countdown-label"><?php echo esc_html( $options['countdown_label'] ); ?></span>
			<?php endif; ?>
			<span class="bloom-desktop-banner-countdown-time" aria-hidden="true">
				<?php foreach ( $parts as $unit => $part ) : ?>
				<span class="bloom-desktop-banner-countdown-part" data-unit="<?php echo esc_attr( $unit ); ?>"><b><?php echo esc_html( str_pad( (string) (int) $part[0], 2, '0', STR_PAD_LEFT ) ); ?></b><?php echo esc_html( $part[1] ); ?></span>
				<?php endforeach; ?>
			</span>
			<span class="bloom-desktop-banner-sr">
				<?php
				/* translators: %s: date and time the countdown ends */
				echo esc_html( sprintf( __( 'Ends on %s.', 'bloom-desktop-announcement-bar' ), $date ) );
				?>
			</span>
		</p>
		<?php
	}

	/**
	 * SVG elements allowed in the icons.
	 *
	 * @return array Tags and attributes, for wp_kses().
	 */
	private static function svg_html() {
		$shape = array(
			'd'      => true,
			'cx'     => true,
			'cy'     => true,
			'r'      => true,
			'x'      => true,
			'y'      => true,
			'width'  => true,
			'height' => true,
			'rx'     => true,
		);
		return array(
			'path'   => $shape,
			'circle' => $shape,
			'rect'   => $shape,
		);
	}

	/**
	 * Print HTML attributes, each with a leading space.
	 *
	 * @param array $attributes Values keyed by attribute name.
	 */
	private function print_attributes( $attributes ) {
		foreach ( $attributes as $name => $value ) {
			echo ' ' . esc_attr( $name ) . '="' . esc_attr( (string) $value ) . '"';
		}
	}
}
