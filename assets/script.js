jQuery(document).ready(function($) {
    let step = 1;
    // Next/Prev
    window.rca_next = function() {
        // Validate + AJAX to /wp-admin/admin-ajax.php?action=rca_api_call
        $.post(rca_ajax.ajaxurl, {
            action: 'rca_api_call',
            action_api: '/online/offers/rca/order/v2',  // Dynamic
            data: $('#rca-form').serializeArray(),
            nonce: rca_ajax.nonce
        }, function(res) {
            if (res.error) alert(res.error);
            else {
                step++;
                $('.step').removeClass('active').eq(step-1).addClass('active');
                $('.progress').css('width', step*20 + '%');
                sessionStorage.setItem('rca_order_hash', res.orderHash);
            }
        });
    };
    // VIN search, offers table render, payment redirect
});