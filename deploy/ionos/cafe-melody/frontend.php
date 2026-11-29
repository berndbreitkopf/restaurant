<?php
defined('ABSPATH') || exit;

add_action('parse_request', function () {
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)) {
        return;
    }
    $preview = (($_GET['melody_preview'] ?? '') === '1' || ($_COOKIE['melody_preview'] ?? '') === '1') &&
        current_user_can('switch_themes');
    if ($preview && ($_GET['melody_preview'] ?? '') === '1') {
        setcookie('melody_preview', '1', [
            'expires' => time() + 900, 'path' => '/', 'secure' => is_ssl(),
            'httponly' => true, 'samesite' => 'Lax',
        ]);
    }
    if (!$preview && get_option('stylesheet') !== 'cafe-melody-theme') {
        return;
    }

    $path = wp_parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if (!is_string($path)) {
        return;
    }
    $root = get_theme_root('cafe-melody-theme') . '/cafe-melody-theme/frontend';
    $assets = trailingslashit(get_theme_root_uri('cafe-melody-theme')) . 'cafe-melody-theme/frontend';
    if (in_array(rtrim($path, '/'), ['/admin', '/admin/login'], true)) {
        wp_safe_redirect(admin_url());
        exit;
    }
    if (preg_match('~^/(?:images/|logo/|assets/)[a-zA-Z0-9_./-]+$~D', $path) ||
        in_array($path, ['/favicon.svg', '/opengraph.jpg', '/robots.txt', '/sitemap.xml'], true)) {
        $actual_root = realpath($root);
        $actual_file = $actual_root ? realpath($actual_root . $path) : false;
        if ($actual_file && str_starts_with($actual_file, $actual_root . DIRECTORY_SEPARATOR) && is_file($actual_file)) {
            wp_safe_redirect($assets . $path);
            exit;
        }
        return;
    }
    if (!in_array(rtrim($path, '/'), ['', '/speisekarte', '/getraenkekarte', '/tageskarte', '/galerie',
        '/anfahrt', '/kontakt', '/service', '/impressum', '/datenschutz'], true)) {
        return;
    }
    $file = $root . '/index.html';
    if (!is_readable($file)) {
        return;
    }
    if ($preview) {
        nocache_headers();
        header('X-Robots-Tag: noindex');
    }
    status_header(200);
    header('Content-Type: text/html; charset=UTF-8');
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        echo preg_replace('~\b(src|href)="/(?=assets/|logo/|images/|favicon\.svg")~',
            '$1="' . esc_url($assets . '/'), file_get_contents($file));
    }
    exit;
}, -100);
