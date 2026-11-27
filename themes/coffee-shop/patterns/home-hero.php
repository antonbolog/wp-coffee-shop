<?php
/**
 * Title: Home hero
 * Slug: coffee-shop/home-hero
 * Categories: banner
 * Description: Headline, intro, and Shop button beside an editable cover image. Without an image the cover shows a warm panel.
 *
 * @package coffee-shop
 */

$coffee_shop_shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
?>
<!-- wp:group {"tagName":"section","align":"full","className":"coffee-hero","layout":{"type":"default"}} -->
<section class="wp-block-group alignfull coffee-hero">
	<!-- wp:group {"className":"coffee-hero__text","layout":{"type":"default"}} -->
	<div class="wp-block-group coffee-hero__text">
		<!-- wp:paragraph {"className":"coffee-eyebrow"} -->
		<p class="coffee-eyebrow"><?php esc_html_e( 'Specialty coffee · Kyiv', 'coffee-shop' ); ?></p>
		<!-- /wp:paragraph -->

		<!-- wp:heading {"level":1,"fontSize":"xx-large"} -->
		<h1 class="wp-block-heading has-xx-large-font-size"><?php esc_html_e( 'Specialty coffee for everyday brewing.', 'coffee-shop' ); ?></h1>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"className":"coffee-lede"} -->
		<p class="coffee-lede"><?php esc_html_e( 'Three coffees: two single origins and a house espresso blend.', 'coffee-shop' ); ?></p>
		<!-- /wp:paragraph -->

		<!-- wp:group {"className":"coffee-hero__actions","layout":{"type":"flex","flexWrap":"wrap"}} -->
		<div class="wp-block-group coffee-hero__actions">
			<!-- wp:buttons -->
			<div class="wp-block-buttons">
				<!-- wp:button -->
				<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $coffee_shop_shop ); ?>"><?php esc_html_e( 'Shop the coffees →', 'coffee-shop' ); ?></a></div>
				<!-- /wp:button -->
			</div>
			<!-- /wp:buttons -->

			<!-- wp:paragraph {"className":"coffee-hero__more"} -->
			<p class="coffee-hero__more"><a href="#the-coffees"><?php esc_html_e( 'See the three below', 'coffee-shop' ); ?></a></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->

	<!-- wp:cover {"dimRatio":0,"isUserOverlayColor":true,"minHeight":320,"minHeightUnit":"px","className":"coffee-hero__media","layout":{"type":"constrained"}} -->
	<div class="wp-block-cover coffee-hero__media" style="min-height:320px">
		<span aria-hidden="true" class="wp-block-cover__background has-background-dim-0 has-background-dim"></span>
		<div class="wp-block-cover__inner-container">
			<!-- wp:paragraph -->
			<p></p>
			<!-- /wp:paragraph -->
		</div>
	</div>
	<!-- /wp:cover -->
</section>
<!-- /wp:group -->
