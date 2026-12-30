<?php
/**
 * Banner data: options, defaults, sanitizing, loading and saving.
 *
 * @package Bloom_Desktop_Announcement_Bar
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Bloom_Desktop_Announcement_Bar_Banner
 *
 * The single source of truth for what a banner is. The editor, the settings,
 * the shortcode, the block and the automatic placement all go through it.
 */
class Bloom_Desktop_Announcement_Bar_Banner {

	/**
	 * Post type of banners.
	 */
	const POST_TYPE = 'bloom_desktop_banner';

	/**
	 * Post meta holding the options of a banner. Its text is the post content.
	 */
	const META_OPTIONS = '_bloom_desktop_announcement_bar_options';

	/**
	 * Limits.
	 */
	const MAX_TEXT_LENGTH     = 2000;
	const MAX_LABEL_LENGTH    = 100;
	const MAX_BUTTON_LENGTH   = 60;
	const MAX_SELECTOR_LENGTH = 200;
	const MAX_PATHS_LENGTH    = 2000;
	const MAX_PAGES           = 500;
	const MAX_TYPES           = 50;
	const BUTTONS             = 2;

	/**
	 * Get the banner styles.
	 *
	 * @return array Labels keyed by style.
	 */
	public static function styles() {
		return array(
			'solid'    => __( 'Solid', 'bloom-desktop-announcement-bar' ),
			'soft'     => __( 'Soft', 'bloom-desktop-announcement-bar' ),
			'light'    => __( 'Light', 'bloom-desktop-announcement-bar' ),
			'dark'     => __( 'Dark', 'bloom-desktop-announcement-bar' ),
			'gradient' => __( 'Gradient', 'bloom-desktop-announcement-bar' ),
			'warm'     => __( 'Warm', 'bloom-desktop-announcement-bar' ),
		);
	}

	/**
	 * Colors of each style, used for the swatches of the style picker and as
	 * the values shown when a color field is left empty. They match banner.css.
	 *
	 * @return array Colors keyed by style, then by option.
	 */
	public static function style_colors() {
		return array(
			'solid'    => array(
				'bg_color'     => '#1d4ed8',
				'gradient_end' => '#1d4ed8',
				'text_color'   => '#ffffff',
				'link_color'   => '#ffffff',
				'button_bg'    => '#ffffff',
				'button_text'  => '#1d4ed8',
			),
			'soft'     => array(
				'bg_color'     => '#eff6ff',
				'gradient_end' => '#eff6ff',
				'text_color'   => '#1e3a8a',
				'link_color'   => '#1d4ed8',
				'button_bg'    => '#1d4ed8',
				'button_text'  => '#ffffff',
			),
			'light'    => array(
				'bg_color'     => '#ffffff',
				'gradient_end' => '#ffffff',
				'text_color'   => '#111827',
				'link_color'   => '#1d4ed8',
				'button_bg'    => '#111827',
				'button_text'  => '#ffffff',
			),
			'dark'     => array(
				'bg_color'     => '#111827',
				'gradient_end' => '#111827',
				'text_color'   => '#f9fafb',
				'link_color'   => '#93c5fd',
				'button_bg'    => '#f9fafb',
				'button_text'  => '#111827',
			),
			'gradient' => array(
				'bg_color'     => '#6d28d9',
				'gradient_end' => '#be185d',
				'text_color'   => '#ffffff',
				'link_color'   => '#ffffff',
				'button_bg'    => '#ffffff',
				'button_text'  => '#6d28d9',
			),
			'warm'     => array(
				'bg_color'     => '#fef3c7',
				'gradient_end' => '#fef3c7',
				'text_color'   => '#78350f',
				'link_color'   => '#92400e',
				'button_bg'    => '#92400e',
				'button_text'  => '#ffffff',
			),
		);
	}

	/**
	 * Options that hold a color. Empty means the color of the style.
	 *
	 * @return array Arrays with 'label' and the CSS 'variable' it sets, keyed by option.
	 */
	public static function color_options() {
		return array(
			'bg_color'     => array(
				'label'    => __( 'Background', 'bloom-desktop-announcement-bar' ),
				'variable' => '--bloom-desktop-banner-bg',
			),
			'gradient_end' => array(
				'label'    => __( 'Gradient end', 'bloom-desktop-announcement-bar' ),
				'variable' => '--bloom-desktop-banner-bg-end',
			),
			'text_color'   => array(
				'label'    => __( 'Text', 'bloom-desktop-announcement-bar' ),
				'variable' => '--bloom-desktop-banner-text',
			),
			'link_color'   => array(
				'label'    => __( 'Links', 'bloom-desktop-announcement-bar' ),
				'variable' => '--bloom-desktop-banner-link',
			),
			'button_bg'    => array(
				'label'    => __( 'Button background', 'bloom-desktop-announcement-bar' ),
				'variable' => '--bloom-desktop-banner-button-bg',
			),
			'button_text'  => array(
				'label'    => __( 'Button text', 'bloom-desktop-announcement-bar' ),
				'variable' => '--bloom-desktop-banner-button-text',
			),
		);
	}

