<?php
/**
 * RCA InsureTech – API Handler
 * Handles every endpoint from the documentation.
 * All calls go through the WordPress backend → secure, GDPR-compliant.
 */

if (!defined('ABSPATH')) exit;

// ---------------------------------------------------------------------
// 1. MAIN AJAX HANDLER
// ---------------------------------------------------------------------
add_action('wp_ajax_rca_api_call', 'rca_handle_api_call');
add_action('wp_ajax_nopriv_rca_api_call', 'rca_handle_api_call');

function rca_handle_api_call() {
    // ----- SECURITY ----------------------------------------------------
    check_ajax_referer('rca_nonce', 'nonce');

    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $rate_key = "rca_rate_{$ip}";
    $calls = (int) get_transient($rate_key);
    if ($calls > 15) { // max 15 calls / minute
        wp_send_json_error(['message' => 'Prea multe cereri. Încercați din nou mai târziu.']);
    }
    set_transient($rate_key, $calls + 1, 60);

    // ----- INPUT -------------------------------------------------------
    $endpoint = sanitize_text_field($_POST['endpoint'] ?? '');
    $payload  = $_POST['payload'] ?? [];
    $order_hash = $_POST['order_hash'] ?? '';

    if (empty($endpoint)) {
        wp_send_json_error(['message' => 'Endpoint lipsă.']);
    }

    // ----- GDPR CONSENT ------------------------------------------------
    if (!empty($payload['gdpr_consent'])) {
        error_log("GDPR CONSENT | IP: {$ip} | Endpoint: {$endpoint}");
    }

    // ----- CALL API ----------------------------------------------------
    $result = rca_api_request($endpoint, $payload, $order_hash);

    // ----- RETURN ------------------------------------------------------
    if (isset($result['error'])) {
        wp_send_json_error($result);
    }
    wp_send_json_success($result);
}

// ---------------------------------------------------------------------
// 2. CORE cURL WRAPPER (adds auth, orderHash, error handling)
// ---------------------------------------------------------------------
function rca_api_request(string $endpoint, array $payload = [], string $order_hash = '') {
    $base   = trailingslashit(get_option('rca_api_url', 'https://insuretech-api/api/v1'));
    $auth   = get_option('rca_auth');      // Base64 "user:pass"
    $api_key = get_option('rca_key');      // UUID

    if (empty($auth) || empty($api_key)) {
        return ['error' => true, 'message' => 'Chei API lipsă.'];
    }

    $url = $base . ltrim($endpoint, '/');

    // Add orderHash for protected endpoints
    $protected = strpos($endpoint, 'ORDER HASH PROTECTED') !== false;
    if ($protected && $order_hash) {
        $url = add_query_arg('orderHash', $order_hash, $url);
    }

    $args = [
        'timeout'     => 30,
        'headers'     => [
            'Authorization' => 'Basic ' . $auth,
            'Api_key'       => $api_key,
            'Content-Type'  => 'application/json',
        ],
        'body'        => $payload ? wp_json_encode($payload) : null,
        'method'      => $payload ? 'POST' : 'GET',
    ];

    $response = wp_remote_request($url, $args);

    if (is_wp_error($response)) {
        return ['error' => true, 'message' => $response->get_error_message()];
    }

    $code = wp_remote_retrieve_response_code($response);
    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);

    if ($code !== 200) {
        $msg = $data['message'] ?? 'Eroare API';
        return ['error' => true, 'message' => $msg, 'code' => $code];
    }

    return $data; // success
}

// ---------------------------------------------------------------------
// 3. HELPER WRAPPERS – ONE FUNCTION PER ENDPOINT
// ---------------------------------------------------------------------

/* ---------- 1. Owner/User/Leasing ---------- */
function rca_get_leasing_companies() {
    return rca_api_request('online/offers/rca/companies/leasing');
}
function rca_get_company_types() {
    return rca_api_request('online/companytypes');
}
function rca_get_caen_codes() {
    return rca_api_request('online/caencodes');
}
function rca_get_company_by_cui($cui) {
    return rca_api_request("online/companies/utils/{$cui}");
}
function rca_get_id_types() {
    return rca_api_request('online/idtypes');
}

