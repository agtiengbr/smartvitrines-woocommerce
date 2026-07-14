<?php
defined('ABSPATH') || exit;

/**
 * Injeta SDK, fallback de view na PDP e conversão na thank-you.
 */
final class SV_Tracking
{
    /** @var self|null */
    private static $instance = null;

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function init(): void
    {
        add_action('wp_enqueue_scripts', [$this, 'enqueue_sdk']);
        add_action('woocommerce_after_single_product', [$this, 'track_view_fallback'], 5);
        add_action('woocommerce_thankyou', [$this, 'track_conversion'], 20);
    }

    public function enqueue_sdk(): void
    {
        $public_key = SV_Plugin::get_public_key();
        if ($public_key === '') {
            return;
        }
        $script_url = SV_Plugin::get_sdk_script_url();
        wp_enqueue_script('smartvitrines-sdk', $script_url, [], SMARTVITRINES_VERSION, true);
        wp_add_inline_script(
            'smartvitrines-sdk',
            'window.SmartVitrines&&SmartVitrines.init(' . wp_json_encode($public_key) . ');',
            'after'
        );
    }

    public function track_view_fallback(): void
    {
        if (!is_product() || SV_Plugin::get_public_key() === '') {
            return;
        }
        global $product;
        if (!$product instanceof \WC_Product) {
            return;
        }
        $sku = SV_Sku_Resolver::from_product($product, SV_Plugin::get_sku_field());
        if ($sku === '') {
            return;
        }
        // Fallback quando o tema não emite JSON-LD Product utilizável pelo SDK.
        echo '<script>document.addEventListener("DOMContentLoaded",function(){if(window.SmartVitrines&&SmartVitrines.trackView){SmartVitrines.trackView(' . wp_json_encode($sku) . ');}});</script>';
    }

    /**
     * @param int $order_id
     */
    public function track_conversion($order_id): void
    {
        $order_id = (int) $order_id;
        if ($order_id <= 0 || SV_Plugin::get_public_key() === '') {
            return;
        }
        echo '<script>document.addEventListener("DOMContentLoaded",function(){if(window.SmartVitrines&&SmartVitrines.trackConversion){SmartVitrines.trackConversion(' . wp_json_encode((string) $order_id) . ');}});</script>';
    }
}
