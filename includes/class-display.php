<?php
/**
 * Automatic placement of banners on the site.
 *
 * @package Bloom_Desktop_Announcement_Bar
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Bloom_Desktop_Announcement_Bar_Display
 *
 * Works out which banners the current page shows, loads their assets in the
 * head and prints them: top banners right after <body>, bottom banners in
 * the footer.
 */
class Bloom_Desktop_Announcement_Bar_Display {

	/**
	 * Instance of this class.
	 *
	 * @var object
	 */
	protected static $instance = null;

	/**
	 * Banners of the current page, keyed by where they are printed ('top' or 'bottom').
	 *
	 * @var array
	 */
	private $banners = array(
		'top'    => array(),
		'bottom' => array(),
	);

	/**
	 * Whether the top banners were printed.
	 *
	 * @var bool
	 */
	private $printed_top = false;

	/**
	 * IDs of the banners printed automatically, as keys.
	 *
	 * @var array
	 */
	private $printed = array();

	/**
	 * IDs of the banners a block or shortcode has shown in the page, as keys.
	 *
	 * @var array
	 */
	private $placed = array();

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
		add_action( 'template_redirect', array( $this, 'find_banners' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_body_open', array( $this, 'print_top' ), 5 );
		add_action( 'wp_footer', array( $this, 'print_footer' ), 5 );
	}

	/**
	 * Find the banners the current page shows.
	 */
	public function find_banners() {
		if ( is_admin() || is_feed() || is_embed() || is_robots() || is_trackback() || wp_doing_ajax() ) {
			return;
		}

		$settings = get_option( 'bloom_desktop_announcement_bar_settings', array() );
		if ( isset( $settings['enabled'] ) && empty( $settings['enabled'] ) ) {
			return;
		}

		$posts = get_posts(
			array(
				'post_type'        => Bloom_Desktop_Announcement_Bar_Banner::POST_TYPE,
				'post_status'      => 'publish',
				'numberposts'      => 50,
				// Newest first: the most recent banner is the one closest to the top.
				'orderby'          => 'date',
				'order'            => 'DESC',
				'no_found_rows'    => true,
				'suppress_filters' => false,
			)
		);

		$placed = self::placed_in_content();

		foreach ( $posts as $post ) {
			// Added by hand to this page: it shows there, not twice.
			if ( in_array( (int) $post->ID, $placed, true ) ) {
				continue;
			}

			$banner = Bloom_Desktop_Announcement_Bar_Banner::get( $post );
			if ( ! $banner || ! Bloom_Desktop_Announcement_Bar_Banner::is_automatic( $banner['options'] ) ) {
				continue;
			}
			if ( ! self::is_shown_now( $banner['options'] ) || ! self::matches_page( $banner['options'] ) ) {
				continue;
			}

			$where                     = 'bottom' === $banner['options']['position'] ? 'bottom' : 'top';
			$this->banners[ $where ][] = $banner;
		}

		/**
		 * Filters the banners placed automatically on the current page.
		 *
		 * @param array $banners Banners keyed by 'top' and 'bottom'.
		 */
		$this->banners = (array) apply_filters( 'bloom_desktop_announcement_bar_page_banners', $this->banners );
	}

	/**
	 * IDs of the banners added to the content of the current page with a block or shortcode.
	 *
	 * @return array Banner IDs.
	 */
	private static function placed_in_content() {
		$post = is_singular() ? get_queried_object() : null;
		if ( ! $post instanceof WP_Post || post_password_required( $post ) ) {
			return array();
		}

		return self::ids_in_content( $post->post_content );
	}

	/**
	 * IDs of the banners that a text holds as blocks or shortcodes.
	 *
	 * @param string $content Post content.
	 * @return array Banner IDs.
	 */
	public static function ids_in_content( $content ) {
		preg_match_all( '/<!--\s+wp:bloom-desktop\/banner\s+\{[^}]*"bannerId":(\d+)/', $content, $blocks );
		preg_match_all( '/(?<!\[)\[bloom_desktop_banner\s[^\]]*?\bid\s*=\s*["\']?(\d+)/', $content, $shortcodes );

		return array_map( 'intval', array_merge( $blocks[1], $shortcodes[1] ) );
	}

	/**
	 * Pages and posts a banner was added to with a block or shortcode.
	 *
	 * @param int $banner_id Banner ID.
	 * @return array Posts.
	 */
	public static function posts_with( $banner_id ) {
		$found = array();
		foreach ( array( '"bannerId":' . (int) $banner_id, '[bloom_desktop_banner' ) as $text ) {
			$posts = get_posts(
				array(
					'post_type'   => get_post_types( array( 'public' => true ) ),
					'post_status' => array( 'publish', 'private', 'draft', 'pending', 'future' ),
					'numberposts' => 50,
					's'           => $text,
					'sentence'    => true,
				)
			);
			foreach ( $posts as $post ) {
				if ( in_array( (int) $banner_id, self::ids_in_content( $post->post_content ), true ) ) {
					$found[ $post->ID ] = $post;
				}
			}
		}
		return array_values( $found );
	}

	/**
	 * Whether a banner was already printed at its own position on this page.
	 *
	 * @param int $banner_id Banner ID.
	 * @return bool
	 */
	public function was_printed( $banner_id ) {
		return isset( $this->printed[ $banner_id ] );
	}

	/**
	 * Note that a block or shortcode has shown a banner, so it is not printed
	 * at its own position too. Covers the places placed_in_content() can't see,
	 * such as widgets, templates and page builders.
	 *
	 * @param int $banner_id Banner ID.
	 */
	public function mark_placed( $banner_id ) {
		// SEO plugins run the content in the head to write a description; nothing is shown there.
		if ( ! doing_action( 'wp_head' ) ) {
			$this->placed[ $banner_id ] = true;
		}
	}

	/**
	 * Load the assets in the head when the page has banners.
	 */
	public function enqueue_assets() {
		if ( $this->banners['top'] || $this->banners['bottom'] ) {
			Bloom_Desktop_Announcement_Bar_Shortcode::get_instance()->enqueue_frontend_assets();
		}
	}

	/**
	 * Print the top banners right after <body>.
	 */
	public function print_top() {
		if ( $this->printed_top ) {
			return;
		}
		$this->printed_top = true;

		$this->print_banners( $this->banners['top'] );
	}

	/**
	 * Print the bottom banners, and the top ones of themes without wp_body_open.
	 */
	public function print_footer() {
		if ( ! $this->printed_top && $this->banners['top'] ) {
			$this->printed_top = true;
			// The script moves them to the top of the page.
			echo '<div class="bloom-desktop-banner-move" data-move="top" hidden>';
			$this->print_banners( $this->banners['top'] );
			echo '</div>';
		}

		$this->print_banners( $this->banners['bottom'] );
	}

	/**
	 * Print banners.
	 *
	 * @param array $banners Banners.
	 */
	private function print_banners( $banners ) {
		foreach ( $banners as $banner ) {
			if ( isset( $this->placed[ $banner['id'] ] ) ) {
				continue;
			}
			$this->printed[ $banner['id'] ] = true;

			Bloom_Desktop_Announcement_Bar_Shortcode::get_instance()->print_banner( $banner, 'auto' );
		}
	}

	/**
	 * Whether a banner is shown at this moment to this visitor: its schedule
	 * and its audience. The page rules are checked by matches_page().
	 *
	 * @param array $options Banner options.
	 * @return bool
	 */
	public static function is_shown_now( $options ) {
		$state = Bloom_Desktop_Announcement_Bar_Banner::schedule_state( $options );
		if ( 'scheduled' === $state || 'ended' === $state ) {
			return false;
		}

		if ( 'guests' === $options['audience'] && is_user_logged_in() ) {
			return false;
		}
		if ( 'users' === $options['audience'] && ! is_user_logged_in() ) {
			return false;
		}

		return true;
	}

	/**
	 * Whether a banner is shown on the current page.
	 *
	 * @param array $options Banner options.
	 * @return bool
	 */
	public static function matches_page( $options ) {
		// Exceptions to "every page"; the other choices already name their pages.
		if ( in_array( $options['page_rule'], array( 'all', 'exclude' ), true ) ) {
			if ( 'all' === $options['page_rule'] && $options['hide_on_posts'] && is_singular( 'post' ) ) {
				return false;
			}

			$path = self::current_path();
			foreach ( array_filter( explode( "\n", $options['exclude_paths'] ) ) as $pattern ) {
				if ( self::path_matches( $path, $pattern ) ) {
					return false;
				}
			}
		}

		switch ( $options['page_rule'] ) {
			case 'all':
				return true;
			case 'front':
				return is_front_page();
			case 'include':
				return self::is_selected( $options );
			case 'exclude':
				return ! self::is_selected( $options );
			default:
				// Not chosen yet, or only where it is added.
				return false;
		}
	}

	/**
	 * Whether the current page is one of the selected entries, or a single
	 * entry of a selected content type.
	 *
	 * @param array $options Banner options.
	 * @return bool
	 */
	private static function is_selected( $options ) {
		if ( $options['types'] && is_singular( $options['types'] ) ) {
			return true;
		}

		$pages = $options['pages'];
		if ( ! $pages ) {
			return false;
		}

		$pages = array_map( 'intval', $pages );

		// The WooCommerce shop is a page in the list, but WordPress loads it as a product archive.
		if ( function_exists( 'is_shop' ) && function_exists( 'wc_get_page_id' ) && is_shop() ) {
			return in_array( (int) wc_get_page_id( 'shop' ), $pages, true );
		}

		// Single pages and posts, the static homepage and the page for posts.
		if ( ! is_singular() && ! is_front_page() && ! is_home() ) {
			return false;
		}
		return in_array( (int) get_queried_object_id(), $pages, true );
	}

	/**
	 * Path of the current address, relative to the site: /shop/ even when
	 * WordPress lives in a folder.
	 *
	 * @return string Path.
	 */
	private static function current_path() {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
		$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );

		if ( '' !== $home && '/' !== $home && 0 === strpos( $path, rtrim( $home, '/' ) ) ) {
			$path = substr( $path, strlen( rtrim( $home, '/' ) ) );
		}

		return '/' . ltrim( rawurldecode( $path ), '/' );
	}

	/**
	 * Whether a path matches a pattern. * matches anything; a trailing slash
	 * doesn't matter.
	 *
	 * @param string $path    Path.
	 * @param string $pattern Pattern.
	 * @return bool
	 */
	public static function path_matches( $path, $pattern ) {
		$normalize = function ( $value ) {
			$value = rtrim( $value, '/' );
			return '' === $value ? '/' : $value;
		};

		$regex = '#^' . str_replace( '\*', '.*', preg_quote( $normalize( rawurldecode( $pattern ) ), '#' ) ) . '$#iu';

		return (bool) preg_match( $regex, $normalize( $path ) );
	}
}
