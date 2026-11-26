<?php
/**
 * Settings storage, defaults, validation and saving rules.
 *
 * @package DevLab_Tag_Dock
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the plugin option and decides who may change it and what is valid.
 *
 * All values live in ONE option (devlab_hfs_settings), loaded with the other
 * autoloaded options, so the front end needs no extra database query.
 */
class DevLab_HFS_Settings {

	/**
	 * Name of the option that stores everything.
	 */
	const OPTION = 'devlab_hfs_settings';

	/**
	 * Settings API option group.
	 */
	const GROUP = 'devlab_hfs_group';

	/**
	 * The only values each ID field accepts.
	 *
	 * The patterns allow letters, digits, hyphens and underscores only, so a
	 * valid value has no meaning as HTML or JavaScript.
	 *
	 * @var array
	 */
	const PATTERNS = array(
		'gtm'              => '/^GTM-[A-Z0-9]{4,12}$/D',
		'ga4'              => '/^G-[A-Z0-9]{6,14}$/D',
		'meta_pixel'       => '/^[0-9]{8,20}$/D',
		'verify_google'    => '/^[A-Za-z0-9_-]{20,100}$/D',
		'verify_bing'      => '/^[A-Za-z0-9]{16,64}$/D',
		'verify_pinterest' => '/^[A-Za-z0-9]{16,64}$/D',
		'verify_meta'      => '/^[A-Za-z0-9]{16,64}$/D',
	);

	/**
	 * The name attribute of the meta tag printed for each verification field.
	 *
	 * @var array
	 */
	const META_NAMES = array(
		'verify_google'    => 'google-site-verification',
		'verify_bing'      => 'msvalidate.01',
		'verify_pinterest' => 'p:domain_verify',
		'verify_meta'      => 'facebook-domain-verification',
	);

	/**
	 * Keys that hold on/off switches.
	 *
	 * @var string[]
	 */
	const TOGGLE_KEYS = array( 'disable_admin', 'skip_logged_in' );

	/**
	 * Per-request cache of the normalised settings.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Notice codes already queued in this request (the sanitize callback can
	 * run twice when the option is created for the first time).
	 *
	 * @var array
	 */
	private static $notices_added = array();

	/**
	 * Hooks the settings into WordPress.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'register' ) );

		// options.php performs the capability check for the Settings API form.
		add_filter( 'option_page_capability_' . self::GROUP, array( $this, 'filter_option_page_capability' ) );

		// Keep the in-memory copy fresh if the option changes during a request.
		add_action( 'add_option_' . self::OPTION, array( __CLASS__, 'flush_cache' ) );
		add_action( 'update_option_' . self::OPTION, array( __CLASS__, 'flush_cache' ) );
		add_action( 'delete_option_' . self::OPTION, array( __CLASS__, 'flush_cache' ) );
	}

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array_fill_keys( array_keys( self::PATTERNS ), '' ) + array(
			'disable_admin'  => 1,
			'skip_logged_in' => 0,
		);
	}

	/**
	 * Labels, examples and help texts of the ID fields, in screen order.
	 *
	 * @return array
	 */
	public static function fields() {
		return array(
			'gtm'              => array(
				'label'   => __( 'Google Tag Manager', 'devlab-tag-dock' ),
				'example' => 'GTM-XXXXXXX',
				'help'    => __( 'The container ID. It starts with GTM- and is shown in your Tag Manager workspace.', 'devlab-tag-dock' ),
			),
			'ga4'              => array(
				'label'   => __( 'Google Analytics 4', 'devlab-tag-dock' ),
				'example' => 'G-XXXXXXXXXX',
				'help'    => __( 'The measurement ID. It starts with G- and is shown in your Analytics data stream. Leave it empty if your Tag Manager container already loads Analytics, or visits may be counted twice.', 'devlab-tag-dock' ),
			),
			'meta_pixel'       => array(
				'label'   => __( 'Meta Pixel', 'devlab-tag-dock' ),
				'example' => '123456789012345',
				'help'    => __( 'The pixel ID, digits only. It is shown in Meta Events Manager.', 'devlab-tag-dock' ),
			),
			'verify_google'    => array(
				'label'   => __( 'Google Search Console', 'devlab-tag-dock' ),
				'example' => 'AbCdEfGhIjKlMnOpQrStUvWxYz0123456789_-AbCdE',
				'help'    => __( 'The code, or the whole meta tag, of the HTML tag method.', 'devlab-tag-dock' ),
			),
			'verify_bing'      => array(
				'label'   => __( 'Bing Webmaster Tools', 'devlab-tag-dock' ),
				'example' => '0123456789ABCDEF0123456789ABCDEF',
				'help'    => __( 'The code, or the whole meta tag, of the HTML meta tag method.', 'devlab-tag-dock' ),
			),
			'verify_pinterest' => array(
				'label'   => __( 'Pinterest', 'devlab-tag-dock' ),
				'example' => '0123456789abcdef0123456789abcdef',
				'help'    => __( 'The code, or the whole meta tag, that Pinterest gives you to claim a website.', 'devlab-tag-dock' ),
			),
			'verify_meta'      => array(
				'label'   => __( 'Meta domain verification', 'devlab-tag-dock' ),
				'example' => 'abcdefghijklmnopqrstuvwxyz0123',
				'help'    => __( 'The code, or the whole meta tag, of the meta tag method.', 'devlab-tag-dock' ),
			),
		);
	}

