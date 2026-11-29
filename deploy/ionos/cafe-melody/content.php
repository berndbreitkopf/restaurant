<?php
defined('ABSPATH') || exit;

function melody_content_sections() {
    return [
        'menu' => ['melody_menu', 'Speisekarte', ['nameAmharic' => 'text', 'price' => 'number',
            'category' => 'text', 'isVegan' => 'checkbox', 'isVegetarian' => 'checkbox',
            'isGlutenFree' => 'checkbox', 'allergens' => 'text', 'additives' => 'text']],
        'daily-menu/today' => ['melody_daily', 'Tageskarte', ['date' => 'date', 'price' => 'number',
            'isVegan' => 'checkbox', 'isVegetarian' => 'checkbox', 'note' => 'text']],
        'gallery' => ['melody_gallery', 'Café-Galerie', ['category' => 'text']],
        'events' => ['melody_event', 'Veranstaltungen', ['subtitle' => 'text']],
    ];
}

add_action('init', function () {
    add_theme_support('post-thumbnails');
    foreach (melody_content_sections() as [$type, $label]) {
        register_post_type($type, [
            'label' => $label,
            'public' => false,
            'show_ui' => true,
            'supports' => ['title', 'editor', 'thumbnail', 'page-attributes'],
        ]);
    }
});

add_action('add_meta_boxes', function () {
    foreach (melody_content_sections() as [$type, $label, $fields]) {
        add_meta_box('melody_details', 'Café-Angaben', function ($post) use ($fields) {
            wp_nonce_field('melody_save_content', 'melody_content_nonce');
            $labels = ['nameAmharic' => 'Amharischer Name', 'price' => 'Preis in Euro', 'category' => 'Kategorie',
                'isVegan' => 'Vegan', 'isVegetarian' => 'Vegetarisch', 'isGlutenFree' => 'Glutenfrei',
                'allergens' => 'Allergene', 'additives' => 'Zusatzstoffe', 'date' => 'Datum',
                'note' => 'Hinweis', 'subtitle' => 'Untertitel'];
            foreach ($fields as $key => $kind) {
                $value = get_post_meta($post->ID, '_melody_' . $key, true);
                printf('<p><label>%s <input name="melody_fields[%s]" type="%s" value="%s"%s%s></label></p>',
                    esc_html($labels[$key]), esc_attr($key), esc_attr($kind),
                    esc_attr($kind === 'checkbox' ? '1' : $value),
                    $kind === 'checkbox' ? checked($value, '1', false) : '',
                    $kind === 'number' ? ' min="0" step="0.01"' : '');
            }
        }, $type);
    }
});

add_action('save_post', function ($id, $post) {
    $nonce = $_POST['melody_content_nonce'] ?? '';
    if (!is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), 'melody_save_content') ||
        !current_user_can('edit_post', $id) || wp_is_post_revision($id)) {
        return;
    }
    foreach (melody_content_sections() as [$type, $label, $fields]) {
        if ($post->post_type !== $type) {
            continue;
        }
        foreach ($fields as $key => $kind) {
            $value = $_POST['melody_fields'][$key] ?? '';
            if (!is_string($value)) {
                continue;
            }
            $value = sanitize_text_field(wp_unslash($value));
            if ($kind === 'checkbox') {
                $value = $value === '1' ? '1' : '0';
            } elseif ($kind === 'number') {
                $value = is_numeric($value) ? max(0, (float) $value) : '';
            }
            update_post_meta($id, '_melody_' . $key, wp_slash($value));
        }
    }
}, 10, 2);

add_action('rest_api_init', function () {
    foreach (melody_content_sections() as $route => [$type, $label, $fields]) {
        register_rest_route('melody/v1', '/' . $route, [
            'methods' => WP_REST_Server::READABLE,
            'permission_callback' => '__return_true',
            'callback' => function () use ($route, $type, $fields) {
                $query = [
                    'post_type' => $type, 'post_status' => 'publish', 'posts_per_page' => 500,
                    'orderby' => ['menu_order' => 'ASC', 'ID' => 'ASC'], 'no_found_rows' => true,
                ];
                if ($route === 'daily-menu/today') {
                    $query['meta_key'] = '_melody_date';
                    $query['meta_value'] = (new DateTimeImmutable('now', new DateTimeZone('Europe/Berlin')))->format('Y-m-d');
                }
                $records = [];
                foreach (get_posts($query) as $post) {
                    $image = get_the_post_thumbnail_url($post, 'large') ?: null;
                    if ($route === 'gallery' && !$image) {
                        continue;
                    }
                    $description = wp_strip_all_tags($post->post_content);
                    $record = [
                        'id' => $post->ID, 'name' => $post->post_title, 'title' => $post->post_title,
                        'description' => $description, 'caption' => $description ?: $post->post_title,
                        'imageUrl' => $image, 'url' => $image, 'sortOrder' => $post->menu_order,
                        'isActive' => true, 'isAvailable' => true, 'createdAt' => get_post_time(DATE_ATOM, true, $post),
                        'updatedAt' => get_post_modified_time(DATE_ATOM, true, $post),
                    ];
                    foreach ($fields as $key => $kind) {
                        $value = get_post_meta($post->ID, '_melody_' . $key, true);
                        $record[$key] = $kind === 'checkbox' ? $value === '1' : ($kind === 'number' ? (float) $value : $value);
                    }
                    $records[] = $record;
                }
                return rest_ensure_response($records);
            },
        ]);
    }
});