	/**
	 * Get where a banner can be placed.
	 *
	 * @return array Arrays with 'label' and 'description', keyed by position.
	 */
	public static function positions() {
		return array(
			'top'      => array(
				'label'       => __( 'Top of the page', 'bloom-desktop-announcement-bar' ),
				'description' => __( 'Above the header. Scrolls away with the page.', 'bloom-desktop-announcement-bar' ),
			),
			'sticky'   => array(
				'label'       => __( 'Top, always visible', 'bloom-desktop-announcement-bar' ),
				'description' => __( 'Above the header, and stays at the top while scrolling.', 'bloom-desktop-announcement-bar' ),
			),
			'bottom'   => array(
				'label'       => __( 'Bottom of the screen', 'bloom-desktop-announcement-bar' ),
				'description' => __( 'Floats over the bottom of the screen. The page gets room so nothing is hidden behind it.', 'bloom-desktop-announcement-bar' ),
			),
			'selector' => array(
				'label'       => __( 'Inside a theme element', 'bloom-desktop-announcement-bar' ),
				'description' => __( 'At the start of an element of your theme, such as the header.', 'bloom-desktop-announcement-bar' ),
			),
		);
	}

	/**
	 * Get the layouts of a banner placed at the top or bottom.
	 *
	 * @return array Labels keyed by layout.
	 */
	public static function layouts() {
		return array(
			'bar'      => __( 'Full-width bar', 'bloom-desktop-announcement-bar' ),
			'floating' => __( 'Floating card, with space around it', 'bloom-desktop-announcement-bar' ),
		);
	}

	/**
	 * Get where on the site a banner can be shown.
	 *
	 * @return array Arrays with 'label', 'description' and 'icon' (a dashicon), keyed by rule.
	 */
	public static function page_rules() {
		return array(
			'all'     => array(
				'label'       => __( 'Every page', 'bloom-desktop-announcement-bar' ),
				'description' => __( 'The whole site, blog posts included.', 'bloom-desktop-announcement-bar' ),
				'icon'        => 'admin-site-alt3',
			),
			'front'   => array(
				'label'       => __( 'Only the homepage', 'bloom-desktop-announcement-bar' ),
				'description' => __( 'Nowhere else.', 'bloom-desktop-announcement-bar' ),
				'icon'        => 'admin-home',
			),
			'include' => array(
				'label'       => __( 'Only some pages', 'bloom-desktop-announcement-bar' ),
				'description' => __( 'The pages, posts or other content you select.', 'bloom-desktop-announcement-bar' ),
				'icon'        => 'yes-alt',
			),
			'exclude' => array( // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- A choice of the editor, not a query argument.
				'label'       => __( 'Every page except some', 'bloom-desktop-announcement-bar' ),
				'description' => __( 'All but the pages, posts or other content you select.', 'bloom-desktop-announcement-bar' ),
				'icon'        => 'remove',
			),
			'manual'  => array(
				'label'       => __( 'Only where I add it', 'bloom-desktop-announcement-bar' ),
				'description' => __( 'With the block or the shortcode. Nowhere on its own.', 'bloom-desktop-announcement-bar' ),
				'icon'        => 'shortcode',
			),
		);
	}

	/**
	 * Get the content types a banner can be limited to: pages, posts and the
	 * public ones added by the theme or other plugins.
	 *
	 * @return array WP_Post_Type objects keyed by name, pages and posts first.
	 */
	public static function content_types() {
		$types = array_filter( get_post_types( array( 'public' => true ), 'objects' ), 'is_post_type_viewable' );
		unset( $types['attachment'] );

		return array_merge( array_intersect_key( array_flip( array( 'page', 'post' ) ), $types ), $types );
	}

	/**
	 * Name of a whole content type, such as "All Posts".
	 *
	 * @param WP_Post_Type $type Content type.
	 * @return string Plain text.
	 */
	public static function type_label( $type ) {
		/* translators: %s: name of a content type, such as Posts or Products */
		return sprintf( __( 'All %s', 'bloom-desktop-announcement-bar' ), $type->labels->name );
	}

	/**
	 * Whether a banner shows on its own, not only where a block or shortcode puts it.
	 *
	 * @param array $options Banner options.
	 * @return bool
	 */
	public static function is_automatic( $options ) {
		return ! in_array( $options['page_rule'], array( '', 'manual' ), true );
	}

