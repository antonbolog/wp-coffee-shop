<?php
/**
 * Title: Home coffees
 * Slug: coffee-shop/home-coffees
 * Categories: woo-commerce
 * Description: The first three coffees in the catalogue, with live images, names, short descriptions, and prices, and a link to the Shop.
 *
 * @package coffee-shop
 */

$coffee_shop_shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
?>
<!-- wp:group {"tagName":"section","align":"full","anchor":"the-coffees","className":"coffee-coffees","backgroundColor":"parchment","layout":{"type":"default"}} -->
<section id="the-coffees" class="wp-block-group alignfull coffee-coffees has-parchment-background-color has-background">
	<!-- wp:heading {"fontSize":"x-large"} -->
	<h2 class="wp-block-heading has-x-large-font-size"><?php esc_html_e( 'The coffees', 'coffee-shop' ); ?></h2>
	<!-- /wp:heading -->

	<!-- wp:woocommerce/product-collection {"queryId":1,"query":{"perPage":3,"pages":1,"offset":0,"postType":"product","order":"asc","orderBy":"date","search":"","exclude":[],"inherit":false,"taxQuery":{},"isProductCollectionBlock":true,"featured":false,"woocommerceOnSale":false,"woocommerceStockStatus":["instock","outofstock","onbackorder"],"woocommerceAttributes":[],"woocommerceHandPickedProducts":[],"filterable":false},"tagName":"div","displayLayout":{"type":"flex","columns":3,"shrinkColumns":false},"dimensions":{"widthType":"fill"},"hideControls":["inherit"],"queryContextIncludes":["collection"],"className":"coffee-collection coffee-collection--home"} -->
	<div class="wp-block-woocommerce-product-collection coffee-collection coffee-collection--home">
		<!-- wp:woocommerce/product-template -->
			<!-- wp:woocommerce/product-image {"showSaleBadge":false,"imageSizing":"single","isDescendentOfQueryLoop":true,"className":"coffee-card__image"} /-->

			<!-- wp:group {"className":"coffee-card__body","layout":{"type":"default"}} -->
			<div class="wp-block-group coffee-card__body">
				<!-- wp:group {"className":"coffee-card__row","layout":{"type":"flex","flexWrap":"nowrap","justifyContent":"space-between","verticalAlignment":"bottom"}} -->
				<div class="wp-block-group coffee-card__row">
					<!-- wp:post-title {"level":3,"isLink":true,"fontSize":"large","className":"coffee-card__title","__woocommerceNamespace":"woocommerce/product-collection/product-title"} /-->

					<!-- wp:woocommerce/product-price {"isDescendentOfQueryLoop":true,"className":"coffee-card__price"} /-->
				</div>
				<!-- /wp:group -->

				<!-- wp:woocommerce/product-summary {"isDescendentOfQueryLoop":true,"className":"coffee-card__notes"} /-->
			</div>
			<!-- /wp:group -->
		<!-- /wp:woocommerce/product-template -->
	</div>
	<!-- /wp:woocommerce/product-collection -->

	<!-- wp:paragraph {"className":"coffee-more-link"} -->
	<p class="coffee-more-link"><a href="<?php echo esc_url( $coffee_shop_shop ); ?>"><?php esc_html_e( 'Shop all coffee →', 'coffee-shop' ); ?></a></p>
	<!-- /wp:paragraph -->
</section>
<!-- /wp:group -->
