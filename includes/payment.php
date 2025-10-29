// payment.php
function rca_create_payment($offerId) {
    $res = rca_api_request(rca_get_api_base() . 'online/offers/payment', [
        'offerId' => $offerId,
        'redirectURL' => home_url('/rca-callback/?offer=' . $offerId)
    ]);
    wp_redirect($res);  // Payment URL
}

// Callback page: Check status, create policy, email
add_action('init', function() {
    if (isset($_GET['offer'])) {
        $status = rca_api_request(..., ['offerIds' => [$_GET['offer']]]);
        if ($status['success']) {
            $policy = rca_create_policy($_GET['offer']);
            rca_email_policy($policy);
        }
    }
});