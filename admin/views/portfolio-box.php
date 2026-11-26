<?php
/**
 * "Meet DevLab" box shown beside the settings form.
 *
 * Rendered inside DevLab_HFS_Admin::render_page(), so $this is the admin
 * object. The box lives on this screen only; nothing here appears elsewhere
 * in the dashboard. It says only what the linked page really offers.
 *
 * @package DevLab_Tag_Dock
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="devlab-hfs-portfolio">
	<h2 class="devlab-hfs-portfolio__title"><?php esc_html_e( 'Meet DevLab', 'devlab-tag-dock' ); ?></h2>

	<div class="devlab-hfs-feature">
		<img
			class="devlab-hfs-portfolio__icon"
			src="<?php echo esc_url( DEVLAB_HFS_URL . 'assets/svg/icon-devlab.svg' ); ?>"
			alt=""
			width="40"
			height="40"
		>
		<p class="devlab-hfs-feature__headline"><?php esc_html_e( 'Plugins and a theme for WordPress', 'devlab-tag-dock' ); ?></p>
		<p class="devlab-hfs-feature__text"><?php esc_html_e( 'The DevLab Store lists our free and paid plugins and a theme for WordPress.', 'devlab-tag-dock' ); ?></p>
		<a class="button button-primary" href="<?php echo esc_url( $this->utm_url( 'portfolio-store' ) ); ?>" target="_blank" rel="noopener">
			<?php esc_html_e( 'Visit the DevLab Store', 'devlab-tag-dock' ); ?>
			<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'devlab-tag-dock' ); ?></span>
		</a>
	</div>

	<p class="devlab-hfs-portfolio__note">
		<?php esc_html_e( 'This link goes to our own site. Your browser contacts it only if you click.', 'devlab-tag-dock' ); ?>
	</p>
</div>
