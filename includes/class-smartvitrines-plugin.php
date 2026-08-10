<?php
defined('ABSPATH') || exit;

/**
 * Orquestra hooks e componentes do plugin SmartVitrines.
 */
final class SmartVitrines_Plugin
{
    /** @var self|null */
    private static $instance = null;

    /** @var string|null pageview_id gerado uma vez por render (SSR). */
    private static $request_pageview_id = null;

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function init(): void
    {
        SmartVitrines_Settings::instance()->init();
        SmartVitrines_Rest_Order::instance()->init();
        SmartVitrines_Tracking::instance()->init();
        SmartVitrines_Add_To_Cart::instance()->init();
        SmartVitrines_Recommendations::instance()->init();
    }

    /**
     * URL base da API (override de BO ou produção).
     */
    public static function get_api_base_url(): string
    {
        $override = rtrim((string) get_option(SmartVitrines_Settings::OPT_API_URL, ''), '/');
        if ($override !== '') {
            return $override;
        }
        return 'https://api.analytics.agti.eng.br';
    }

    public static function get_public_key(): string
    {
        return trim((string) get_option(SmartVitrines_Settings::OPT_PUBLIC_KEY, ''));
    }

    public static function get_secret_key(): string
    {
        return trim((string) get_option(SmartVitrines_Settings::OPT_SECRET_KEY, ''));
    }

    public static function get_sku_field(): string
    {
        $field = (string) get_option(SmartVitrines_Settings::OPT_SKU_FIELD, 'sku');
        return in_array($field, ['sku', 'id', 'global_unique_id'], true) ? $field : 'sku';
    }

    /**
     * pageview_id gerado uma vez por render (SSR): partilhado pelo SDK init e pelas
     * recomendações server-side, garantindo que serve e interações da mesma página
     * compartilhem o mesmo ID.
     */
    public static function get_request_pageview_id(): string
    {
        if (self::$request_pageview_id === null) {
            self::$request_pageview_id = self::generate_uuid_v4();
        }
        return self::$request_pageview_id;
    }

    public static function generate_uuid_v4(): string
    {
        try {
            $bytes = random_bytes(16);
        } catch (\Exception $e) {
            $bytes = pack('N4', wp_rand(), wp_rand(), wp_rand(), wp_rand());
        }
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
