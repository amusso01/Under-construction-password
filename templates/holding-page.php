<?php
/**
 * The maintenance page visitors see.
 *
 * @package UnderConstructionPassword
 *
 * @var array{site_name: string, title: string, logo_id: int, logo_attr: array<string, string>, message: string, has_password: bool, form_action: string, error: string} $view Prepared by UCPW_Gate.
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
	wp_print_styles( 'ucpw-holding-page' );

	/**
	 * Fires in the head of the maintenance page. Use it to print extra styles.
	 */
	do_action( 'ucpw_holding_page_head' );
	?>
</head>
<body class="ucpw-body">
	<main class="ucpw-main">
		<h1 class="ucpw-title">
			<?php if ( $view['logo_id'] ) : ?>
				<?php echo wp_get_attachment_image( $view['logo_id'], 'full', false, $view['logo_attr'] ); ?>
			<?php else : ?>
				<?php echo esc_html( $view['site_name'] ); ?>
			<?php endif; ?>
		</h1>

		<p class="ucpw-message"><?php echo esc_html( $view['message'] ); ?></p>

		<?php if ( $view['has_password'] ) : ?>
			<form class="ucpw-form" method="post" action="<?php echo esc_url( $view['form_action'] ); ?>">
				<label class="ucpw-label" for="ucpw-password"><?php echo esc_html__( 'Password', 'under-construction-password' ); ?></label>
				<div class="ucpw-row">
					<input
						class="ucpw-input"
						type="password"
						id="ucpw-password"
						name="<?php echo esc_attr( UCPW_Gate::PASSWORD_FIELD ); ?>"
						autocomplete="current-password"
						required
						<?php if ( '' !== $view['error'] ) : ?>
							aria-invalid="true"
							aria-describedby="ucpw-error"
						<?php endif; ?>
					>
					<button class="ucpw-button" type="submit"><?php echo esc_html__( 'Enter', 'under-construction-password' ); ?></button>
				</div>
				<?php wp_nonce_field( UCPW_Gate::NONCE_ACTION, UCPW_Gate::NONCE_FIELD, false ); ?>
				<?php if ( '' !== $view['error'] ) : ?>
					<p class="ucpw-error" id="ucpw-error" role="alert"><?php echo esc_html( $view['error'] ); ?></p>
				<?php endif; ?>
			</form>
		<?php endif; ?>
	</main>
</body>
</html>
