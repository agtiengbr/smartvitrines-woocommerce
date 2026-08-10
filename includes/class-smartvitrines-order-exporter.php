<?php
defined('ABSPATH') || exit;

/**
 * Exporta pedido WooCommerce no contrato JSON do worker SmartVitrines (HPOS-safe).
 */
final class SmartVitrines_Order_Exporter
{
    /** @var string */
    private $sku_field;

    public function __construct(string $sku_field = 'sku')
    {
        $this->sku_field = $sku_field;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function export(int $order_id): ?array
    {
        $order = wc_get_order($order_id);
        if (!$order instanceof \WC_Order) {
            return null;
        }

        $items = [];
        foreach ($order->get_items() as $item) {
            if (!$item instanceof \WC_Order_Item_Product) {
                continue;
            }
            $product = $item->get_product();
            if (!$product) {
                continue;
            }
            $sku = SmartVitrines_Sku_Resolver::from_product($product, $this->sku_field);
            if ($sku === '') {
                continue;
            }
            $qty = (int) $item->get_quantity();
            if ($qty <= 0) {
                continue;
            }
            $line_total = (float) $item->get_total();
            $unit = $qty > 0 ? $line_total / $qty : 0.0;
            $items[] = [
                'sku' => $sku,
                'unit_price' => round($unit, 4),
                'quantity' => $qty,
            ];
        }

        if ($items === []) {
            return null;
        }

        $currency = strtoupper((string) $order->get_currency());
        $shop_default = strtoupper((string) get_woocommerce_currency());
        $date = $order->get_date_created();
        $ordered_at = $date ? $date->date('c') : gmdate('c');

        return [
            'id_pedido' => (string) $order->get_id(),
            'data' => $ordered_at,
            'currency' => $currency !== '' ? $currency : 'BRL',
            'shop_default_currency' => $shop_default !== '' ? $shop_default : 'BRL',
            'conversion_rate_to_shop_default' => 1.0,
            'total' => (float) $order->get_total(),
            'items' => $items,
        ];
    }
}