	/**
	 * Say in words where a banner shows: "Every page", "Only on: About, Contact".
	 *
	 * @param array $options Banner options.
	 * @return string Plain text.
	 */
	public static function describe_pages( $options ) {
		$rules = self::page_rules();
		$rule  = $options['page_rule'];
		$names = array();

		if ( '' === $rule ) {
			return __( 'Nowhere yet: choose where it shows', 'bloom-desktop-announcement-bar' );
		}

		if ( 'include' === $rule || 'exclude' === $rule ) {
			foreach ( array_intersect_key( self::content_types(), array_flip( $options['types'] ) ) as $type ) {
				$names[] = self::type_label( $type );
			}
			foreach ( $options['pages'] as $page_id ) {
				if ( get_post( $page_id ) ) {
					$name    = wp_strip_all_tags( get_the_title( $page_id ) );
					$names[] = html_entity_decode( '' !== $name ? $name : '#' . $page_id, ENT_QUOTES, 'UTF-8' );
				}
			}
		}

		$more = count( $names ) - 5;
		$list = implode( ', ', array_slice( $names, 0, 5 ) );
		if ( $more > 0 ) {
			/* translators: 1: list of page names, 2: how many more there are */
			$list = sprintf( __( '%1$s and %2$d more', 'bloom-desktop-announcement-bar' ), $list, $more );
		}

		if ( 'include' === $rule ) {
			/* translators: %s: list of page names */
			return $names ? sprintf( __( 'Only on: %s', 'bloom-desktop-announcement-bar' ), $list ) : __( 'Nowhere yet: nothing is selected', 'bloom-desktop-announcement-bar' );
		}
		if ( 'exclude' === $rule && $names ) {
			/* translators: %s: list of page names */
			return sprintf( __( 'Every page except: %s', 'bloom-desktop-announcement-bar' ), $list );
		}
		return 'exclude' === $rule ? $rules['all']['label'] : $rules[ $rule ]['label'];
	}

	/**
	 * Say in words where, to whom and when a banner shows.
	 *
	 * @param array $options Banner options.
	 * @return array Plain texts keyed by label.
	 */
	public static function describe( $options ) {
		$automatic = self::is_automatic( $options );
		$pages     = self::describe_pages( $options );

		if ( in_array( $options['page_rule'], array( 'all', 'exclude' ), true ) ) {
			$never = array_filter( explode( "\n", $options['exclude_paths'] ) );
			if ( 'all' === $options['page_rule'] && $options['hide_on_posts'] ) {
				array_unshift( $never, __( 'blog posts', 'bloom-desktop-announcement-bar' ) );
			}
			if ( $never ) {
				/* translators: 1: where the banner shows, such as "Every page", 2: list of exceptions */
				$pages = sprintf( __( '%1$s. Never on: %2$s', 'bloom-desktop-announcement-bar' ), $pages, implode( ', ', $never ) );
			}
		}

		$rows = array( __( 'Pages', 'bloom-desktop-announcement-bar' ) => $pages );

		if ( $automatic ) {
			$positions = self::positions();

			$rows[ __( 'Position', 'bloom-desktop-announcement-bar' ) ] = $positions[ $options['position'] ]['label'];
		}

		$audiences = self::audiences();
		$devices   = self::devices();

		$rows[ __( 'Visitors', 'bloom-desktop-announcement-bar' ) ] = $audiences[ $options['audience'] ] . ( 'all' === $options['devices'] ? '' : '. ' . $devices[ $options['devices'] ] );

		$format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		$end    = self::effective_end( $options );
		if ( $options['start'] && $end ) {
			/* translators: 1: start date, 2: end date */
			$when = sprintf( __( 'From %1$s to %2$s', 'bloom-desktop-announcement-bar' ), wp_date( $format, $options['start'] ), wp_date( $format, $end ) );
		} elseif ( $options['start'] ) {
			/* translators: %s: date and time */
			$when = sprintf( __( 'From %s', 'bloom-desktop-announcement-bar' ), wp_date( $format, $options['start'] ) );
		} elseif ( $end ) {
			/* translators: %s: date and time */
			$when = sprintf( __( 'Until %s', 'bloom-desktop-announcement-bar' ), wp_date( $format, $end ) );
		} else {
			$when = __( 'Always, once published', 'bloom-desktop-announcement-bar' );
		}
		$rows[ __( 'When', 'bloom-desktop-announcement-bar' ) ] = $when;

		return $rows;
	}

	/**
	 * Get who sees a banner.
	 *
	 * @return array Labels keyed by audience.
	 */
	public static function audiences() {
		return array(
			'all'    => __( 'Everyone', 'bloom-desktop-announcement-bar' ),
			'guests' => __( 'Visitors who are not logged in', 'bloom-desktop-announcement-bar' ),
			'users'  => __( 'Logged-in users', 'bloom-desktop-announcement-bar' ),
		);
	}

	/**
	 * Get the devices a banner is shown on.
	 *
	 * @return array Labels keyed by device rule.
	 */
	public static function devices() {
		return array(
			'all'     => __( 'Phones and computers', 'bloom-desktop-announcement-bar' ),
			'desktop' => __( 'Only on screens wider than 782 px', 'bloom-desktop-announcement-bar' ),
			'mobile'  => __( 'Only on screens up to 782 px', 'bloom-desktop-announcement-bar' ),
		);
	}

