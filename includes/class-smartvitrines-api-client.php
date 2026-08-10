<?php
defined('ABSPATH') || exit;

/**
 * Cliente HTTP para recomendações e eventos add-to-cart na API SmartVitrines.
 */
final class SmartVitrines_Api_Client
{
    /** @var string */
    private $api_base_url;

    public function __construct(string $api_base_url)
    {
        $this->api_base_url = rtrim($api_base_url, '/');
    }

    /**
     * @return list<string>
     */
    public function get_recommendations(string $public_key, string $sku, int $limit, ?string $session_id = null, ?string $pageview_id = null): array
    {
        if ($public_key === '' || $limit < 1) {
            return [];
        }
        $query = [
            'public_key' => $public_key,
            'limit' => $limit,
        ];
        if ($sku !== '') {
            $query['sku'] = $sku;
        }
        if ($session_id !== null && $session_id !== '') {
            $query['session_id'] = $session_id;
        }
        // pageview_id habilita a gravação do serve por pageview (Conversão Gerada).
        if ($pageview_id !== null && $pageview_id !== '') {
            $query['pageview_id'] = $pageview_id;
        }
        $url = $this->api_base_url . '/v1/recommendations?' . http_build_query($query);
        $response = wp_remote_get($url, [
            'timeout' => 5,
            'headers' => ['Accept' => 'application/json'],
        ]);
        if (is_wp_error($response) || (int) wp_remote_retrieve_response_code($response) !== 200) {
            return [];
        }
        $decoded = json_decode((string) wp_remote_retrieve_body($response), true);
        if (!is_array($decoded) || !isset($decoded['skus']) || !is_array($decoded['skus'])) {
            return [];
        }
        $skus = [];
        foreach ($decoded['skus'] as $item) {
            $value = trim((string) $item);
            if ($value !== '') {
                $skus[] = $value;
            }
        }
        return $skus;
    }

    public function post_add_to_cart(string $public_key, string $session_id, string $pageview_id, string $sku, ?string $visitor_uid = null): bool
    {
        $payload = [
            'public_key' => $public_key,
            'session_id' => $session_id,
            'pageview_id' => $pageview_id,
            'sku' => $sku,
        ];
        if ($visitor_uid !== null && $visitor_uid !== '') {
            $payload['visitor_uid'] = $visitor_uid;
        }
        $response = wp_remote_post($this->api_base_url . '/v1/events/add-to-cart', [
            'timeout' => 5,
            'headers' => [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ],
            'body' => wp_json_encode($payload),
        ]);
        if (is_wp_error($response)) {
            return false;
        }
        return (int) wp_remote_retrieve_response_code($response) === 202;
    }
}