/* ---------- 2. Address ---------- */
function rca_get_countries() {
    return rca_api_request('online/address/utils/countries');
}
function rca_get_counties() {
    return rca_api_request('online/address/utils/counties');
}
function rca_get_cities($countyId) {
    return rca_api_request("online/address/utils/cities?countyId={$countyId}");
}
function rca_get_postalcodes($cityId, $streetName) {
    $street = urlencode($streetName);
    return rca_api_request("online/address/utils/postalCodes/find?streetName={$street}&cityId={$cityId}");
}
function rca_get_street_types() {
    return rca_api_request('online/address/utils/streetTypes');
}
function rca_get_floors() {
    return rca_api_request('online/address/utils/floors');
}

/* ---------- 3. Vehicle ---------- */
function rca_get_vehicle_categories() {
    return rca_api_request('online/vehicles/categories');
}
function rca_get_vehicle_subcategories($catId) {
    return rca_api_request("online/vehicles/categories/{$catId}/subcategories");
}
function rca_get_vehicle_makes() {
    return rca_api_request('online/vehicles/makes');
}
function rca_get_registration_types() {
    return rca_api_request('online/vehicles/registrationtypes');
}
function rca_get_activity_types() {
    return rca_api_request('online/vehicles/activitytypes');
}
function rca_get_fuel_types() {
    return rca_api_request('online/vehicles/fueltypes');
}
function rca_search_vehicle_by_vin($vin) {
    $vin = strtoupper(trim($vin));
    return rca_api_request("online/vehicles?VIN={$vin}");
}

/* ---------- 4. Product ---------- */
function rca_get_rca_products() {
    return rca_api_request('online/products/rca');
}
function rca_get_additional_products() {
    return rca_api_request('online/products/rca/additionals');
}

/* ---------- 5. Offer / Order ---------- */
function rca_create_order($payload) {
    return rca_api_request('online/offers/rca/order/v2', $payload);
}
function rca_get_order_details($orderId, $hash) {
    return rca_api_request("online/offers/rca/order/{$orderId}/details", [], $hash);
}
function rca_generate_rca_offers($payload, $hash) {
    return rca_api_request('online/offers/rca', $payload, $hash);
}
function rca_generate_additional_offers($payload, $hash) {
    return rca_api_request('online/offers/rca/additionals', $payload, $hash);
}
function rca_get_offer_document($offerId, $hash) {
    return rca_api_request("online/offers/{$offerId}/document", [], $hash);
}
function rca_get_policy_document($policyId, $hash) {
    return rca_api_request("online/policies/{$policyId}/document", [], $hash);
}
function rca_create_policy($payload, $hash) {
    return rca_api_request('online/policies/rca', $payload, $hash);
}
function rca_get_all_rca_offers($orderId, $hash) {
    return rca_api_request("online/offers/rca/order/{$orderId}", [], $hash);
}
function rca_get_single_offer($offerId, $hash) {
    return rca_api_request("online/offers/rca/{$offerId}/details", [], $hash);
}
function rca_get_baar_info($orderId, $hash) {
    return rca_api_request("online/offers/rca/order/{$orderId}/referenceTariff/v2", [], $hash);
}

/* ---------- 6. Payment ---------- */
function rca_create_payment_link($payload, $hash) {
    return rca_api_request('online/offers/payment', $payload, $hash);
}
function rca_create_loan_link($payload, $hash) {
    return rca_api_request('online/offers/rca/loan', $payload, $hash);
}
function rca_check_payment_status($payload, $hash) {
    return rca_api_request('online/offers/payment/check', $payload, $hash);
}

// ---------------------------------------------------------------------
// 4. SESSION / ORDER HASH (stored in PHP session)
// ---------------------------------------------------------------------
if (!session_id()) session_start();

function rca_set_order_hash($hash) {
    $_SESSION['rca_order_hash'] = $hash;
}
function rca_get_order_hash() {
    return $_SESSION['rca_order_hash'] ?? '';
}
function rca_clear_order() {
    unset($_SESSION['rca_order_hash']);
}