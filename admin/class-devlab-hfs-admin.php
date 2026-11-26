<?php
/**
 * Admin screen, menu, assets and the single dismissible notice.
 *
 * @package DevLab_Tag_Dock
 */

defined( 'ABSPATH' ) || exit;

/**
 * Everything that lives in the dashboard.
 */
class DevLab_HFS_Admin {

	/**
	 * Slug of the settings screen.
	 */
	const PAGE_SLUG = 'devlab-tag-dock';

	/**
	 * User meta that remembers the notice was dismissed.
	 */
	const NOTICE_META = 'devlab_hfs_notice_dismissed';

	/**
	 * Nonce action for the dismiss request.
	 */
	const NOTICE_NONCE = 'devlab_hfs_dismiss_notice';

	/**
	 * Hook suffix of the settings screen, set when the menu is registered.
	 *
	 * @var string
	 */
	private $hook_suffix = '';

	/**
	 * Whether this plugin created the shared "DevLab" top-level menu.
	 *
	 * @var bool
	 */
	private $owns_parent_menu = false;

	/**
	 * Registers the admin hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_menu', array( $this, 'cleanup_parent_menu' ), 999 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_notices', array( $this, 'maybe_show_notice' ) );
		add_action( 'wp_ajax_devlab_hfs_dismiss_notice', array( $this, 'ajax_dismiss_notice' ) );
	}

	/**
	 * Adds the settings screen under the shared "DevLab" top-level menu,
	 * creating that menu when no other DevLab plugin has done it yet.
	 *
	 * @return void
	 */
	public function register_menu() {
		if ( ! $this->devlab_menu_exists() ) {
			add_menu_page(
				__( 'DevLab', 'devlab-tag-dock' ),
				__( 'DevLab', 'devlab-tag-dock' ),
				'manage_options',
				'devlab',
				array( $this, 'render_page' ),
				'dashicons-shield-alt',
				80
			);
			$this->owns_parent_menu = true;
		}

		$this->hook_suffix = (string) add_submenu_page(
			'devlab',
			__( 'Tag Dock', 'devlab-tag-dock' ),
			__( 'Tag Dock', 'devlab-tag-dock' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Removes the duplicate "DevLab" sub-item that WordPress adds to a new
	 * top-level menu. Runs after the sub-item exists, and only when this
	 * plugin created the menu.
	 *
	 * @return void
	 */
	public function cleanup_parent_menu() {
		if ( $this->owns_parent_menu ) {
			remove_submenu_page( 'devlab', 'devlab' );
		}
	}

	/**
	 * Whether another DevLab plugin already registered the top-level menu.
	 *
	 * @return bool
	 */
	private function devlab_menu_exists() {
		global $menu;

		if ( ! is_array( $menu ) ) {
			return false;
		}

		foreach ( $menu as $item ) {
			if ( isset( $item[2] ) && 'devlab' === $item[2] ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether the screen being displayed is this plugin's settings screen.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return bool
	 */
	private function is_plugin_screen( $hook_suffix ) {
		return '' !== $this->hook_suffix && $this->hook_suffix === $hook_suffix;
	}

	/**
	 * Whether the one-time notice should be shown to the current user.
	 *
	 * @return bool
	 */
	private function notice_is_visible() {
		return current_user_can( 'manage_options' )
			&& ! get_user_meta( get_current_user_id(), self::NOTICE_META, true );
	}

	/**
	 * Loads the CSS (and the dismiss script) on this plugin's screen only.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( ! $this->is_plugin_screen( $hook_suffix ) ) {
			return;
		}

		wp_enqueue_style(
			'devlab-hfs-admin',
			DEVLAB_HFS_URL . 'assets/css/admin.css',
			array(),
			DEVLAB_HFS_VERSION
		);

		if ( $this->notice_is_visible() ) {
			wp_enqueue_script(
				'devlab-hfs-admin',
				DEVLAB_HFS_URL . 'assets/js/admin.js',
				array(),
				DEVLAB_HFS_VERSION,
				true
			);
			wp_localize_script(
				'devlab-hfs-admin',
				'devlabHfs',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( self::NOTICE_NONCE ),
				)
			);
		}
	}

	/**
	 * Builds a link to the DevLab store with the campaign parameters.
	 *
	 * @param string $content Identifies which link was clicked (utm_content).
	 * @return string Unescaped URL; escape with esc_url() on output.
	 */
	public function utm_url( $content ) {
		return add_query_arg(
			array(
				'utm_source'   => 'wporg',
				'utm_medium'   => 'plugin',
				'utm_campaign' => DEVLAB_HFS_SLUG,
				'utm_content'  => $content,
			),
			'https://devlab.ia.br/store/'
		);
	}

	/**
	 * Prints the single, dismissible notice. It is limited to this plugin's own
	 * screen and only says what the linked page really offers.
	 *
	 * @return void
	 */
	public function maybe_show_notice() {
		$screen = get_current_screen();

		if ( ! $screen || ! $this->is_plugin_screen( $screen->id ) || ! $this->notice_is_visible() ) {
			return;
		}
		?>
		<div class="notice notice-info is-dismissible devlab-hfs-notice">
			<p>
				<strong><?php esc_html_e( 'Thanks for using DevLab Tag Dock.', 'devlab-tag-dock' ); ?></strong>
				<?php esc_html_e( 'DevLab builds plugins and a theme for WordPress.', 'devlab-tag-dock' ); ?>
				<a href="<?php echo esc_url( $this->utm_url( 'notice-store' ) ); ?>" target="_blank" rel="noopener">
					<?php esc_html_e( 'Visit the DevLab Store', 'devlab-tag-dock' ); ?>
					<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'devlab-tag-dock' ); ?></span>
				</a>
			</p>
		</div>
		<?php
	}

	/**
	 * Remembers, per user, that the notice was dismissed. It never returns.
	 *
	 * @return void
	 */
	public function ajax_dismiss_notice() {
		check_ajax_referer( self::NOTICE_NONCE, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}

		update_user_meta( get_current_user_id(), self::NOTICE_META, 1 );
		wp_send_json_success();
	}

	/**
	 * Renders the settings screen.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die(
				esc_html__( 'You do not have permission to access this page.', 'devlab-tag-dock' ),
				'',
				array( 'response' => 403 )
			);
		}

		$devlab_hfs_settings = DevLab_HFS_Settings::get();
		$devlab_hfs_can_edit = DevLab_HFS_Settings::user_can_edit();

		require DEVLAB_HFS_DIR . 'admin/views/settings-page.php';
	}
}
