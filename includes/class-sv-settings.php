<?php
defined('ABSPATH') || exit;

/**
 * Página de configuração no wp-admin (Settings API).
 */
final class SV_Settings
{
    public const OPT_PUBLIC_KEY = 'smartvitrines_public_key';
    public const OPT_SECRET_KEY = 'smartvitrines_secret_key';
    public const OPT_API_URL = 'smartvitrines_api_url';
    public const OPT_SKU_FIELD = 'smartvitrines_sku_field';
    public const OPT_PDP_LIMIT = 'smartvitrines_pdp_limit';
    public const OPT_CART_LIMIT = 'smartvitrines_cart_limit';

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
        add_action('admin_menu', [$this, 'add_menu']);
        add_action('admin_init', [$this, 'register_settings']);
    }

    public function add_menu(): void
    {
        add_submenu_page(
            'woocommerce',
            __('SmartVitrines', 'smartvitrines'),
            __('SmartVitrines', 'smartvitrines'),
            'manage_woocommerce',
            'smartvitrines',
            [$this, 'render_page']
        );
    }

    public function register_settings(): void
    {
        register_setting('smartvitrines', self::OPT_PUBLIC_KEY, ['type' => 'string', 'sanitize_callback' => 'sanitize_text_field']);
        register_setting('smartvitrines', self::OPT_SECRET_KEY, ['type' => 'string', 'sanitize_callback' => 'sanitize_text_field']);
        register_setting('smartvitrines', self::OPT_API_URL, [
            'type' => 'string',
            'sanitize_callback' => static function ($v) {
                return rtrim(esc_url_raw((string) $v), '/');
            },
        ]);
        register_setting('smartvitrines', self::OPT_SKU_FIELD, [
            'type' => 'string',
            'sanitize_callback' => static function ($v) {
                $v = (string) $v;
                return in_array($v, ['sku', 'id', 'global_unique_id'], true) ? $v : 'sku';
            },
        ]);
        register_setting('smartvitrines', self::OPT_PDP_LIMIT, [
            'type' => 'integer',
            'sanitize_callback' => static function ($v) {
                return max(1, min(100, (int) $v));
            },
            'default' => 4,
        ]);
        register_setting('smartvitrines', self::OPT_CART_LIMIT, [
            'type' => 'integer',
            'sanitize_callback' => static function ($v) {
                return max(1, min(100, (int) $v));
            },
            'default' => 4,
        ]);
    }

    public function render_page(): void
    {
        if (!current_user_can('manage_woocommerce')) {
            return;
        }
        $feed_hint = home_url('/?aggoogleshopping_feed=1');
        ?>
        <div class="wrap">
            <h1><?php echo esc_html__('SmartVitrines', 'smartvitrines'); ?></h1>
            <p><?php echo esc_html__('Integração AGTI Analytics. Catálogo: use o plugin aggoogleshopping para o feed XML.', 'smartvitrines'); ?></p>
            <form method="post" action="options.php">
                <?php settings_fields('smartvitrines'); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="<?php echo esc_attr(self::OPT_PUBLIC_KEY); ?>"><?php esc_html_e('Public Key', 'smartvitrines'); ?></label></th>
                        <td><input name="<?php echo esc_attr(self::OPT_PUBLIC_KEY); ?>" id="<?php echo esc_attr(self::OPT_PUBLIC_KEY); ?>" type="text" class="regular-text" value="<?php echo esc_attr((string) get_option(self::OPT_PUBLIC_KEY, '')); ?>" /></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="<?php echo esc_attr(self::OPT_SECRET_KEY); ?>"><?php esc_html_e('Secret Key', 'smartvitrines'); ?></label></th>
                        <td><input name="<?php echo esc_attr(self::OPT_SECRET_KEY); ?>" id="<?php echo esc_attr(self::OPT_SECRET_KEY); ?>" type="password" class="regular-text" value="<?php echo esc_attr((string) get_option(self::OPT_SECRET_KEY, '')); ?>" autocomplete="off" /></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="<?php echo esc_attr(self::OPT_API_URL); ?>"><?php esc_html_e('API URL', 'smartvitrines'); ?></label></th>
                        <td>
                            <input name="<?php echo esc_attr(self::OPT_API_URL); ?>" id="<?php echo esc_attr(self::OPT_API_URL); ?>" type="url" class="regular-text" value="<?php echo esc_attr((string) get_option(self::OPT_API_URL, '')); ?>" placeholder="https://api.analytics.agti.eng.br" />
                            <p class="description"><?php esc_html_e('Deixe vazio em produção. Em Docker WSL use uma URL alcançável pelo PHP da loja (ex.: http://host.docker.internal:18080).', 'smartvitrines'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="<?php echo esc_attr(self::OPT_SKU_FIELD); ?>"><?php esc_html_e('Identificador do produto', 'smartvitrines'); ?></label></th>
                        <td>
                            <select name="<?php echo esc_attr(self::OPT_SKU_FIELD); ?>" id="<?php echo esc_attr(self::OPT_SKU_FIELD); ?>">
                                <?php
                                $current = SV_Plugin::get_sku_field();
                                foreach (['sku' => 'SKU', 'id' => 'ID do produto', 'global_unique_id' => 'GTIN (global unique ID)'] as $val => $label) {
                                    printf('<option value="%s"%s>%s</option>', esc_attr($val), selected($current, $val, false), esc_html($label));
                                }
                                ?>
                            </select>
                            <p class="description"><?php esc_html_e('Deve coincidir com g:id do feed (plugin aggoogleshopping) e com o sku_field do tenant.', 'smartvitrines'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="<?php echo esc_attr(self::OPT_PDP_LIMIT); ?>"><?php esc_html_e('Limite na página do produto', 'smartvitrines'); ?></label></th>
                        <td><input name="<?php echo esc_attr(self::OPT_PDP_LIMIT); ?>" id="<?php echo esc_attr(self::OPT_PDP_LIMIT); ?>" type="number" min="1" max="100" value="<?php echo esc_attr((string) (int) get_option(self::OPT_PDP_LIMIT, 4)); ?>" /></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="<?php echo esc_attr(self::OPT_CART_LIMIT); ?>"><?php esc_html_e('Limite no carrinho', 'smartvitrines'); ?></label></th>
                        <td><input name="<?php echo esc_attr(self::OPT_CART_LIMIT); ?>" id="<?php echo esc_attr(self::OPT_CART_LIMIT); ?>" type="number" min="1" max="100" value="<?php echo esc_attr((string) (int) get_option(self::OPT_CART_LIMIT, 4)); ?>" /></td>
                    </tr>
                </table>
                <?php submit_button(__('Salvar alterações', 'smartvitrines')); ?>
            </form>
            <hr />
            <h2><?php esc_html_e('Feed XML (módulo aparte)', 'smartvitrines'); ?></h2>
            <p><?php esc_html_e('Instale o plugin aggoogleshopping e cole a URL do feed no Dashboard AGTI Analytics.', 'smartvitrines'); ?></p>
            <p><code><?php echo esc_html($feed_hint); ?></code></p>
        </div>
        <?php
    }
}
