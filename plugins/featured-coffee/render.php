<?php

defined( 'ABSPATH' ) || exit;

$coffee_products = array_filter(
	array_map( 'wc_get_product', wp_parse_id_list( $attributes['productIds'] ?? array() ) ),
	static fn ( $product ) => $product && $product->is_visible()
);

if ( empty( $coffee_products ) ) {
	return;
}


?>
<section <?php echo get_block_wrapper_attributes(); ?>>
	<h2><?php echo wp_kses( $attributes['heading'], array( 'strong' => array() ) ); ?></h2>

	<ul>
		<?php foreach ( $coffee_products as $product ) : ?>
			<li>
				<a href="<?php echo esc_url( $product->get_permalink() ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
				<?php if ( $attributes['showPrice'] ?? true ) : ?>
					<span> · <?php echo wp_kses_post( $product->get_price_html() ); ?></span>
				<?php endif; ?>
				<?php $stock_labels = wc_get_product_stock_status_options(); ?>
				<span> · <?php echo esc_html( $stock_labels[ $product->get_stock_status() ] ?? '' ); ?></span>
			</li>
		<?php endforeach; ?>
	</ul>
</section>
