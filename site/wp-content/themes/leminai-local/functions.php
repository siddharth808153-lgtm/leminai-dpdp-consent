<?php
/**
 * LeminAi Local theme functions.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'gallery', 'caption', 'style', 'script' ) );
} );

add_action( 'wp_head', function () {
	if ( is_singular( 'post' ) ) {
		$schema = get_post_meta( get_the_ID(), '_leminai_faq_schema', true );
		if ( ! empty( $schema ) ) {
			echo "\n<script type=\"application/ld+json\">\n" . $schema . "\n</script>\n";
		}
		if ( ! defined( 'WPSEO_VERSION' ) ) {
			$meta_desc = get_post_meta( get_the_ID(), '_yoast_wpseo_metadesc', true );
			if ( ! empty( $meta_desc ) ) {
				echo '<meta name="description" content="' . esc_attr( $meta_desc ) . "\" />\n";
			}
		}
	}
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'leminai-local-style', get_stylesheet_uri(), array(), '1.0.0' );
} );
