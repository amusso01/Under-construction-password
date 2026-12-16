<?php
/**
 * Settings → Under Construction.
 *
 * @package UnderConstructionPassword
 *
 * @var array{group: string, option: string, enabled: bool, logo_id: int, logo_url: string, message: string, placeholder: string, password: string, preview_url: string} $view Prepared by UCPW_Settings.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap ucpw-settings">
	<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

	<?php if ( $view['enabled'] ) : ?>
		<div class="notice notice-warning inline">
			<p><?php echo esc_html__( 'Maintenance mode is on. Visitors without the password see the maintenance page.', 'under-construction-password' ); ?></p>
		</div>
	<?php endif; ?>

	<?php if ( '' === $view['password'] ) : ?>
		<div class="notice notice-warning inline">
			<?php if ( $view['enabled'] ) : // Only possible when the option was changed outside this screen, e.g. with WP-CLI. ?>
				<p><?php echo esc_html__( 'No password set: nobody can get past the maintenance page while it is on.', 'under-construction-password' ); ?></p>
			<?php else : ?>
				<p><?php echo esc_html__( 'Set a password to switch maintenance mode on.', 'under-construction-password' ); ?></p>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<form method="post" action="options.php">
		<?php settings_fields( $view['group'] ); ?>

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php echo esc_html__( 'Maintenance mode', 'under-construction-password' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="<?php echo esc_attr( $view['option'] ); ?>[enabled]" value="1" <?php checked( $view['enabled'] ); ?>>
						<?php echo esc_html__( 'Send visitors to the maintenance page', 'under-construction-password' ); ?>
					</label>
					<p class="description"><?php echo esc_html__( 'Everyone, signed-in users included, needs the password to see the site. The dashboard and the login page keep working.', 'under-construction-password' ); ?></p>
				</td>
			</tr>

			<tr>
				<th scope="row"><?php echo esc_html__( 'Logo', 'under-construction-password' ); ?></th>
				<td>
					<div
						class="ucpw-logo-field"
						data-frame-title="<?php echo esc_attr__( 'Choose a logo', 'under-construction-password' ); ?>"
						data-frame-button="<?php echo esc_attr__( 'Use this logo', 'under-construction-password' ); ?>"
						data-select-label="<?php echo esc_attr__( 'Select logo', 'under-construction-password' ); ?>"
						data-change-label="<?php echo esc_attr__( 'Change logo', 'under-construction-password' ); ?>"
					>
						<input type="hidden" name="<?php echo esc_attr( $view['option'] ); ?>[logo_id]" value="<?php echo esc_attr( (string) $view['logo_id'] ); ?>">
						<div class="ucpw-logo-preview"><?php if ( '' !== $view['logo_url'] ) : ?><img src="<?php echo esc_url( $view['logo_url'] ); ?>" alt=""><?php endif; ?></div>
						<button type="button" class="button ucpw-logo-select">
							<?php echo '' !== $view['logo_url'] ? esc_html__( 'Change logo', 'under-construction-password' ) : esc_html__( 'Select logo', 'under-construction-password' ); ?>
						</button>
						<button type="button" class="button-link button-link-delete ucpw-logo-remove" <?php echo '' === $view['logo_url'] ? 'hidden' : ''; ?>>
							<?php echo esc_html__( 'Remove logo', 'under-construction-password' ); ?>
						</button>
					</div>
					<p class="description"><?php echo esc_html__( 'Shown at the top of the maintenance page. Without a logo, the site title is shown.', 'under-construction-password' ); ?></p>
				</td>
			</tr>

			<tr>
				<th scope="row"><label for="ucpw-message"><?php echo esc_html__( 'Message', 'under-construction-password' ); ?></label></th>
				<td>
					<input type="text" id="ucpw-message" class="regular-text" name="<?php echo esc_attr( $view['option'] ); ?>[message]" value="<?php echo esc_attr( $view['message'] ); ?>" placeholder="<?php echo esc_attr( $view['placeholder'] ); ?>">
					<p class="description"><?php echo esc_html__( 'A short sentence under the logo.', 'under-construction-password' ); ?></p>
				</td>
			</tr>

			<tr>
				<th scope="row"><label for="ucpw-password"><?php echo esc_html__( 'Password', 'under-construction-password' ); ?></label></th>
				<td>
					<input type="text" id="ucpw-password" class="regular-text code" name="<?php echo esc_attr( $view['option'] ); ?>[password]" value="<?php echo esc_attr( $view['password'] ); ?>" autocomplete="off" spellcheck="false">
					<p class="description"><?php echo esc_html__( 'Send this to anyone who should see the site. It is stored as plain text so you can copy it: don’t reuse a password you use anywhere else. Changing it locks out everyone who used the old one.', 'under-construction-password' ); ?></p>
				</td>
			</tr>
		</table>

		<p class="submit">
			<?php submit_button( null, 'primary', 'submit', false ); ?>
			<a class="button" href="<?php echo esc_url( $view['preview_url'] ); ?>" target="_blank"><?php echo esc_html__( 'Preview maintenance page', 'under-construction-password' ); ?></a>
		</p>
	</form>
</div>
