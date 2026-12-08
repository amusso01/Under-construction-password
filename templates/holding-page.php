<?php
/**
 * The maintenance page visitors see.
 *
 * @package PasswordProtectionForMaintenance
 *
 * @var array{site_name: string, title: string, logo_id: int, logo_attr: array<string, string>, message: string, has_password: bool, form_action: string, error: string} $view Prepared by PPFM_Gate.
 */

defined( 'ABSPATH' ) || exit;
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php echo esc_attr( get_bloginfo( 'charset' ) ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<title><?php echo esc_html( $view['title'] ); ?></title>
	<?php
	wp_site_icon();
	wp_print_styles( 'ppfm-holding-page' );

	/**
	 * Fires in the head of the maintenance page. Use it to print extra styles.
	 */
	do_action( 'ppfm_holding_page_head' );
	?>
</head>
<body class="ppfm-body">
	<main class="ppfm-main">
		<h1 class="ppfm-title">
			<?php if ( $view['logo_id'] ) : ?>
				<?php echo wp_get_attachment_image( $view['logo_id'], 'full', false, $view['logo_attr'] ); ?>
			<?php else : ?>
				<?php echo esc_html( $view['site_name'] ); ?>
			<?php endif; ?>
		</h1>

		<p class="ppfm-message"><?php echo esc_html( $view['message'] ); ?></p>

		<?php if ( $view['has_password'] ) : ?>
			<form class="ppfm-form" method="post" action="<?php echo esc_url( $view['form_action'] ); ?>">
				<label class="ppfm-label" for="ppfm-password"><?php echo esc_html__( 'Password', 'password-protection-for-maintenance' ); ?></label>
				<div class="ppfm-row">
					<input
						class="ppfm-input"
						type="password"
						id="ppfm-password"
						name="<?php echo esc_attr( PPFM_Gate::PASSWORD_FIELD ); ?>"
						autocomplete="current-password"
						required
						<?php if ( '' !== $view['error'] ) : ?>
							aria-invalid="true"
							aria-describedby="ppfm-error"
						<?php endif; ?>
					>
					<button class="ppfm-button" type="submit"><?php echo esc_html__( 'Enter', 'password-protection-for-maintenance' ); ?></button>
				</div>
				<?php wp_nonce_field( PPFM_Gate::NONCE_ACTION, PPFM_Gate::NONCE_FIELD, false ); ?>
				<?php if ( '' !== $view['error'] ) : ?>
					<p class="ppfm-error" id="ppfm-error" role="alert"><?php echo esc_html( $view['error'] ); ?></p>
				<?php endif; ?>
			</form>
		<?php endif; ?>
	</main>
</body>
</html>