	/**
	 * Returns the current settings (cached for the request).
	 *
	 * ID fields are valid strings or empty; the switches are booleans.
	 *
	 * @return array
	 */
	public static function get() {
		if ( null === self::$cache ) {
			self::$cache = self::normalise( get_option( self::OPTION, array() ) );
		}

		return self::$cache;
	}

	/**
	 * Clears the in-memory copy.
	 *
	 * @return void
	 */
	public static function flush_cache() {
		self::$cache = null;
	}

	/**
	 * Whether a value is in the format of its field.
	 *
	 * @param string $key   Field key.
	 * @param mixed  $value Value to check.
	 * @return bool
	 */
	public static function is_valid( $key, $value ) {
		return is_string( $value ) && isset( self::PATTERNS[ $key ] ) && 1 === preg_match( self::PATTERNS[ $key ], $value );
	}

	/**
	 * Fills in defaults and drops every value that is not valid.
	 *
	 * This also runs when the option is read, so a value written straight to the
	 * database in another format is never printed.
	 *
	 * @param mixed $stored Value read from the database.
	 * @return array ID fields as strings, switches as booleans.
	 */
	public static function normalise( $stored ) {
		$stored   = is_array( $stored ) ? $stored : array();
		$defaults = self::defaults();
		$clean    = array();

		foreach ( array_keys( self::PATTERNS ) as $key ) {
			$clean[ $key ] = ( isset( $stored[ $key ] ) && self::is_valid( $key, $stored[ $key ] ) ) ? $stored[ $key ] : '';
		}

		foreach ( self::TOGGLE_KEYS as $key ) {
			$clean[ $key ] = array_key_exists( $key, $stored ) ? ! empty( $stored[ $key ] ) : (bool) $defaults[ $key ];
		}

		return $clean;
	}

	/**
	 * Whether the current user may change the settings.
	 *
	 * A Tag Manager container can run scripts on the public pages, so saving is
	 * limited to users who may manage options AND who hold the unfiltered_html
	 * capability, the one WordPress itself uses for that. WordPress withholds it
	 * from site admins on multisite and when DISALLOW_UNFILTERED_HTML is set.
	 *
	 * @return bool
	 */
	public static function user_can_edit() {
		return current_user_can( 'manage_options' ) && current_user_can( 'unfiltered_html' );
	}

