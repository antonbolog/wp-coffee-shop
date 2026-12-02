<?php

/**
 * Plugin Name: Preferred Delivery Time
 * Description: Adds an optional preferred delivery time to the Checkout block for shipped orders.
 * Version: 1.0.0
 * Requires at least: 6.8
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * WC tested up to: 11.2
 * Text Domain: preferred-delivery-time
 */

defined('ABSPATH') || exit;

const PREFERRED_DELIVERY_TIME_FIELD_ID = 'coffee-shop/preferred-delivery-time';

add_action(
    'before_woocommerce_init',
    static function (): void {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__);
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', __FILE__);
    },
);

add_action(
    'woocommerce_init',
    static function (): void {
        woocommerce_register_additional_checkout_field(
            [
                'id'       => PREFERRED_DELIVERY_TIME_FIELD_ID,
                'label'    => __('Preferred delivery time', 'preferred-delivery-time'),
                'location' => 'order',
                'type'     => 'select',
                'required' => false,
                'options'  => [
                    [
                        'value' => '10-14',
                        'label' => '10:00–14:00',
                    ],
                    [
                        'value' => '14-18',
                        'label' => '14:00–18:00',
                    ],
                ],
                'hidden'   => [
                    'cart' => [
                        'properties' => [
                            'prefers_collection' => [ 'const' => true ],
                        ],
                    ],
                ],
            ],
        );
    },
);

// WooCommerce 11.2 applies the hidden rule on save only with experimental blocks enabled, so a window chosen before switching to pickup is still stored.
add_action(
    'woocommerce_store_api_checkout_update_order_from_request',
    static function (WC_Order $order): void {
        $pickup_method_ids = \Automattic\WooCommerce\StoreApi\Utilities\LocalPickupUtils::get_local_pickup_method_ids();

        foreach ($order->get_shipping_methods() as $shipping_item) {
            if (in_array($shipping_item->get_method_id(), $pickup_method_ids, true)) {
                $order->delete_meta_data('_wc_other/' . PREFERRED_DELIVERY_TIME_FIELD_ID);
                return;
            }
        }
    },
);
