<?php
defined('ABSPATH') || exit;
/** @var string $title */
/** @var list<\WC_Product> $products */
?>
<section class="smartvitrines-recommendations" style="margin:2rem 0;">
  <h2 class="smartvitrines-recommendations__title"><?php echo esc_html($title); ?></h2>
  <ul class="products columns-4" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:1rem;list-style:none;padding:0;margin:1rem 0 0;">
    <?php foreach ($products as $product) :
        $link = get_permalink($product->get_id());
        $name = $product->get_name();
        $sku = SV_Sku_Resolver::from_product($product, SV_Plugin::get_sku_field());
        ?>
      <li class="product" data-sv-sku="<?php echo esc_attr($sku); ?>">
        <a href="<?php echo esc_url($link); ?>" class="woocommerce-LoopProduct-link smartvitrines-rec-link" data-sv-sku="<?php echo esc_attr($sku); ?>">
          <?php echo $product->get_image('woocommerce_thumbnail'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
          <h3 class="woocommerce-loop-product__title"><?php echo esc_html($name); ?></h3>
          <span class="price"><?php echo $product->get_price_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
</section>
<script>
document.querySelectorAll('.smartvitrines-rec-link').forEach(function (el) {
  el.addEventListener('click', function () {
    var sku = el.getAttribute('data-sv-sku');
    if (window.SmartVitrines && SmartVitrines.trackClick && sku) {
      SmartVitrines.trackClick(sku);
    }
  });
});
</script>
