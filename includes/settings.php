<?php
add_action('admin_menu', 'rca_settings_menu');
function rca_settings_menu() {
    add_options_page('RCA InsureTech', 'RCA Settings', 'manage_options', 'rca-settings', 'rca_settings_page');
}

function rca_settings_page() {
    if (isset($_POST['submit'])) {
        update_option('rca_api_url', sanitize_text_field($_POST['api_url']));
        update_option('rca_auth', sanitize_text_field($_POST['auth']));
        update_option('rca_key', sanitize_text_field($_POST['key']));
        echo '<div class="notice notice-success"><p>Saved!</p></div>';
    }
    $url = get_option('rca_api_url', '');
    $auth = get_option('rca_auth', '');
    $key = get_option('rca_key', '');
    ?>
    <div class="wrap">
        <h1>RCA API Settings</h1>
        <form method="post">
            <table class="form-table">
                <tr><th>Backend URL</th><td><input type="url" name="api_url" value="<?php echo esc_attr($url); ?>" size="50" required></td></tr>
                <tr><th>Authorization (Base64)</th><td><input type="text" name="auth" value="<?php echo esc_attr($auth); ?>" size="50" required placeholder="aX3zeXJlZnVhbWU6VGVzdACyMzHq"></td></tr>
                <tr><th>API Key</th><td><input type="text" name="key" value="<?php echo esc_attr($key); ?>" size="50" required placeholder="c21f3970-b109-1235-z53c-b75deaa5c2e2"></td></tr>
            </table>
            <?php submit_button(); ?>
        </form>
        <p><strong>Test:</strong> Save > Visit /rca-offerte/ > Check console.</p>
    </div>
    <?php
}

// Auto-create Forminator form on activation
function rca_create_forminator_form() {
    // JS to create multi-step form in Forminator (hidden fields + custom HTML)
    // Form ID stored in option
    update_option('rca_forminator_form_id', 'auto_generated');
}