<?php
defined('ABSPATH') || exit;
/**
 * Vitrine no markup nativo do loop WooCommerce (mesmo content-product.php
 * usado em "Related products" / listagens da loja).
 *
 * @var string           $title
 * @var list<\WC_Product> $products
 */
if ($products === []) {
    return;
}

// Mesmas colunas da listagem/relacionados da loja (não forçar pela qtd. de itens).
$columns = (int) wc_get_default_products_per_row();
if ($columns < 1) {
    $columns = 4;
}
wc_set_loop_prop('name', 'smartvitrines');
wc_set_loop_prop('columns', $columns);

$sku_field = SV_Plugin::get_sku_field();
$inject_sku = static function () use ($sku_field): void {
    global $product;
    if (!$product instanceof \WC_Product) {
        return;
    }
    $sku = SV_Sku_Resolver::from_product($product, $sku_field);
    if ($sku === '') {
        return;
    }
    echo '<span class="smartvitrines-sku" hidden data-sv-sku="' . esc_attr($sku) . '"></span>';
};
add_action('woocommerce_before_shop_loop_item', $inject_sku, 1);
?>
<section class="related products smartvitrines-recommendations">
  <h2><?php echo esc_html($title); ?></h2>
  <?php woocommerce_product_loop_start(); ?>
    <?php foreach ($products as $product) :
        $post_object = get_post($product->get_id());
        if (!$post_object) {
            continue;
        }
        setup_postdata($GLOBALS['post'] = $post_object); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
        wc_get_template_part('content', 'product');
    endforeach; ?>
  <?php woocommerce_product_loop_end(); ?>
</section>
<?php
remove_action('woocommerce_before_shop_loop_item', $inject_sku, 1);
wp_reset_postdata();
?>
<script>
(function () {
  document.querySelectorAll('.smartvitrines-recommendations .product a').forEach(function (el) {
    el.addEventListener('click', function () {
      var host = el.closest('.product');
      var skuEl = host && host.querySelector('[data-sv-sku]');
      var sku = skuEl ? skuEl.getAttribute('data-sv-sku') : '';
      if (window.SmartVitrines && SmartVitrines.trackClick && sku) {
        SmartVitrines.trackClick(sku);
      }
    });
  });
})();
</script>