	/**
	 * Get the alignments of the banner content.
	 *
	 * @return array Labels keyed by alignment.
	 */
	public static function alignments() {
		return array(
			'center' => __( 'Centered', 'bloom-desktop-announcement-bar' ),
			'left'   => __( 'Left', 'bloom-desktop-announcement-bar' ),
			'spread' => __( 'Text left, buttons right', 'bloom-desktop-announcement-bar' ),
		);
	}

	/**
	 * Get the text sizes.
	 *
	 * @return array Labels keyed by size.
	 */
	public static function sizes() {
		return array(
			'small'  => __( 'Small', 'bloom-desktop-announcement-bar' ),
			'normal' => __( 'Normal', 'bloom-desktop-announcement-bar' ),
			'large'  => __( 'Large', 'bloom-desktop-announcement-bar' ),
		);
	}

	/**
	 * Get the heights.
	 *
	 * @return array Labels keyed by density.
	 */
	public static function densities() {
		return array(
			'compact'     => __( 'Compact', 'bloom-desktop-announcement-bar' ),
			'normal'      => __( 'Normal', 'bloom-desktop-announcement-bar' ),
			'comfortable' => __( 'Comfortable', 'bloom-desktop-announcement-bar' ),
		);
	}

	/**
	 * Get the widths of the content inside the banner.
	 *
	 * @return array Labels keyed by width.
	 */
	public static function widths() {
		return array(
			'contained' => __( 'Contained, centered', 'bloom-desktop-announcement-bar' ),
			'full'      => __( 'Full width', 'bloom-desktop-announcement-bar' ),
		);
	}

	/**
	 * Get the ways a banner appears.
	 *
	 * @return array Labels keyed by animation.
	 */
	public static function animations() {
		return array(
			'none'  => __( 'No animation', 'bloom-desktop-announcement-bar' ),
			'slide' => __( 'Slide in', 'bloom-desktop-announcement-bar' ),
			'fade'  => __( 'Fade in', 'bloom-desktop-announcement-bar' ),
		);
	}

	/**
	 * Get the button styles.
	 *
	 * @return array Labels keyed by button style.
	 */
	public static function button_styles() {
		return array(
			'primary' => __( 'Filled', 'bloom-desktop-announcement-bar' ),
			'outline' => __( 'Outline', 'bloom-desktop-announcement-bar' ),
			'link'    => __( 'Text link with arrow', 'bloom-desktop-announcement-bar' ),
		);
	}

	/**
	 * Get the things that can go before the text.
	 *
	 * @return array Labels keyed by visual.
	 */
	public static function visuals() {
		return array(
			'none'  => __( 'Nothing', 'bloom-desktop-announcement-bar' ),
			'icon'  => __( 'An icon', 'bloom-desktop-announcement-bar' ),
			'image' => __( 'An image or logo', 'bloom-desktop-announcement-bar' ),
		);
	}

	/**
	 * Get what happens when the countdown reaches zero.
	 *
	 * @return array Labels keyed by action.
	 */
	public static function countdown_actions() {
		return array(
			'hide' => __( 'Hide the banner', 'bloom-desktop-announcement-bar' ),
			'zero' => __( 'Keep the banner, showing zero', 'bloom-desktop-announcement-bar' ),
		);
	}

