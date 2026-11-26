<?php
/**
 * Adds the tags to the public pages.
 *
 * @package DevLab_Tag_Dock
 */

defined( 'ABSPATH' ) || exit;

/**
 * Builds every tag from a validated ID.
 *
 * Hooks are registered only for the groups that have a value, so an unused
 * group adds no callback.
 */
class DevLab_HFS_Output {

	/**
	 * Prefix of the script handles.
	 */
	const HANDLE = 'devlab-hfs-';

	/**
	 * Fields that load a script from Google, in loading order.
	 *
	 * @var string[]
	 */
	const GOOGLE_KEYS = array( 'gtm', 'ga4' );

	/**
	 * Registers the callbacks that have something to do.
	 */
	public function __construct() {
		$settings = DevLab_HFS_Settings::get();

		if ( '' !== $settings['gtm'] || '' !== $settings['ga4'] || '' !== $settings['meta_pixel'] ) {
			add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_tags' ) );
			add_filter( 'script_loader_tag', array( $this, 'add_async' ), 10, 2 );
		}

		if ( array_filter( array_intersect_key( $settings, DevLab_HFS_Settings::META_NAMES ) ) ) {
			add_action( 'wp_head', array( $this, 'print_verification' ) );
		}
	}

	/**
	 * Enqueues the Google and Meta tags that have an ID.
	 *
	 * @return void
	 */
	public function enqueue_tags() {
		if ( ! $this->should_load_tags() ) {
			return;
		}

		$settings = DevLab_HFS_Settings::get();
		$inline   = "window.dataLayer = window.dataLayer || [];\nfunction gtag(){dataLayer.push(arguments);}\ngtag('js', new Date());";

		// Google's installation snippet: one async script per ID, one shared inline part.
		foreach ( self::GOOGLE_KEYS as $key ) {
			if ( '' === $settings[ $key ] ) {
				continue;
			}

			// phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- The service versions this file; a "ver" argument would change its address.
			wp_enqueue_script( self::HANDLE . $key, add_query_arg( 'id', $settings[ $key ], 'https://www.googletagmanager.com/gtm.js' ), array(), null, false );

			if ( '' !== $inline ) {
				wp_add_inline_script( self::HANDLE . $key, $inline, 'before' );
				$inline = '';
			}
		}

		if ( '' !== $settings['meta_pixel'] ) {
			wp_register_script( self::HANDLE . 'meta_pixel', false, array(), DEVLAB_HFS_VERSION, false );
			wp_enqueue_script( self::HANDLE . 'meta_pixel' );
			wp_add_inline_script( self::HANDLE . 'meta_pixel', self::meta_pixel_code( $settings['meta_pixel'] ) );
		}
	}

	/**
	 * Loads the two Google files without blocking the page.
	 *
	 * A filter instead of the "strategy" argument, which exists since WordPress
	 * 6.3; this plugin supports 6.0.
	 *
	 * @param string $tag    Script tag, with its inline parts.
	 * @param string $handle Script handle.
	 * @return string
	 */
	public function add_async( $tag, $handle ) {
		$is_ours = in_array( $handle, array( self::HANDLE . 'gtm', self::HANDLE . 'ga4' ), true );

		if ( ! $is_ours || false !== strpos( $tag, ' async' ) ) {
			return $tag;
		}

		return str_replace( ' src=', ' async src=', $tag );
	}

	/**
	 * Prints the verification meta tags on the front page.
	 *
	 * @return void
	 */
	public function print_verification() {
		if ( ! is_front_page() ) {
			return;
		}

		$settings = DevLab_HFS_Settings::get();

		foreach ( DevLab_HFS_Settings::META_NAMES as $key => $name ) {
			if ( '' !== $settings[ $key ] ) {
				printf( '<meta name="%1$s" content="%2$s">' . "\n", esc_attr( $name ), esc_attr( $settings[ $key ] ) );
			}
		}
	}

	/**
	 * The Meta Pixel base code, written out, for one pixel ID.
	 *
	 * When another tool on the page already loaded the pixel library, the loader
	 * stops and the two calls use the existing queue.
	 *
	 * @param string $id Validated pixel ID (digits only).
	 * @return string
	 */
	private static function meta_pixel_code( $id ) {
		$loader = <<<'JS'
( function ( f, b, e, v ) {
	var n, t, s;
	if ( f.fbq ) {
		return;
	}
	n = f.fbq = function () {
		if ( n.callMethod ) {
			n.callMethod.apply( n, arguments );
		} else {
			n.queue.push( arguments );
		}
	};
	if ( ! f._fbq ) {
		f._fbq = n;
	}
	n.push = n;
	n.loaded = true;
	n.version = '2.0';
	n.queue = [];
	t = b.createElement( e );
	t.async = true;
	t.src = v;
	s = b.getElementsByTagName( e )[0];
	s.parentNode.insertBefore( t, s );
}( window, document, 'script', 'https://connect.facebook.net/en_US/fbevents.js' ) );
JS;

		return $loader . sprintf( "\nfbq( 'init', '%s' );\nfbq( 'track', 'PageView' );", esc_js( $id ) );
	}

	/**
	 * Applies the two switches to the current request.
	 *
	 * @return bool True when the tags may be loaded.
	 */
	private function should_load_tags() {
		$settings = DevLab_HFS_Settings::get();

		if ( $settings['disable_admin'] && ( is_admin() || $this->is_login_screen() ) ) {
			return false;
		}

		if ( $settings['skip_logged_in'] && is_user_logged_in() ) {
			return false;
		}

		return true;
	}

	/**
	 * Whether the current request is the WordPress login screen.
	 *
	 * The function is_login() only exists since WordPress 6.1; this plugin supports 6.0.
	 *
	 * @return bool
	 */
	private function is_login_screen() {
		if ( function_exists( 'is_login' ) ) {
			return is_login();
		}

		global $pagenow;

		return in_array( $pagenow, array( 'wp-login.php', 'wp-register.php' ), true );
	}
}
