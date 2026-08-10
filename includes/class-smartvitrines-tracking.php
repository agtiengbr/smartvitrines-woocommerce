<?php
defined('ABSPATH') || exit;

/**
 * Injeta SDK local, fallback de view na PDP e conversão na thank-you.
 */
final class SmartVitrines_Tracking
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
        $public_key = SmartVitrines_Plugin::get_public_key();
        if ($public_key === '') {
            return;
        }

        // Bundle locally (WordPress.org guideline: no third-party JS CDN for non-service assets).
        wp_enqueue_script(
            'smartvitrines-sdk',
            SMARTVITRINES_URL . 'assets/js/smartvitrines-sdk.js',
            [],
            SMARTVITRINES_VERSION,
            true
        );

        wp_add_inline_script(
            'smartvitrines-sdk',
            'window.SmartVitrines&&window.SmartVitrines.init(' . wp_json_encode([
                'publicKey' => $public_key,
                'apiBaseUrl' => SmartVitrines_Plugin::get_api_base_url(),
                'pageviewId' => SmartVitrines_Plugin::get_request_pageview_id(),
                'autoTrackPageView' => true,
            ]) . ');',
            'after'
        );

        wp_add_inline_script(
            'smartvitrines-sdk',
            "document.addEventListener('click',function(e){var a=e.target.closest('.smartvitrines-recommendations .product a'),p=a&&a.closest('.product'),s=p&&p.querySelector('[data-sv-sku]');if(s&&window.SmartVitrines){window.SmartVitrines.trackClick(s.getAttribute('data-sv-sku'));}});",
            'after'
        );
    }

    public function track_view_fallback(): void
    {
        if (!is_product() || SmartVitrines_Plugin::get_public_key() === '') {
            return;
        }
        global $product;
        if (!$product instanceof \WC_Product) {
            return;
        }
        $sku = SmartVitrines_Sku_Resolver::from_product($product, SmartVitrines_Plugin::get_sku_field());
        if ($sku === '') {
            return;
        }
        // Fallback quando o tema não emite JSON-LD Product utilizável pelo SDK.
        wp_add_inline_script(
            'smartvitrines-sdk',
            'window.SmartVitrines&&window.SmartVitrines.trackView(' . wp_json_encode($sku) . ');',
            'after'
        );
    }

    /**
     * @param int $order_id
     */
    public function track_conversion($order_id): void
    {
        $order_id = (int) $order_id;
        if ($order_id <= 0 || SmartVitrines_Plugin::get_public_key() === '') {
            return;
        }
        wp_add_inline_script(
            'smartvitrines-sdk',
            'window.SmartVitrines&&window.SmartVitrines.trackConversion(' . wp_json_encode((string) $order_id) . ');',
            'after'
        );
    }
}
