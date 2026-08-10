<?php
defined('ABSPATH') || exit;

/**
 * Vitrines server-side na PDP e no carrinho (+ shortcode / Cart Block).
 */
final class SmartVitrines_Recommendations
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

    /** Evita render duplicado entre hook clássico e template em blocos. */
    private bool $pdp_rendered = false;

    /** Evita render duplicado no carrinho (hook + Cart Block). */
    private bool $cart_rendered = false;

    public function init(): void
    {
        add_action('woocommerce_after_single_product_summary', [$this, 'render_pdp'], 25);
        add_action('woocommerce_after_cart_table', [$this, 'render_cart'], 10);
        add_shortcode('smartvitrines_recommendations', [$this, 'shortcode_pdp']);
        add_shortcode('smartvitrines_cart', [$this, 'shortcode_cart']);
        add_filter('render_block', [$this, 'inject_after_cart_block'], 10, 2);
        // Temas block (TT4/TT5): o template blockified não dispara woocommerce_after_single_product_summary.
        add_filter('render_block', [$this, 'inject_after_product_block'], 10, 2);
    }

    public function render_pdp(): void
    {
        if ($this->pdp_rendered || !is_product()) {
            return;
        }
        global $product;
        if (!$product instanceof \WC_Product) {
            return;
        }
        $sku = SmartVitrines_Sku_Resolver::from_product($product, SmartVitrines_Plugin::get_sku_field());
        $limit = (int) get_option(SmartVitrines_Settings::OPT_PDP_LIMIT, 4);
        $this->pdp_rendered = true;
        $this->output_shelf(
            __('You may also be interested in:', 'smartvitrines'),
            $sku,
            $limit,
            []
        );
    }

    public function render_cart(): void
    {
        if ($this->cart_rendered) {
            return;
        }
        $this->cart_rendered = true;
        $this->output_cart_shelf();
    }

    /**
     * @param array<string, string> $atts
     */
    public function shortcode_pdp($atts = []): string
    {
        ob_start();
        $this->render_pdp();
        return (string) ob_get_clean();
    }

    /**
     * @param array<string, string> $atts
     */
    public function shortcode_cart($atts = []): string
    {
        ob_start();
        $this->output_cart_shelf();
        return (string) ob_get_clean();
    }

    /**
     * @param string               $content
     * @param array<string, mixed> $block
     */
    public function inject_after_cart_block($content, $block): string
    {
        if (!is_array($block) || ($block['blockName'] ?? '') !== 'woocommerce/cart') {
            return $content;
        }
        if ($this->cart_rendered) {
            return $content;
        }
        // Temas com Cart Block não disparam woocommerce_after_cart_table.
        ob_start();
        $this->render_cart();
        return $content . (string) ob_get_clean();
    }

    /**
     * Injeta a vitrine PDP após blocos do template blockified (ou após o legacy-template wrapper).
     *
     * @param string               $content
     * @param array<string, mixed> $block
     */
    public function inject_after_product_block($content, $block): string
    {
        if ($this->pdp_rendered || !is_product() || !is_array($block)) {
            return $content;
        }
        $name = (string) ($block['blockName'] ?? '');
        // Preferir o fim do resumo (product-details / related); fallback: legacy-template single-product.
        $anchors = [
            'woocommerce/product-details',
            'woocommerce/related-products',
            'woocommerce/legacy-template',
        ];
        if (!in_array($name, $anchors, true)) {
            return $content;
        }
        if ($name === 'woocommerce/legacy-template') {
            $template = (string) (($block['attrs']['template'] ?? ''));
            if ($template !== '' && $template !== 'single-product') {
                return $content;
            }
        }
        ob_start();
        $this->render_pdp();
        return $content . (string) ob_get_clean();
    }

    private function output_cart_shelf(): void
    {
        if (!function_exists('WC') || !WC()->cart) {
            return;
        }
        $sku_field = SmartVitrines_Plugin::get_sku_field();
        $skus = [];
        $exclude = [];
        foreach (WC()->cart->get_cart() as $row) {
            $product = $row['data'] ?? null;
            if (!$product instanceof \WC_Product) {
                continue;
            }
            $sku = SmartVitrines_Sku_Resolver::from_product($product, $sku_field);
            if ($sku === '') {
                continue;
            }
            $skus[] = $sku;
            $exclude[$sku] = true;
        }
        if ($skus === []) {
            return;
        }
        $limit = (int) get_option(SmartVitrines_Settings::OPT_CART_LIMIT, 4);
        $this->output_shelf(
            __('Complete your purchase with:', 'smartvitrines'),
            implode(',', array_unique($skus)),
            $limit,
            array_keys($exclude)
        );
    }

    /**
     * @param list<string> $exclude_skus
     */
    private function output_shelf(string $title, string $sku_csv, int $limit, array $exclude_skus): void
    {
        $public_key = SmartVitrines_Plugin::get_public_key();
        if ($public_key === '' || $sku_csv === '' || $limit < 1) {
            return;
        }
        $session_id = isset($_COOKIE['sv_session_id']) ? sanitize_text_field(wp_unslash((string) $_COOKIE['sv_session_id'])) : null;
        $pageview_id = SmartVitrines_Plugin::get_request_pageview_id();
        $client = new SmartVitrines_Api_Client(SmartVitrines_Plugin::get_api_base_url());
        $rec_skus = $client->get_recommendations($public_key, $sku_csv, $limit, $session_id, $pageview_id);
        if ($rec_skus === []) {
            return;
        }
        $exclude = array_fill_keys($exclude_skus, true);
        $sku_field = SmartVitrines_Plugin::get_sku_field();
        $products = [];
        foreach ($rec_skus as $rec_sku) {
            if (isset($exclude[$rec_sku])) {
                continue;
            }
            $product = $this->find_product_by_sku_field($rec_sku, $sku_field);
            if ($product && $product->is_purchasable() && $product->is_visible()) {
                $products[] = $product;
            }
            if (count($products) >= $limit) {
                break;
            }
        }
        if ($products === []) {
            return;
        }
        include SMARTVITRINES_PATH . 'templates/recommendations.php';
    }

    private function find_product_by_sku_field(string $value, string $sku_field): ?\WC_Product
    {
        if ($sku_field === 'id') {
            $product = wc_get_product((int) $value);
            return $product instanceof \WC_Product ? $product : null;
        }
        if ($sku_field === 'global_unique_id') {
            $ids = wc_get_products([
                'limit' => 1,
                'return' => 'ids',
                'global_unique_id' => $value,
            ]);
            if ($ids === []) {
                return null;
            }
            $product = wc_get_product((int) $ids[0]);
            return $product instanceof \WC_Product ? $product : null;
        }
        $id = wc_get_product_id_by_sku($value);
        if (!$id) {
            return null;
        }
        $product = wc_get_product($id);
        return $product instanceof \WC_Product ? $product : null;
    }
}
