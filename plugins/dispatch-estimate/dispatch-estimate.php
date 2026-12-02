<?php

/**
 * Plugin Name: Dispatch Estimate
 * Description: Shows a per-product dispatch estimate below the price on the product page.
 * Version: 1.0.0
 * Requires at least: 6.8
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * WC tested up to: 11.2
 * Text Domain: dispatch-estimate
 */

defined('ABSPATH') || exit;

const DISPATCH_ESTIMATE_META_KEY = '_dispatch_estimate';

add_action(
    'before_woocommerce_init',
    static function (): void {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__);
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', __FILE__);
    },
);

add_action(
    'woocommerce_product_options_general_product_data',
    static function (): void {
        echo '<div class="options_group">';
        woocommerce_wp_text_input(
            [
                'id'          => DISPATCH_ESTIMATE_META_KEY,
                'label'       => __('Dispatch estimate', 'dispatch-estimate'),
                'placeholder' => __('Ships in 1-2 business days', 'dispatch-estimate'),
                'desc_tip'    => true,
                'description' => __('Shown below the price on the product page. Leave empty to hide it.', 'dispatch-estimate'),
            ],
        );
        echo '</div>';
    },
);

add_action(
    'woocommerce_admin_process_product_object',
    static function (WC_Product $product): void {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verifies the meta box nonce before this hook.
        $estimate = sanitize_text_field(wp_unslash($_POST[ DISPATCH_ESTIMATE_META_KEY ] ?? ''));

        if ('' === $estimate) {
            $product->delete_meta_data(DISPATCH_ESTIMATE_META_KEY);
            return;
        }

        $product->update_meta_data(DISPATCH_ESTIMATE_META_KEY, $estimate);
    },
);

add_filter(
    'render_block_woocommerce/product-price',
    static function (string $block_content, array $parsed_block, WP_Block $block): string {
        $product_id = (int) ($block->context['postId'] ?? 0);

        // Product Collection and Query Loop items pass a query context, even when they list the viewed product.
        if (! is_product() || isset($block->context['query']) || $product_id !== get_queried_object_id()) {
            return $block_content;
        }

        $product  = wc_get_product($product_id);
        $estimate = $product ? $product->get_meta(DISPATCH_ESTIMATE_META_KEY) : '';

        if ('' === $estimate) {
            return $block_content;
        }

        return $block_content . '<p class="dispatch-estimate">' . esc_html($estimate) . '</p>';
    },
    10,
    3,
);