	/**
	 * Get the icons. Drawn as strokes on a 24 × 24 grid.
	 *
	 * Shapes have closing tags: wp_kses() drops the slash of <path/>, and the
	 * browser then puts each shape inside the one before and draws only the first.
	 *
	 * @return array Arrays with 'label' and 'svg' (inner SVG markup), keyed by icon.
	 */
	public static function icons() {
		return array(
			'announcement' => array(
				'label' => __( 'Announcement', 'bloom-desktop-announcement-bar' ),
				'svg'   => '<path d="M3 10v4a1 1 0 0 0 1 1h3l6 4V5L7 9H4a1 1 0 0 0-1 1z"></path><path d="M17 9a4 4 0 0 1 0 6"></path><path d="M19.5 6.5a8 8 0 0 1 0 11"></path>',
			),
			'info'         => array(
				'label' => __( 'Information', 'bloom-desktop-announcement-bar' ),
				'svg'   => '<circle cx="12" cy="12" r="9"></circle><path d="M12 16v-5"></path><path d="M12 8h.01"></path>',
			),
			'alert'        => array(
				'label' => __( 'Warning', 'bloom-desktop-announcement-bar' ),
				'svg'   => '<path d="M12 3.5 2.5 20h19L12 3.5z"></path><path d="M12 10v4"></path><path d="M12 17h.01"></path>',
			),
			'check'        => array(
				'label' => __( 'Check', 'bloom-desktop-announcement-bar' ),
				'svg'   => '<circle cx="12" cy="12" r="9"></circle><path d="m8 12 3 3 5-6"></path>',
			),
			'gift'         => array(
				'label' => __( 'Gift', 'bloom-desktop-announcement-bar' ),
				'svg'   => '<rect x="3" y="8" width="18" height="4" rx="1"></rect><path d="M5 12v8h14v-8"></path><path d="M12 8v12"></path><path d="M12 8C10 4 6 4 6 6.5S9 8 12 8zm0 0c2-4 6-4 6-1.5S15 8 12 8z"></path>',
			),
			'tag'          => array(
				'label' => __( 'Offer', 'bloom-desktop-announcement-bar' ),
				'svg'   => '<path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9-9-9z"></path><circle cx="8" cy="8" r="1.5"></circle>',
			),
			'truck'        => array(
				'label' => __( 'Shipping', 'bloom-desktop-announcement-bar' ),
				'svg'   => '<path d="M2 6h12v10H2z"></path><path d="M14 10h4l3 3v3h-7"></path><circle cx="6.5" cy="18" r="2"></circle><circle cx="17.5" cy="18" r="2"></circle>',
			),
			'clock'        => array(
				'label' => __( 'Clock', 'bloom-desktop-announcement-bar' ),
				'svg'   => '<circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path>',
			),
			'calendar'     => array(
				'label' => __( 'Event', 'bloom-desktop-announcement-bar' ),
				'svg'   => '<rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M3 10h18"></path><path d="M8 3v4"></path><path d="M16 3v4"></path>',
			),
			'star'         => array(
				'label' => __( 'Star', 'bloom-desktop-announcement-bar' ),
				'svg'   => '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3l-5.5 2.9 1-6.2L3 9.6l6.2-.9L12 3z"></path>',
			),
			'heart'        => array(
				'label' => __( 'Heart', 'bloom-desktop-announcement-bar' ),
				'svg'   => '<path d="M12 20s-7.5-4.5-9.2-9.2A5 5 0 0 1 12 7a5 5 0 0 1 9.2 3.8C19.5 15.5 12 20 12 20z"></path>',
			),
			'cookie'       => array(
				'label' => __( 'Cookie', 'bloom-desktop-announcement-bar' ),
				'svg'   => '<path d="M12 3a9 9 0 1 0 9 9 3 3 0 0 1-3-3 3 3 0 0 1-3-3 3 3 0 0 1-3-3z"></path><path d="M8.5 11.5h.01"></path><path d="M15 15h.01"></path><path d="M10 16h.01"></path>',
			),
		);
	}

	/**
	 * HTML allowed in the banner text.
	 *
	 * @return array Tags and attributes, for wp_kses().
	 */
	public static function text_html() {
		return array(
			// Links that open a new tab also get rel="noopener noreferrer": see sanitize_text().
			'a'      => array(
				'href'   => true,
				'title'  => true,
				'target' => true,
				'rel'    => true,
			),
			'p'      => array(),
			'br'     => array(),
			'strong' => array(),
			'b'      => array(),
			'em'     => array(),
			'i'      => array(),
			'u'      => array(),
			's'      => array(),
			'del'    => array(),
			'mark'   => array(),
			'small'  => array(),
			'code'   => array(),
			'span'   => array(
				'style' => true,
				'lang'  => true,
			),
		);
	}

	/**
	 * Options built into the plugin.
	 *
	 * @return array Options.
	 */
	public static function base_options() {
		$options = array(
			// Content.
			'label'            => '',
			'visual'           => 'icon',
			'icon'             => 'announcement',
			'image_id'         => 0,
			'countdown'        => false,
			'countdown_date'   => 0,
			'countdown_label'  => '',
			'countdown_action' => 'hide',

			// Where, who and when.
			'position'         => 'top',
			'selector'         => '',
			'layout'           => 'bar',
			// Empty until chosen: a banner never shows on its own without asking where.
			'page_rule'        => '',
			// Selected entries, of any content type, and whole content types.
			'pages'            => array(),
			'types'            => array(),
			'hide_on_posts'    => false,
			'exclude_paths'    => '',
			'audience'         => 'all',
			'devices'          => 'all',
			'start'            => 0,
			'end'              => 0,
			'closable'         => true,
			'close_days'       => 7,
			'animation'        => 'slide',

			// Look.
			'style'            => 'solid',
			'bg_color'         => '',
			'gradient_end'     => '',
			'text_color'       => '',
			'link_color'       => '',
			'button_bg'        => '',
			'button_text'      => '',
			'align'            => 'center',
			'size'             => 'normal',
			'density'          => 'normal',
			'width'            => 'contained',
			'radius'           => '',
			'shadow'           => false,
		);

		for ( $i = 1; $i <= self::BUTTONS; $i++ ) {
			$options[ 'button' . $i . '_text' ]    = '';
			$options[ 'button' . $i . '_url' ]     = '';
			$options[ 'button' . $i . '_style' ]   = 1 === $i ? 'primary' : 'outline';
			$options[ 'button' . $i . '_new_tab' ] = false;
		}

		return $options;
	}

	/**
	 * Options that set the look. Their values in the plugin settings are the
	 * ones new banners start with.
	 *
	 * @return array Option keys.
	 */
	public static function look_keys() {
		return array_merge(
			array( 'style', 'align', 'size', 'density', 'width', 'radius', 'shadow', 'layout', 'animation' ),
			array_keys( self::color_options() )
		);
	}