	/**
	 * Registers the option with the Settings API.
	 *
	 * @return void
	 */
	public function register() {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Makes options.php require unfiltered_html when saving this form.
	 *
	 * Users without manage_options keep the default capability, so they fail
	 * the core check as before; users with it must also hold unfiltered_html.
	 *
	 * @param string $capability Capability required by options.php.
	 * @return string
	 */
	public function filter_option_page_capability( $capability ) {
		return current_user_can( 'manage_options' ) ? 'unfiltered_html' : $capability;
	}

	/**
	 * Sanitize callback for the option.
	 *
	 * A value that does not match the format of its field is refused: the value
	 * saved before stays, and the screen says which field was refused. The
	 * capability is checked here as a second layer behind options.php, which has
	 * already run wp_unslash() on the submitted data.
	 *
	 * @param mixed $input Submitted value.
	 * @return array Value to store.
	 */
	public function sanitize( $input ) {
		$new = self::normalise( get_option( self::OPTION, array() ) );

		if ( ! self::user_can_edit() ) {
			$this->add_notice_once(
				'devlab_hfs_denied',
				__( 'Your account is not allowed to change these settings, so nothing was saved.', 'devlab-tag-dock' ),
				'error'
			);
			return self::to_storage( $new );
		}

		$input = is_array( $input ) ? $input : array();

		foreach ( self::fields() as $key => $field ) {
			if ( ! isset( $input[ $key ] ) || ! is_string( $input[ $key ] ) ) {
				continue;
			}

			$value = self::clean_value( $key, $input[ $key ] );

			if ( '' === $value || self::is_valid( $key, $value ) ) {
				$new[ $key ] = $value;
				continue;
			}

			$this->add_notice_once(
				'devlab_hfs_invalid_' . $key,
				sprintf(
					/* translators: 1: field name, for example Google Tag Manager. 2: example of a valid value. */
					__( '%1$s was not changed: the value is not in the expected format (example: %2$s).', 'devlab-tag-dock' ),
					$field['label'],
					$field['example']
				),
				'error'
			);
		}

		foreach ( self::TOGGLE_KEYS as $key ) {
			if ( array_key_exists( $key, $input ) ) {
				$new[ $key ] = ! empty( $input[ $key ] );
			}
		}

		if ( array() === self::$notices_added ) {
			$this->add_notice_once( 'devlab_hfs_saved', __( 'Settings saved.', 'devlab-tag-dock' ), 'success' );
		}

		return self::to_storage( $new );
	}

	/**
	 * Tidies what a person pastes; it does not make an invalid value valid.
	 *
	 * Removes the blank space around the value, reads the code out of a pasted
	 * verification meta tag, and uses capital letters in the two Google IDs.
	 *
	 * @param string $key Field key.
	 * @param string $raw Submitted value.
	 * @return string
	 */
	private static function clean_value( $key, $raw ) {
		$trimmed = preg_replace( '/^[\s\x{00A0}\x{200B}\x{FEFF}]+|[\s\x{00A0}\x{200B}\x{FEFF}]+$/u', '', $raw );
		$value   = is_string( $trimmed ) ? $trimmed : trim( $raw );

		if ( isset( self::META_NAMES[ $key ] ) && 1 === preg_match( '/^<meta\s[^<>]*>$/iD', $value ) ) {
			$name    = preg_match( '/\sname\s*=\s*(["\'])(.*?)\1/i', $value, $match ) ? $match[2] : '';
			$content = preg_match( '/\scontent\s*=\s*(["\'])(.*?)\1/i', $value, $match ) ? trim( $match[2] ) : '';

			// The tag of another service is refused instead of being saved in the wrong field.
			if ( '' !== $content && 0 === strcasecmp( $name, self::META_NAMES[ $key ] ) ) {
				$value = $content;
			}
		}

		return in_array( $key, array( 'gtm', 'ga4' ), true ) ? strtoupper( $value ) : $value;
	}

	/**
	 * Converts a normalised array to the shape saved in the database.
	 *
	 * @param array $settings Normalised settings.
	 * @return array
	 */
	private static function to_storage( $settings ) {
		foreach ( self::TOGGLE_KEYS as $key ) {
			$settings[ $key ] = empty( $settings[ $key ] ) ? 0 : 1;
		}

		return $settings;
	}

	/**
	 * Queues a Settings API notice only once per request.
	 *
	 * @param string $code    Unique notice code.
	 * @param string $message Already translated, plain-text message.
	 * @param string $type    error|success.
	 * @return void
	 */
	private function add_notice_once( $code, $message, $type ) {
		// add_settings_error() is an admin-only function; skip the notice if the
		// callback is ever reached from a context where it is not loaded.
		if ( isset( self::$notices_added[ $code ] ) || ! function_exists( 'add_settings_error' ) ) {
			return;
		}

		self::$notices_added[ $code ] = true;
		add_settings_error( 'devlab_hfs_messages', $code, esc_html( $message ), $type );
	}
}
