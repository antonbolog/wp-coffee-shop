<?php
/**
 * Title: Header with Shop and Cart
 * Slug: coffee-shop/header-shop-cart
 * Categories: header
 * Block Types: core/template-part/header
 * Description: Site title, navigation, a Shop link, and the mini-cart. Shop and Cart stay in the bar on phones.
 *
 * @package coffee-shop
 */

$coffee_shop_home = home_url( '/' );
$coffee_shop_shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
$coffee_shop_cart = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
?>
<!-- wp:group {"align":"full","className":"coffee-header","layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between"}} -->
<div class="wp-block-group alignfull coffee-header">
	<!-- wp:site-title {"level":0,"className":"coffee-header__title"} /-->

	<!-- wp:navigation {"overlayMenu":"mobile","overlayBackgroundColor":"cream","overlayTextColor":"espresso","metadata":{"ignoredHookedBlocks":["woocommerce/customer-account"]},"className":"coffee-header__nav","layout":{"type":"flex","justifyContent":"left"}} -->
		<!-- wp:navigation-link {"label":"<?php echo esc_attr__( 'Home', 'coffee-shop' ); ?>","url":"<?php echo esc_url( $coffee_shop_home 	); ?>","kind":"custom","isTopLevelLink":true,"className":"coffee-nav-home"} /-->
		<!-- wp:navigation-link {"label":"<?php echo esc_attr__( 'Shop', 'coffee-shop' ); ?>","url":"<?php echo esc_url( $coffee_shop_shop ); ?>","kind":"custom","isTopLevelLink":true,"className":"coffee-nav-shop"} /-->
		<!-- wp:navigation-link {"label":"<?php echo esc_attr__( 'Cart', 'coffee-shop' ); ?>","url":"<?php echo esc_url( $coffee_shop_cart ); ?>","kind":"custom","isTopLevelLink":true,"className":"coffee-nav-cart"} /-->
	<!-- /wp:navigation -->

	<!-- wp:paragraph {"className":"coffee-header__shop"} -->
	<p class="coffee-header__shop"><a href="<?php echo esc_url( $coffee_shop_shop ); ?>"><?php esc_html_e( 'Shop', 'coffee-shop' ); ?></a></p>
	<!-- /wp:paragraph -->

	<!-- wp:woocommerce/mini-cart {"miniCartIcon":"bag","productCountVisibility":"always","className":"coffee-header__cart"} /-->
</div>
<!-- /wp:group -->
