<?php
/**
 * Settings screen.
 *
 * Variables provided by DevLab_HFS_Admin::render_page():
 *
 * @var array $devlab_hfs_settings Normalised settings.
 * @var bool  $devlab_hfs_can_edit Whether the current user may change the settings.
 *
 * @package DevLab_Tag_Dock
 */

defined( 'ABSPATH' ) || exit;

$devlab_hfs_name   = DevLab_HFS_Settings::OPTION;
$devlab_hfs_fields = DevLab_HFS_Settings::fields();

// Two cards of ID fields.
$devlab_hfs_groups = array(
	array(
		'title' => __( 'Tracking tags', 'devlab-tag-dock' ),
		'help'  => __( 'With an ID saved here, the pages your theme renders make your visitors\' browsers load scripts from Google or Meta. Those services may set cookies and collect data. This plugin does not ask for consent: check what the laws that apply to you require.', 'devlab-tag-dock' ),
		'keys'  => array( 'gtm', 'ga4', 'meta_pixel' ),
	),
	array(
		'title' => __( 'Site verification', 'devlab-tag-dock' ),
		'help'  => __( 'Printed as meta tags in the head of your front page. They load nothing.', 'devlab-tag-dock' ),
		'keys'  => array_keys( DevLab_HFS_Settings::META_NAMES ),
	),
);

$devlab_hfs_toggles = array(
	'disable_admin'  => array(
		'label' => __( 'Do not load tracking tags on admin and login screens', 'devlab-tag-dock' ),
		'help'  => __( 'Recommended. The tags are not loaded there even if a plugin or theme calls the front-end hooks on those screens.', 'devlab-tag-dock' ),
	),
	'skip_logged_in' => array(
		'label' => __( 'Do not load tracking tags for logged-in users', 'devlab-tag-dock' ),
		'help'  => __( 'A page that a cache stores keeps what it had when it was built, so clear the cache after changing this.', 'devlab-tag-dock' ),
	),
);
?>
<div class="wrap devlab-hfs-wrap">
	<h1><?php esc_html_e( 'Tag Dock', 'devlab-tag-dock' ); ?></h1>
	<hr class="wp-header-end">

	<?php settings_errors( 'devlab_hfs_messages' ); ?>

	<div class="devlab-hfs-layout">
		<div class="devlab-hfs-main">

			<?php if ( ! $devlab_hfs_can_edit ) : ?>
				<div class="notice notice-error inline">
					<p>
						<strong><?php esc_html_e( 'You can view this screen but not change the settings.', 'devlab-tag-dock' ); ?></strong>
						<?php esc_html_e( 'Saving requires the "unfiltered_html" capability, because a Tag Manager container can run scripts on your pages. By default, on a multisite network only Super Admins have it, and the DISALLOW_UNFILTERED_HTML constant, when set to true, removes it from everyone.', 'devlab-tag-dock' ); ?>
					</p>
				</div>
			<?php endif; ?>

			<form method="post" action="options.php">
				<?php settings_fields( DevLab_HFS_Settings::GROUP ); ?>

				<?php foreach ( $devlab_hfs_groups as $devlab_hfs_group ) : ?>
					<div class="devlab-hfs-card">
						<h2 class="devlab-hfs-card__title"><?php echo esc_html( $devlab_hfs_group['title'] ); ?></h2>
						<p class="description"><?php echo esc_html( $devlab_hfs_group['help'] ); ?></p>

						<?php foreach ( $devlab_hfs_group['keys'] as $devlab_hfs_key ) : ?>
							<div class="devlab-hfs-field">
								<label for="devlab-hfs-<?php echo esc_attr( $devlab_hfs_key ); ?>"><?php echo esc_html( $devlab_hfs_fields[ $devlab_hfs_key ]['label'] ); ?></label>
								<input
									type="text"
									id="devlab-hfs-<?php echo esc_attr( $devlab_hfs_key ); ?>"
									name="<?php echo esc_attr( $devlab_hfs_name . '[' . $devlab_hfs_key . ']' ); ?>"
									class="regular-text code"
									value="<?php echo esc_attr( $devlab_hfs_settings[ $devlab_hfs_key ] ); ?>"
									placeholder="<?php echo esc_attr( $devlab_hfs_fields[ $devlab_hfs_key ]['example'] ); ?>"
									aria-describedby="devlab-hfs-<?php echo esc_attr( $devlab_hfs_key ); ?>-help"
									spellcheck="false"
									autocomplete="off"
									autocapitalize="off"
									<?php disabled( ! $devlab_hfs_can_edit ); ?>
								>
								<p class="description" id="devlab-hfs-<?php echo esc_attr( $devlab_hfs_key ); ?>-help"><?php echo esc_html( $devlab_hfs_fields[ $devlab_hfs_key ]['help'] ); ?></p>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endforeach; ?>

				<div class="devlab-hfs-card">
					<h2 class="devlab-hfs-card__title"><?php esc_html_e( 'Where to load the tracking tags', 'devlab-tag-dock' ); ?></h2>

					<fieldset class="devlab-hfs-toggles">
						<legend class="screen-reader-text"><?php esc_html_e( 'Where to load the tracking tags', 'devlab-tag-dock' ); ?></legend>

						<?php foreach ( $devlab_hfs_toggles as $devlab_hfs_key => $devlab_hfs_toggle ) : ?>
							<p>
								<input type="hidden" name="<?php echo esc_attr( $devlab_hfs_name . '[' . $devlab_hfs_key . ']' ); ?>" value="0">
								<label>
									<input
										type="checkbox"
										name="<?php echo esc_attr( $devlab_hfs_name . '[' . $devlab_hfs_key . ']' ); ?>"
										value="1"
										<?php checked( $devlab_hfs_settings[ $devlab_hfs_key ] ); ?>
										<?php disabled( ! $devlab_hfs_can_edit ); ?>
									>
									<?php echo esc_html( $devlab_hfs_toggle['label'] ); ?>
								</label>
								<span class="description"><?php echo esc_html( $devlab_hfs_toggle['help'] ); ?></span>
							</p>
						<?php endforeach; ?>
					</fieldset>
				</div>

				<?php
				submit_button(
					null,
					'primary',
					'submit',
					true,
					$devlab_hfs_can_edit ? null : array( 'disabled' => 'disabled' )
				);
				?>
			</form>
		</div>

		<aside class="devlab-hfs-side">
			<?php require DEVLAB_HFS_DIR . 'admin/views/portfolio-box.php'; ?>
		</aside>
	</div>
</div>
