<?php
function rca_handle_api() {
    // Security: Nonce + IP rate limit (transient)
    if (!wp_verify_nonce($_POST['nonce'], 'rca_nonce')) wp_die('Security fail');
    
    $action = sanitize_text_field($_POST['action_api']);
    $data = $_POST['data'] ?? [];
    
    // Rate limit
    $ip = $_SERVER['REMOTE_ADDR'];
    if (get_transient("rca_rate_{$ip}") > 10) wp_die('Too many requests');
    set_transient("rca_rate_{$ip}", 1, 60); // 1/min
    
    // Get settings
    $url = rca_get_api_base();
    $auth = get_option('rca_auth');
    $key = get_option('rca_key');
    
    $response = rca_api_request($url . $action, $data, $auth, $key);
    
    // GDPR: Log consent only
    if (isset($data['consent'])) error_log("GDPR Consent: IP {$ip}");
    
    wp_send_json($response);
}

function rca_get_api_base() {
    return trailingslashit(get_option('rca_api_url', 'https://insuretech-api/api/v1'));
}

function rca_api_request($endpoint, $body = [], $auth, $key) {
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $endpoint . (strpos($endpoint, '?') ? '&' : '?') . 'orderHash=' . ($_SESSION['rca_order_hash'] ?? ''),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => !empty($body),
        CURLOPT_POSTFIELDS => json_encode($body),
        CURLOPT_HTTPHEADER => [
            'Authorization: Basic ' . $auth,
            'Api_key: ' . $key,
            'Content-Type: application/json',
        ],
    ]);
    $res = json_decode(curl_exec($ch), true);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($http !== 200) return ['error' => 'API Error: ' . ($res['message'] ?? 'Unknown')];
    return $res;
}

// Helper wrappers (e.g., fetch countries)
function rca_fetch_countries() { return rca_api_request(rca_get_api_base() . 'online/address/utils/countries'); }
// Add all helpers: counties, cities, vehicles, products, etc.