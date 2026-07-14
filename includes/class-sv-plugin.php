<?php
defined('ABSPATH') || exit;

/**
 * Orquestra hooks e componentes do plugin SmartVitrines.
 */
final class SV_Plugin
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
        SV_Settings::instance()->init();
        SV_Rest_Order::instance()->init();
        SV_Tracking::instance()->init();
        SV_Add_To_Cart::instance()->init();
        SV_Recommendations::instance()->init();
    }

    /**
     * URL base da API (override de BO ou produção).
     */
    public static function get_api_base_url(): string
    {
        $override = rtrim((string) get_option(SV_Settings::OPT_API_URL, ''), '/');
        if ($override !== '') {
            return $override;
        }
        return 'https://api.analytics.agti.eng.br';
    }

    /**
     * URL do SDK no browser — se API URL usa host.docker.internal (PHP→host),
     * o front no host usa 127.0.0.1 na mesma porta.
     */
    public static function get_sdk_script_url(): string
    {
        $override = rtrim((string) get_option(SV_Settings::OPT_API_URL, ''), '/');
        if ($override !== '') {
            $browserBase = preg_replace('#^https?://host\.docker\.internal(:\d+)?#i', 'http://127.0.0.1$1', $override) ?: $override;
            return rtrim($browserBase, '/') . '/v1/sdk.min.js';
        }
        return 'https://analytics.agti.eng.br/v1/sdk.min.js';
    }

    public static function get_public_key(): string
    {
        return trim((string) get_option(SV_Settings::OPT_PUBLIC_KEY, ''));
    }

    public static function get_secret_key(): string
    {
        return trim((string) get_option(SV_Settings::OPT_SECRET_KEY, ''));
    }

    public static function get_sku_field(): string
    {
        $field = (string) get_option(SV_Settings::OPT_SKU_FIELD, 'sku');
        return in_array($field, ['sku', 'id', 'global_unique_id'], true) ? $field : 'sku';
    }
}
