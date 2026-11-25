<?php

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}

		wp_enqueue_style( 'coffee-shop-product', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
	}
);
