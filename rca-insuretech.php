<?php
/**
 * Plugin Name: RCA InsureTech Forminator
 * Version: 1.0.0
 * Description: Multi-step RCA form with offers, payment, policies.
 * Author: Your Name
 * Requires: Forminator
 * Text Domain: rca-insuretech
 */

// Prevent direct access
if (!defined('ABSPATH')) exit;

// Define constants
define('RCA_VERSION', '1.0.0');
define('RCA_PATH', plugin_dir_path(__FILE__));
define('RCA_URL', plugin_dir_url(__FILE__));

// Activation hook
register_activation_hook(__FILE__, 'rca_activate');
function rca_activate() {
    // Create Forminator form (auto)
    rca_create_forminator_form();
}

// Load files
require_once RCA_PATH . 'includes/settings.php';
require_once RCA_PATH . 'includes/api.php';
require_once RCA_PATH . 'includes/form.php';
require_once RCA_PATH . 'includes/payment.php';
require_once RCA_PATH . 'includes/email.php';

// Shortcode
add_shortcode('rca_insuretech_form', 'rca_render_form');

// Enqueue assets
add_action('wp_enqueue_scripts', 'rca_assets');
function rca_assets() {
    // Only load on RCA form page
    if (!is_page('rca-offerte')) {
        return;
    }

    // 1. Enqueue CSS
    wp_enqueue_style(
        'rca-style',
        RCA_URL . 'assets/style.css',
        [],
        RCA_VERSION
    );

    // 2. Enqueue JS (depends on jQuery)
    wp_enqueue_script(
        'rca-script',
        RCA_URL . 'assets/script.js',
        ['jquery'],
        RCA_VERSION,
        true
    );

    // 3. Pass PHP data to JS
    wp_localize_script('rca-script', 'rca_ajax', [
        'ajaxurl'      => admin_url('admin-ajax.php'),
        'nonce'        => wp_create_nonce('rca_nonce'),
        'privacy_url'  => get_privacy_policy_url(),
        'terms_url'    => get_permalink(get_page_by_path('terms-rca')),
        'home_url'     => home_url('/'),
        'loading'      => 'Se încarcă...'
    ]);
}

// AJAX handlers (secure backend calls)
add_action('wp_ajax_rca_api_call', 'rca_handle_api');
add_action('wp_ajax_nopriv_rca_api_call', 'rca_handle_api');  // Public