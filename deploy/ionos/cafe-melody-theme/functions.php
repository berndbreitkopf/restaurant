<?php
defined('ABSPATH') || exit;

add_action('template_redirect', function () {
    $path = wp_parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if (!is_string($path)) {
        return;
    }
    if (in_array(rtrim($path, '/'), ['/admin', '/admin/login'], true)) {
        wp_safe_redirect(admin_url());
        exit;
    }
    if (preg_match('~^/(?:images/|logo/|assets/)[a-zA-Z0-9_./-]+$~D', $path) ||
        in_array($path, ['/favicon.svg', '/opengraph.jpg', '/robots.txt', '/sitemap.xml'], true)) {
        $root = realpath(__DIR__ . '/frontend');
        $file = $root ? realpath($root . $path) : false;
        if ($file && str_starts_with($file, $root . DIRECTORY_SEPARATOR) && is_file($file)) {
            wp_safe_redirect(trailingslashit(get_template_directory_uri()) . 'frontend' . $path);
            exit;
        }
        return;
    }
    if (in_array(rtrim($path, '/'), ['', '/speisekarte', '/getraenkekarte', '/tageskarte', '/galerie',
        '/anfahrt', '/kontakt', '/service', '/impressum', '/datenschutz'], true)) {
        status_header(200);
        require __DIR__ . '/index.php';
        exit;
    }
}, 0);
