<?php

/**
 * Plugin Name: Brewing Guide
 * Description: Shows a brewing recipe on WooCommerce product pages.
 * Version: 1.0.0
 * Requires at least: 6.8
 * Requires PHP: 8.1
 * Requires Plugins: advanced-custom-fields, woocommerce
 * WC tested up to: 11.3
 * Text Domain: brewing-guide
 */

defined('ABSPATH') || exit;

add_action(
    'before_woocommerce_init',
    static function (): void {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__);
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', __FILE__);
    },
);

add_filter(
    'render_block_woocommerce/product-details',
    static function (string $block_content, array $parsed_block, WP_Block $block): string {
        $product_id = (int) ($block->context['postId'] ?? 0);

        if (! is_product() || isset($block->context['query']) || $product_id !== get_queried_object_id()) {
            return $block_content;
        }

        $method = (string) get_post_meta($product_id, 'brewing_method', true);
        $dose   = (string) get_post_meta($product_id, 'brewing_dose_g', true);
        $water  = (string) get_post_meta($product_id, 'brewing_water_ml', true);
        $time   = (string) get_post_meta($product_id, 'brewing_time_s', true);

        $brew_time = '';

        if ('' !== $time) {
            $seconds = (int) $time;
            $minutes = intdiv($seconds, 60);
            $remaining_seconds = $seconds % 60;

            if (0 === $minutes) {
                $brew_time = $seconds . ' s';
            } else {
                $brew_time = $minutes . ' min';

                if (0 !== $remaining_seconds) {
                    $brew_time .= ' ' . $remaining_seconds . ' s';
                }
            }
        }

        $fields = [
            __('Brewing method', 'brewing-guide') => $method,
            __('Coffee dose', 'brewing-guide')    => '' === $dose ? '' : $dose . ' g',
            __('Water volume', 'brewing-guide')   => '' === $water ? '' : $water . ' ml',
            __('Brew time', 'brewing-guide')      => $brew_time,
        ];

        $rows = '';

        foreach ($fields as $label => $value) {
            if ('' === $value) {
                continue;
            }

            $rows .= '<dt>' . esc_html($label) . '</dt><dd>' . esc_html($value) . '</dd>';
        }

        if ('' === $rows) {
            return $block_content;
        }

        return '<section class="brewing-guide"><h2>' . esc_html__('Brewing Guide', 'brewing-guide')
               . '</h2><dl>' . $rows . '</dl></section>' . $block_content;
    },
    10,
    3,
);
