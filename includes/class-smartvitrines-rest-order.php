<?php
defined('ABSPATH') || exit;

/**
 * Rota REST autenticada com Bearer secret_key para o worker da API.
 */
final class SmartVitrines_Rest_Order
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
        add_action('rest_api_init', [$this, 'register_routes']);
    }

    public function register_routes(): void
    {
        register_rest_route('smartvitrines/v1', '/order/(?P<id>[\d]+)', [
            'methods' => 'GET',
            'callback' => [$this, 'handle'],
            'permission_callback' => [$this, 'authorize'],
            'args' => [
                'id' => [
                    'required' => true,
                    'validate_callback' => static function ($v) {
                        return is_numeric($v) && (int) $v > 0;
                    },
                ],
            ],
        ]);
    }

    /**
     * @param \WP_REST_Request $request
     */
    public function authorize($request): bool
    {
        $secret = SmartVitrines_Plugin::get_secret_key();
        if ($secret === '') {
            return false;
        }
        $header = (string) $request->get_header('authorization');
        if (preg_match('/^Bearer\s+(.+)$/i', $header, $m) !== 1) {
            return false;
        }
        return hash_equals($secret, trim($m[1]));
    }

    /**
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response|\WP_Error
     */
    public function handle($request)
    {
        $order_id = (int) $request['id'];
        $exporter = new SmartVitrines_Order_Exporter(SmartVitrines_Plugin::get_sku_field());
        $payload = $exporter->export($order_id);
        if ($payload === null) {
            return new \WP_Error('not_found', 'Order not found', ['status' => 404]);
        }
        return new \WP_REST_Response($payload, 200);
    }
}
