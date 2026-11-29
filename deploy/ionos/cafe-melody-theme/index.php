<?php
defined('ABSPATH') || exit;
$frontend = __DIR__ . '/frontend/index.html';
if (!is_readable($frontend)) {
    wp_die('Das Café-Melody-Frontend fehlt.', '', ['response' => 503]);
}
$html = file_get_contents($frontend);
$prefix = esc_url(trailingslashit(get_template_directory_uri()) . 'frontend/');
echo preg_replace('~\b(src|href)="/(?=assets/|logo/|images/|favicon\.svg")~', '$1="' . $prefix, $html);
