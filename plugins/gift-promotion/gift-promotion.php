<?php

/**
 * Plugin Name: Gift Promotion
 * Description: Adds one free Ethiopia Sidamo 250 g to carts with three or more paid 250 g coffee packs.
 * Version: 1.0.0
 * Requires at least: 6.8
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * WC tested up to: 11.3
 * Text Domain: gift-promotion
 */

defined('ABSPATH') || exit;

const GIFT_PROMOTION_QUALIFYING_SKUS = [ 'house-espresso-250', 'colombia-huila-250', 'ethiopia-sidamo-250' ];
const GIFT_PROMOTION_GIFT_SKU        = 'ethiopia-sidamo-250';
const GIFT_PROMOTION_THRESHOLD       = 3;
const GIFT_PROMOTION_CART_KEY        = 'gift_promotion';

add_action(
    'before_woocommerce_init',
    static function (): void {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__);
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', __FILE__);
    },
);

function gift_promotion_is_gift(?array $cart_item): bool
{
    return ! empty($cart_item[ GIFT_PROMOTION_CART_KEY ]);
}

function gift_promotion_label(): array
{
    return [
        'key'   => __('Gift', 'gift-promotion'),
        'value' => __('Free with 3 or more 250 g packs', 'gift-promotion'),
    ];
}

add_filter(
    'woocommerce_add_cart_item',
    static function (array $cart_item): array {
        if (gift_promotion_is_gift($cart_item)) {
            // Each cart line owns its product object, so a paid line of the gift SKU keeps its price.
            $cart_item['data']->set_price(0);
            // WooCommerce drops a saved line whose hash no longer matches, so a gift saved while this
            // plugin was active cannot reload as a paid line after it is deactivated.
            $cart_item['data_hash'] = GIFT_PROMOTION_CART_KEY;
        }

        return $cart_item;
    },
);

// Shared by reference, because WP-CLI loads plugins inside a function where file variables are not global.
$gift_promotion_saved_gifts = [];

// WooCommerce would drop the saved gift on its hash, so it is set aside and restored once the cart has loaded.
add_filter(
    'woocommerce_pre_remove_cart_item_from_session',
    static function ($remove, $key, $values) use (&$gift_promotion_saved_gifts) {
        if (! gift_promotion_is_gift($values)) {
            return $remove;
        }

        $gift_promotion_saved_gifts[ $key ] = $values;

        return true;
    },
    10,
    3,
);

add_action(
    'woocommerce_cart_loaded_from_session',
    static function (WC_Cart $cart) use (&$gift_promotion_saved_gifts): void {
        foreach ($gift_promotion_saved_gifts as $key => $values) {
            $product = wc_get_product($values['product_id']);

            if ($product) {
                $product->set_price(0);
                // Also replaces a core hash saved by an earlier version, so the re-saved gift is safe to deactivate.
                $cart->cart_contents[ $key ] = array_merge(
                    $values,
                    [
                        'data'      => $product,
                        'data_hash' => GIFT_PROMOTION_CART_KEY,
                    ],
                );
            }
        }

        $gift_promotion_saved_gifts = [];
    },
    5,
);

add_action('woocommerce_cart_loaded_from_session', 'gift_promotion_sync');
add_action('woocommerce_before_calculate_totals', 'gift_promotion_sync');

// A paid unit of the gift product takes priority over the gift's unit of stock.
add_filter(
    'woocommerce_add_cart_item_data',
    static function ($cart_item_data, $product_id, $variation_id) {
        $product = wc_get_product($variation_id ? $variation_id : $product_id);

        if (empty($cart_item_data[ GIFT_PROMOTION_CART_KEY ]) && $product && GIFT_PROMOTION_GIFT_SKU === $product->get_sku() && WC()->cart) {
            WC()->cart->set_cart_contents(array_filter(WC()->cart->get_cart(), static fn($item) => ! gift_promotion_is_gift($item)));
        }

        return $cart_item_data;
    },
    10,
    3,
);

function gift_promotion_sync(WC_Cart $cart): void
{
    static $running = false;

    // add_to_cart() recalculates totals, which re-enters this hook.
    if ($running) {
        return;
    }

    $running = true;

    try {
        gift_promotion_reconcile($cart);
    } finally {
        $running = false;
    }
}

function gift_promotion_reconcile(WC_Cart $cart): void
{
    $gifts      = array_filter($cart->get_cart(), 'gift_promotion_is_gift');
    $paid_items = array_diff_key($cart->get_cart(), $gifts);
    $paid_units = 0;

    foreach ($paid_items as $cart_item) {
        if (in_array($cart_item['data']->get_sku(), GIFT_PROMOTION_QUALIFYING_SKUS, true)) {
            $paid_units += (int) $cart_item['quantity'];
        }
    }

    $qualifies = $paid_units >= GIFT_PROMOTION_THRESHOLD;
    $gift_key  = array_key_first($gifts);
    $keep_gift = $qualifies && null !== $gift_key && gift_promotion_has_stock($gifts[ $gift_key ]['data'], $paid_items);

    if ($keep_gift) {
        $paid_items[ $gift_key ] = array_merge($gifts[ $gift_key ], [ 'quantity' => 1 ]);
    }

    $cart->set_cart_contents($paid_items);

    if ($qualifies && ! $keep_gift) {
        gift_promotion_add_gift($cart, $paid_items);
    }
}

function gift_promotion_has_stock(WC_Product $gift, array $paid_items): bool
{
    if (! $gift->is_purchasable() || ! $gift->is_in_stock()) {
        return false;
    }

    if (! $gift->managing_stock() || $gift->backorders_allowed()) {
        return true;
    }

    $paid_units = 0;

    foreach ($paid_items as $cart_item) {
        if ($cart_item['data']->get_stock_managed_by_id() === $gift->get_stock_managed_by_id()) {
            $paid_units += (int) $cart_item['quantity'];
        }
    }

    // Same rule as the Checkout block: other checkouts' reservations count, the shopper's own draft order does not.
    $draft_order_id = WC()->session ? (int) WC()->session->get('store_api_draft_order', 0) : 0;
    $available      = $gift->get_stock_quantity() - wc_get_held_stock_quantity($gift, $draft_order_id);

    return $available >= $paid_units + 1;
}

function gift_promotion_add_gift(WC_Cart $cart, array $paid_items): void
{
    $product = wc_get_product(wc_get_product_id_by_sku(GIFT_PROMOTION_GIFT_SKU));

    if (! $product || ! gift_promotion_has_stock($product, $paid_items)) {
        return;
    }

    $notices = wc_get_notices();

    // A refused gift must not leave an error that blocks the paid cart.
    if (! $cart->add_to_cart($product->get_id(), 1, 0, [], [ GIFT_PROMOTION_CART_KEY => true ])) {
        wc_set_notices($notices);
    }
}

add_filter(
    'woocommerce_store_api_product_quantity_editable',
    static fn($editable, $product, $cart_item) => $editable && ! gift_promotion_is_gift($cart_item),
    10,
    3,
);

add_filter(
    'woocommerce_get_item_data',
    static function (array $item_data, array $cart_item): array {
        if (gift_promotion_is_gift($cart_item)) {
            $item_data[] = gift_promotion_label();
        }

        return $item_data;
    },
    10,
    2,
);

add_action(
    'woocommerce_checkout_create_order_line_item',
    static function (WC_Order_Item_Product $item, string $cart_item_key, array $values): void {
        if (gift_promotion_is_gift($values)) {
            $label = gift_promotion_label();
            $item->add_meta_data($label['key'], $label['value']);
        }
    },
    10,
    3,
);
