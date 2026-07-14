<?php
/**
 * Plugin Name:       SmartVitrines
 * Plugin URI:        https://analytics.agti.eng.br
 * Description:       AGTI Analytics behavioral recommendations — SDK, conversion, shelves, and order endpoint.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            AGTI
 * Author URI:        https://agti.eng.br
 * Text Domain:       smartvitrines
 * Domain Path:       /languages
 * WC requires at least: 8.0
 * WC tested up to:   9.9
 *
 * @package SmartVitrines
 */

defined('ABSPATH') || exit;

define('SMARTVITRINES_VERSION', '1.0.0');
define('SMARTVITRINES_FILE', __FILE__);
define('SMARTVITRINES_PATH', plugin_dir_path(__FILE__));
define('SMARTVITRINES_URL', plugin_dir_url(__FILE__));

require_once SMARTVITRINES_PATH . 'includes/class-sv-sku-resolver.php';
require_once SMARTVITRINES_PATH . 'includes/class-sv-api-client.php';
require_once SMARTVITRINES_PATH . 'includes/class-sv-order-exporter.php';
require_once SMARTVITRINES_PATH . 'includes/class-sv-settings.php';
require_once SMARTVITRINES_PATH . 'includes/class-sv-rest-order.php';
require_once SMARTVITRINES_PATH . 'includes/class-sv-tracking.php';
require_once SMARTVITRINES_PATH . 'includes/class-sv-add-to-cart.php';
require_once SMARTVITRINES_PATH . 'includes/class-sv-recommendations.php';
require_once SMARTVITRINES_PATH . 'includes/class-sv-plugin.php';

/**
 * Declara compatibilidade com High-Performance Order Storage (HPOS).
 */
add_action('before_woocommerce_init', static function (): void {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', SMARTVITRINES_FILE, true);
    }
});

/**
 * Bootstrap do plugin quando WooCommerce está ativo.
 */
add_action('plugins_loaded', static function (): void {
    load_plugin_textdomain(
        'smartvitrines',
        false,
        dirname(plugin_basename(SMARTVITRINES_FILE)) . '/languages'
    );

    if (!class_exists('WooCommerce')) {
        add_action('admin_notices', static function (): void {
            echo '<div class="notice notice-error"><p>' . esc_html__('SmartVitrines requires WooCommerce to be active.', 'smartvitrines') . '</p></div>';
        });
        return;
    }
    SV_Plugin::instance()->init();
});
