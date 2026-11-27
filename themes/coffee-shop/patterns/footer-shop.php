<?php
/**
 * Title: Footer with Shop and Cart
 * Slug: coffee-shop/footer-shop
 * Categories: footer
 * Block Types: core/template-part/footer
 * Description: Store name and location with links to the Shop and the cart.
 *
 * @package coffee-shop
 */

$coffee_shop_shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
$coffee_shop_cart = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
?>
<!-- wp:group {"align":"full","className":"coffee-footer","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between"}} -->
<div class="wp-block-group alignfull coffee-footer">
	<!-- wp:paragraph -->
	<p><?php esc_html_e( 'Coffee Shop Kyiv · Kyiv, Ukraine', 'coffee-shop' ); ?></p>
	<!-- /wp:paragraph -->

	<!-- wp:paragraph -->
	<p><a href="<?php echo esc_url( $coffee_shop_shop ); ?>"><?php esc_html_e( 'Shop', 'coffee-shop' ); ?></a> · <a href="<?php echo esc_url( $coffee_shop_cart ); ?>"><?php esc_html_e( 'Cart', 'coffee-shop' ); ?></a></p>
	<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