	/**
	 * The look chosen in the plugin settings.
	 *
	 * @return array Look options.
	 */
	public static function settings_look() {
		$settings = get_option( 'bloom_desktop_announcement_bar_settings', array() );
		$look     = self::sanitize_options( is_array( $settings ) ? $settings : array(), false );

		return array_intersect_key( $look, array_flip( self::look_keys() ) );
	}

	/**
	 * Options of a new banner: the plugin defaults, with the look of the settings.
	 *
	 * @return array Options.
	 */
	public static function default_options() {
		// No buttons: they are added with "Add button" when wanted.
		return array_merge( self::base_options(), self::settings_look() );
	}

	/**
	 * Text of a new banner.
	 *
	 * @return string HTML.
	 */
	public static function default_text() {
		return '<strong>' . esc_html__( 'Free shipping this week', 'bloom-desktop-announcement-bar' ) . '</strong> ' . esc_html__( 'on every order, no minimum.', 'bloom-desktop-announcement-bar' );
	}

	/**
	 * Get the shortcode that displays a banner.
	 *
	 * @param int $banner_id Banner ID.
	 * @return string Shortcode.
	 */
	public static function shortcode( $banner_id ) {
		return '[bloom_desktop_banner id="' . (int) $banner_id . '"]';
	}

	/**
	 * Name shown for a banner in the admin: its title or, when it has none,
	 * the start of its text, so banners without a name can still be told apart.
	 *
	 * @param string $title     Banner title.
	 * @param string $text      Banner text (HTML).
	 * @param int    $banner_id Banner ID, used when there is no text either.
	 * @return string Plain text.
	 */
	public static function name( $title, $text, $banner_id = 0 ) {
		$title = trim( (string) $title );
		if ( '' !== $title ) {
			return $title;
		}

		$text = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' ) ) );
		if ( '' !== $text ) {
			return mb_strlen( $text ) > 60 ? rtrim( mb_substr( $text, 0, 60 ) ) . '…' : $text;
		}

		/* translators: %d: banner ID */
		return sprintf( __( 'Banner #%d', 'bloom-desktop-announcement-bar' ), (int) $banner_id );
	}

	/**
	 * Load a banner.
	 *
	 * @param int|WP_Post $banner Banner ID or post.
	 * @return array|null Banner with id, title, status, text, modified and options, or null when not found.
	 */
	public static function get( $banner ) {
		$post = get_post( $banner );

		if ( ! $post || self::POST_TYPE !== $post->post_type ) {
			return null;
		}

		$options = get_post_meta( $post->ID, self::META_OPTIONS, true );

		return array(
			'id'       => $post->ID,
			'title'    => $post->post_title,
			'status'   => $post->post_status,
			'text'     => $post->post_content,
			// Changes when the banner is saved, so a closed banner shows again after an edit.
			'modified' => (int) get_post_modified_time( 'U', true, $post ),
			'options'  => is_array( $options ) ? self::sanitize_options( $options, false ) : self::default_options(),
		);
	}

	/**
	 * Save the options of a banner.
	 *
	 * @param int   $banner_id Banner ID.
	 * @param array $options   Raw options.
	 * @param bool  $from_form True when the options come from a form.
	 */
	public static function save_options( $banner_id, $options, $from_form = true ) {
		update_post_meta( $banner_id, self::META_OPTIONS, wp_slash( self::sanitize_options( (array) $options, $from_form ) ) );
	}

	/**
	 * Sanitize the banner text.
	 *
	 * @param string $text Raw HTML.
	 * @return string HTML.
	 */
	public static function sanitize_text( $text ) {
		$text = is_string( $text ) ? $text : '';
		$text = mb_substr( trim( $text ), 0, self::MAX_TEXT_LENGTH );
		$text = trim( force_balance_tags( wp_kses( $text, self::text_html() ) ) );

		// A link that opens a new tab must not give that tab control of this page.
		// Browsers use the first rel, so the one added here wins over any typed.
		return (string) preg_replace( '/<a\s(?![^>]*\brel="noopener noreferrer")([^>]*\btarget=)/i', '<a rel="noopener noreferrer" $1', $text );
	}

