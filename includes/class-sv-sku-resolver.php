<?php
defined('ABSPATH') || exit;

/**
 * Resolve o identificador de produto/variação alinhado ao g:id do feed.
 */
final class SV_Sku_Resolver
{
    /**
     * @param \WC_Product $product
     */
    public static function from_product($product, string $sku_field = 'sku'): string
    {
        if (!$product instanceof \WC_Product) {
            return '';
        }
        switch ($sku_field) {
            case 'id':
                return (string) $product->get_id();
            case 'global_unique_id':
                $gtin = (string) $product->get_global_unique_id();
                return $gtin !== '' ? $gtin : '';
            case 'sku':
            default:
                $sku = trim((string) $product->get_sku());
                return $sku !== '' ? $sku : (string) $product->get_id();
        }
    }

    /**
     * @param int $product_id
     * @param int $variation_id
     */
    public static function from_ids(int $product_id, int $variation_id = 0, string $sku_field = 'sku'): string
    {
        $id = $variation_id > 0 ? $variation_id : $product_id;
        $product = wc_get_product($id);
        if (!$product) {
            return '';
        }
        return self::from_product($product, $sku_field);
    }
}
