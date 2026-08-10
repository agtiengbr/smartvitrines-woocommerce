<?php
defined('ABSPATH') || exit;

/**
 * Envia add-to-cart server-side usando cookies do SDK.
 */
final class SmartVitrines_Add_To_Cart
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
        add_action('woocommerce_add_to_cart', [$this, 'on_add_to_cart'], 20, 6);
    }

    /**
     * @param string $cart_item_key
     * @param int    $product_id
     * @param int    $quantity
     * @param int    $variation_id
     * @param array  $variation
     * @param array  $cart_item_data
     */
    public function on_add_to_cart($cart_item_key, $product_id, $quantity, $variation_id, $variation, $cart_item_data): void
    {
        $public_key = SmartVitrines_Plugin::get_public_key();
        if ($public_key === '') {
            return;
        }
        $session_id = isset($_COOKIE['sv_session_id']) ? sanitize_text_field(wp_unslash((string) $_COOKIE['sv_session_id'])) : '';
        if ($session_id === '') {
            return;
        }
        $sku = SmartVitrines_Sku_Resolver::from_ids((int) $product_id, (int) $variation_id, SmartVitrines_Plugin::get_sku_field());
        if ($sku === '') {
            return;
        }
        $visitor = isset($_COOKIE['sv_visitor_uid']) ? sanitize_text_field(wp_unslash((string) $_COOKIE['sv_visitor_uid'])) : null;
        // pageview_id da página atual (cookie escrito pelo SDK no init); sem ele, um novo por request.
        $pageview_id = isset($_COOKIE['sv_pageview_id']) ? sanitize_text_field(wp_unslash((string) $_COOKIE['sv_pageview_id'])) : '';
        if ($pageview_id === '') {
            $pageview_id = SmartVitrines_Plugin::generate_uuid_v4();
        }
        $client = new SmartVitrines_Api_Client(SmartVitrines_Plugin::get_api_base_url());
        $client->post_add_to_cart($public_key, $session_id, $pageview_id, $sku, $visitor);
    }
}