	/**
	 * Sanitize options.
	 *
	 * @param array $raw       Raw options.
	 * @param bool  $from_form True when the options come from a form, where an
	 *                         unticked checkbox is missing instead of false.
	 * @return array Options.
	 */
	public static function sanitize_options( $raw, $from_form = true ) {
		$raw     = is_array( $raw ) ? $raw : array();
		$base    = self::base_options();
		$options = array();

		foreach ( $base as $key => $default ) {
			if ( is_bool( $default ) ) {
				if ( $from_form ) {
					$options[ $key ] = ! empty( $raw[ $key ] ) && self::to_bool( $raw[ $key ] );
				} else {
					$options[ $key ] = isset( $raw[ $key ] ) ? self::to_bool( $raw[ $key ] ) : $default;
				}
			}
		}

		$choices = array(
			'visual'           => self::visuals(),
			'icon'             => self::icons(),
			'countdown_action' => self::countdown_actions(),
			'position'         => self::positions(),
			'layout'           => self::layouts(),
			'page_rule'        => self::page_rules(),
			'audience'         => self::audiences(),
			'devices'          => self::devices(),
			'animation'        => self::animations(),
			'style'            => self::styles(),
			'align'            => self::alignments(),
			'size'             => self::sizes(),
			'density'          => self::densities(),
			'width'            => self::widths(),
		);
		for ( $i = 1; $i <= self::BUTTONS; $i++ ) {
			$choices[ 'button' . $i . '_style' ] = self::button_styles();
		}
		foreach ( $choices as $key => $allowed ) {
			$options[ $key ] = isset( $raw[ $key ] ) && is_string( $raw[ $key ] ) && isset( $allowed[ $raw[ $key ] ] ) ? $raw[ $key ] : $base[ $key ];
		}

		foreach ( array_keys( self::color_options() ) as $key ) {
			$color           = isset( $raw[ $key ] ) && is_string( $raw[ $key ] ) ? sanitize_hex_color( trim( $raw[ $key ] ) ) : '';
			$options[ $key ] = $color ? $color : '';
		}

		$options['label']           = self::text_field( $raw, 'label', self::MAX_LABEL_LENGTH );
		$options['countdown_label'] = self::text_field( $raw, 'countdown_label', self::MAX_LABEL_LENGTH );
		$options['selector']        = self::text_field( $raw, 'selector', self::MAX_SELECTOR_LENGTH );

		for ( $i = 1; $i <= self::BUTTONS; $i++ ) {
			$options[ 'button' . $i . '_text' ] = self::text_field( $raw, 'button' . $i . '_text', self::MAX_BUTTON_LENGTH );
			$url                                = isset( $raw[ 'button' . $i . '_url' ] ) && is_string( $raw[ 'button' . $i . '_url' ] ) ? trim( $raw[ 'button' . $i . '_url' ] ) : '';
			$options[ 'button' . $i . '_url' ]  = self::sanitize_url( $url );
		}

		$options['image_id'] = isset( $raw['image_id'] ) && is_scalar( $raw['image_id'] ) ? absint( $raw['image_id'] ) : 0;
		if ( $options['image_id'] && ! wp_attachment_is_image( $options['image_id'] ) ) {
			$options['image_id'] = 0;
		}

		$pages = isset( $raw['pages'] ) && is_array( $raw['pages'] ) ? $raw['pages'] : array();
		$pages = array_values( array_unique( array_filter( array_map( 'absint', $pages ) ) ) );

		$options['pages'] = array_slice( $pages, 0, self::MAX_PAGES );

		$types = isset( $raw['types'] ) && is_array( $raw['types'] ) ? array_filter( $raw['types'], 'is_string' ) : array();
		$types = array_values( array_unique( array_filter( array_map( 'sanitize_key', $types ) ) ) );

		$options['types'] = array_slice( $types, 0, self::MAX_TYPES );

		$options['exclude_paths'] = self::sanitize_paths( isset( $raw['exclude_paths'] ) ? $raw['exclude_paths'] : '' );

		// Dates are stored as Unix timestamps; forms send them in the site time zone.
		foreach ( array( 'start', 'end', 'countdown_date' ) as $key ) {
			$options[ $key ] = isset( $raw[ $key ] ) ? self::to_timestamp( $raw[ $key ] ) : 0;
		}

		$days                  = isset( $raw['close_days'] ) && is_scalar( $raw['close_days'] ) && is_numeric( $raw['close_days'] ) ? (int) $raw['close_days'] : $base['close_days'];
		$options['close_days'] = max( 0, min( 365, $days ) );

		// Corner radius in pixels; empty uses the one of the layout.
		$options['radius'] = isset( $raw['radius'] ) && is_scalar( $raw['radius'] ) && '' !== trim( (string) $raw['radius'] ) && is_numeric( $raw['radius'] )
			? max( 0, min( 40, (int) $raw['radius'] ) )
			: '';

		return $options;
	}

	/**
	 * Read a short text field.
	 *
	 * @param array  $raw    Raw options.
	 * @param string $key    Option key.
	 * @param int    $length Maximum length.
	 * @return string Text.
	 */
	private static function text_field( $raw, $key, $length ) {
		$value = isset( $raw[ $key ] ) && is_string( $raw[ $key ] ) ? sanitize_text_field( $raw[ $key ] ) : '';
		return mb_substr( $value, 0, $length );
	}

