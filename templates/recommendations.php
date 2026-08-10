<?php
defined('ABSPATH') || exit;
/**
 * Vitrine no markup nativo do loop WooCommerce (mesmo content-product.php
 * usado em "Related products" / listagens da loja).
 *
 * @var string            $title
 * @var list<\WC_Product> $products
 */
if ($products === []) {
    return;
}

// Mesmas colunas da listagem/relacionados da loja (não forçar pela qtd. de itens).
$smartvitrines_columns = (int) wc_get_default_products_per_row();
if ($smartvitrines_columns < 1) {
    $smartvitrines_columns = 4;
}
wc_set_loop_prop('name', 'smartvitrines');
wc_set_loop_prop('columns', $smartvitrines_columns);

$smartvitrines_sku_field = SmartVitrines_Plugin::get_sku_field();
$smartvitrines_inject_sku = static function () use ($smartvitrines_sku_field): void {
    global $product;
    if (!$product instanceof \WC_Product) {
        return;
    }
    $smartvitrines_sku = SmartVitrines_Sku_Resolver::from_product($product, $smartvitrines_sku_field);
    if ($smartvitrines_sku === '') {
        return;
    }
    echo '<span class="smartvitrines-sku" hidden data-sv-sku="' . esc_attr($smartvitrines_sku) . '"></span>';
};
add_action('woocommerce_before_shop_loop_item', $smartvitrines_inject_sku, 1);
?>
<section class="related products smartvitrines-recommendations">
  <h2><?php echo esc_html($title); ?></h2>
  <?php woocommerce_product_loop_start(); ?>
    <?php foreach ($products as $smartvitrines_product) :
        $smartvitrines_post_object = get_post($smartvitrines_product->get_id());
        if (!$smartvitrines_post_object) {
            continue;
        }
        setup_postdata($GLOBALS['post'] = $smartvitrines_post_object); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
        wc_get_template_part('content', 'product');
    endforeach; ?>
  <?php woocommerce_product_loop_end(); ?>
</section>
<?php
remove_action('woocommerce_before_shop_loop_item', $smartvitrines_inject_sku, 1);
wp_reset_postdata();
