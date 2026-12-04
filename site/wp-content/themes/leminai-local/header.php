<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<header class="lmn-header">
	<div class="lmn-container lmn-header-inner">
		<a class="lmn-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<span>L</span><span class="lmn-logo-mark" aria-hidden="true">&#127819;</span><span>minAi</span>
		</a>
		<nav class="lmn-nav" aria-label="Main navigation">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a>
			<a href="<?php echo esc_url( home_url( '/partner/' ) ); ?>">Partner</a>
			<a href="<?php echo esc_url( home_url( '/cookie-policy/' ) ); ?>">Cookie Policy</a>
			<a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>">Privacy Notice</a>
			<a href="<?php echo esc_url( home_url( '/data-request/' ) ); ?>">Your Data Rights</a>
			<a href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>">Contact Us</a>
			<a class="lmn-cta-pill" href="<?php echo esc_url( home_url( '/meeting/' ) ); ?>">Book a Demo</a>
		</nav>
	</div>
</header>