	/**
	 * Sanitize the address of a button. Relative addresses (/shop) and
	 * anchors (#signup) are kept as typed.
	 *
	 * @param string $url Raw address.
	 * @return string Address.
	 */
	public static function sanitize_url( $url ) {
		if ( '' === $url ) {
			return '';
		}
		if ( '#' === $url[0] ) {
			return '#' . preg_replace( '/[^A-Za-z0-9\-_:.]/', '', substr( $url, 1 ) );
		}
		return esc_url_raw( $url, array( 'http', 'https', 'mailto', 'tel' ) );
	}

	/**
	 * Sanitize the list of addresses a banner is never shown on.
	 *
	 * @param mixed $raw Raw text, one address per line.
	 * @return string Addresses, one per line, each starting with a slash.
	 */
	public static function sanitize_paths( $raw ) {
		$raw   = is_string( $raw ) ? mb_substr( $raw, 0, self::MAX_PATHS_LENGTH ) : '';
		$paths = array();

		foreach ( preg_split( '/[\r\n]+/', $raw ) as $line ) {
			// Not sanitize_text_field(): it removes encoded characters such as %C3%A1.
			$line = trim( wp_strip_all_tags( wp_check_invalid_utf8( $line ) ) );
			if ( '' === $line ) {
				continue;
			}
			// A full address counts by its path: https://example.com/shop/ is /shop/.
			if ( preg_match( '#^https?://#i', $line ) ) {
				$path = wp_parse_url( $line, PHP_URL_PATH );
				$line = $path ? $path : '/';
			}
			$line    = '/' . ltrim( (string) preg_replace( '/[^\p{L}\p{M}\p{N}\-._~\/*%]/u', '', $line ), '/' );
			$paths[] = $line;
		}

		return implode( "\n", array_unique( $paths ) );
	}

	/**
	 * Read a date: a timestamp, or a date and time in the site time zone as a
	 * datetime-local field sends it (2026-11-30T23:59).
	 *
	 * @param mixed $value Raw value.
	 * @return int Timestamp, or 0 for none.
	 */
	public static function to_timestamp( $value ) {
		if ( is_int( $value ) || ( is_string( $value ) && ctype_digit( $value ) ) ) {
			return max( 0, (int) $value );
		}
		if ( ! is_string( $value ) || '' === trim( $value ) ) {
			return 0;
		}
		$date = date_create_immutable( trim( $value ), wp_timezone() );
		return $date ? max( 0, $date->getTimestamp() ) : 0;
	}

	/**
	 * Format a timestamp for a datetime-local field, in the site time zone.
	 *
	 * @param int $timestamp Timestamp.
	 * @return string Date and time, or an empty string for none.
	 */
	public static function to_field_date( $timestamp ) {
		return $timestamp ? wp_date( 'Y-m-d\TH:i', (int) $timestamp ) : '';
	}

	/**
	 * Read a boolean from a form, JSON or stored value.
	 *
	 * @param mixed $value Raw value.
	 * @return bool Value.
	 */
	private static function to_bool( $value ) {
		return is_bool( $value ) ? $value : filter_var( $value, FILTER_VALIDATE_BOOLEAN );
	}

	/**
	 * Where a banner stands in its schedule.
	 *
	 * @param array    $options Banner options.
	 * @param int|null $now     Timestamp to compare with; now by default.
	 * @return string 'scheduled', 'running', 'ended' or 'always'.
	 */
	public static function schedule_state( $options, $now = null ) {
		$now = null === $now ? time() : $now;
		$end = self::effective_end( $options );

		if ( $options['start'] && $now < $options['start'] ) {
			return 'scheduled';
		}
		if ( $end && $now >= $end ) {
			return 'ended';
		}
		return ( $options['start'] || $end ) ? 'running' : 'always';
	}

	/**
	 * When a banner stops showing: its end date, or the end of its countdown
	 * when the countdown hides it, whichever comes first.
	 *
	 * @param array $options Banner options.
	 * @return int Timestamp, or 0 for never.
	 */
	public static function effective_end( $options ) {
		$ends = array();
		if ( $options['end'] ) {
			$ends[] = (int) $options['end'];
		}
		if ( $options['countdown'] && $options['countdown_date'] && 'hide' === $options['countdown_action'] ) {
			$ends[] = (int) $options['countdown_date'];
		}
		return $ends ? min( $ends ) : 0;
	}

	/**
	 * Whether a banner has buttons with both a text and an address.
	 *
	 * @param array $options Banner options.
	 * @return array Buttons with 'text', 'url', 'style' and 'new_tab'.
	 */
	public static function buttons( $options ) {
		$buttons = array();
		for ( $i = 1; $i <= self::BUTTONS; $i++ ) {
			if ( '' === $options[ 'button' . $i . '_text' ] || '' === $options[ 'button' . $i . '_url' ] ) {
				continue;
			}
			$buttons[] = array(
				'text'    => $options[ 'button' . $i . '_text' ],
				'url'     => $options[ 'button' . $i . '_url' ],
				'style'   => $options[ 'button' . $i . '_style' ],
				'new_tab' => $options[ 'button' . $i . '_new_tab' ],
			);
		}
		return $buttons;
	}
}
