<?php
/**
 * Plugin Name:       SmartVitrines
 * Plugin URI:        https://analytics.agti.eng.br
 * Description:       AGTI Analytics behavioral recommendations — SDK, conversion, shelves, and order endpoint.
 * Version:           2.0.3
 * Requires at least: 6.7
 * Requires PHP:      8.2
 * Requires Plugins:  woocommerce
 * Author:            AGTI
 * Author URI:        https://agti.eng.br
 * Text Domain:       smartvitrines
 * WC requires at least: 9.6.2
 * WC tested up to:   10.9
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package SmartVitrines
 */

/* GPL-2.0-or-later. SmartVitrines is distributed without any warranty. */

defined('ABSPATH') || exit;

define('SMARTVITRINES_VERSION', '2.0.3');
define('SMARTVITRINES_FILE', __FILE__);
define('SMARTVITRINES_PATH', plugin_dir_path(__FILE__));
define('SMARTVITRINES_URL', plugin_dir_url(__FILE__));

require_once SMARTVITRINES_PATH . 'includes/class-smartvitrines-sku-resolver.php';
require_once SMARTVITRINES_PATH . 'includes/class-smartvitrines-api-client.php';
require_once SMARTVITRINES_PATH . 'includes/class-smartvitrines-order-exporter.php';
require_once SMARTVITRINES_PATH . 'includes/class-smartvitrines-settings.php';
require_once SMARTVITRINES_PATH . 'includes/class-smartvitrines-rest-order.php';
require_once SMARTVITRINES_PATH . 'includes/class-smartvitrines-tracking.php';
require_once SMARTVITRINES_PATH . 'includes/class-smartvitrines-add-to-cart.php';
require_once SMARTVITRINES_PATH . 'includes/class-smartvitrines-recommendations.php';
require_once SMARTVITRINES_PATH . 'includes/class-smartvitrines-plugin.php';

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
    // Translations for the "smartvitrines" text domain are auto-loaded on WordPress.org.

    if (!class_exists('WooCommerce')) {
        add_action('admin_notices', static function (): void {
            echo '<div class="notice notice-error"><p>' . esc_html__('SmartVitrines requires WooCommerce to be active.', 'smartvitrines') . '</p></div>';
        });
        return;
    }
    SmartVitrines_Plugin::instance()->init();
});
