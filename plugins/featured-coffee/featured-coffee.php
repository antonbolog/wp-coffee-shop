<?php

/**
 * Plugin Name: Featured Coffee
 * Description: Adds a Featured Coffee block that shows selected coffees with current WooCommerce prices and availability.
 * Version: 1.0.0
 * Requires at least: 6.8
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * WC tested up to: 11.3
 * Text Domain: featured-coffee
 */

defined('ABSPATH') || exit;

add_action(
    'before_woocommerce_init',
    static function (): void {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__);
    },
);

add_action(
    'init',
    static function (): void {
        register_block_type(__DIR__);
    },
);
