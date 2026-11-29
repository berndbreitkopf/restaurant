<?php
/**
 * Plugin Name: Café Melody – Anfragen
 * Description: Kontakt- und Reservierungsanfragen für die Café-Melody-Website.
 * Version: 0.1.1
 */
defined('ABSPATH') || exit;

add_action('init', function () {
    register_post_type('melody_request', [
        'label' => 'Café-Anfragen',
        'public' => false,
        'show_ui' => true,
        'supports' => ['title', 'editor'],
        'capability_type' => 'post',
        'map_meta_cap' => false,
        'capabilities' => array_fill_keys([
            'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts',
            'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts',
            'delete_published_posts', 'delete_others_posts', 'edit_private_posts',
            'edit_published_posts',
        ], 'manage_options') + ['create_posts' => 'do_not_allow'],
    ]);
});

add_action('rest_api_init', function () {
    foreach (['contact', 'reservations'] as $type) {
        register_rest_route('melody/v1', '/' . $type, [
            'methods' => WP_REST_Server::CREATABLE,
            'permission_callback' => '__return_true',
            'callback' => function (WP_REST_Request $request) use ($type) {
                return melody_receive_request($request, $type);
            },
        ]);
    }
});

function melody_receive_request(WP_REST_Request $request, $type) {
    if (!$request->is_json_content_type() || strlen($request->get_body()) > 12000) {
        return new WP_Error('invalid_request', 'Ungültiges Anfrageformat.', ['status' => 400]);
    }

    $fields = $type === 'contact'
        ? ['name' => 100, 'email' => 254, 'phone' => 50, 'subject' => 60, 'message' => 3000]
        : ['vorname' => 100, 'nachname' => 100, 'email' => 254, 'phone' => 50,
            'date' => 10, 'time' => 5, 'message' => 1000];
    $required = $type === 'contact'
        ? ['name', 'email', 'message']
        : ['vorname', 'nachname', 'email', 'phone', 'date', 'time'];
    $payload = $request->get_json_params();
    $values = [];
    foreach ($fields as $field => $limit) {
        $value = $payload[$field] ?? '';
        if (!is_string($value) || strlen($value) > $limit * 4) {
            return new WP_Error('invalid_fields', 'Bitte prüfen Sie Ihre Angaben.', ['status' => 422]);
        }
        $value = $field === 'message' ? sanitize_textarea_field($value) : sanitize_text_field($value);
        if ((in_array($field, $required, true) && $value === '') || preg_match_all('/./us', $value) > $limit) {
            return new WP_Error('invalid_fields', 'Bitte prüfen Sie Ihre Angaben.', ['status' => 422]);
        }
        $values[$field] = $value;
    }
    if (!is_email($values['email'])) {
        return new WP_Error('invalid_email', 'Bitte geben Sie eine gültige E-Mail-Adresse ein.', ['status' => 422]);
    }
    if ($type === 'reservations') {
        $guests = $payload['guests'] ?? null;
        $when = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $values['date'] . ' ' . $values['time'], new DateTimeZone('Europe/Berlin'));
        if (!is_int($guests) || $guests < 1 || $guests > 50 || !$when ||
            $when->format('Y-m-d H:i') !== $values['date'] . ' ' . $values['time'] ||
            $when <= new DateTimeImmutable('now')) {
            return new WP_Error('invalid_reservation', 'Bitte prüfen Sie Termin und Gästezahl.', ['status' => 422]);
        }
        $values['guests'] = $guests;
    }

    $bucket = 'melody_req_' . hash_hmac('sha256', $_SERVER['REMOTE_ADDR'] ?? '', wp_salt('nonce'));
    $count = (int) get_transient($bucket);
    if ($count >= 5) {
        return new WP_Error('rate_limit', 'Bitte versuchen Sie es in einigen Minuten erneut.', ['status' => 429]);
    }
    set_transient($bucket, $count + 1, 10 * MINUTE_IN_SECONDS);

    $subject = $type === 'contact' ? 'Kontaktanfrage' : 'Unverbindliche Reservierungsanfrage';
    $body = '';
    foreach ($values as $field => $value) {
        $body .= ucfirst($field) . ': ' . $value . "\n";
    }
    $id = wp_insert_post([
        'post_type' => 'melody_request',
        'post_status' => 'private',
        'post_title' => $subject,
        'post_content' => wp_slash($body),
        'meta_input' => ['_melody_mail_status' => 'pending'],
    ], true);
    if (is_wp_error($id) || !$id) {
        return new WP_Error('storage_failed', 'Die Anfrage konnte nicht gespeichert werden.', ['status' => 500]);
    }

    $recipient = sanitize_email(get_option('melody_request_recipient', 'hallo@cafe-melody-bonn.de'));
    $accepted = is_email($recipient) && wp_mail($recipient, $subject, $body, ['Reply-To: ' . $values['email']]);
    update_post_meta($id, '_melody_mail_status', $accepted ? 'accepted' : 'failed');
    if (!$accepted) {
        return new WP_Error('mail_failed', 'Die Anfrage wurde gespeichert. Die E-Mail konnte nicht gesendet werden. Bitte rufen Sie bei dringenden Anfragen an.', ['status' => 502]);
    }

    return new WP_REST_Response(['success' => true], 201);
}

require_once __DIR__ . '/content.php';
require_once __DIR__ . '/frontend.php';
