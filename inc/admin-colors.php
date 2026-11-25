<?php

// two admin color schemes in the site's palette (Profilo > Combinazione colori admin).
// CSS built from WordPress's own scheme sources: put the .scss files from
// assets/admin-colors/ in a copy of wp-admin/css/colors/ and compile them with sass.

if (!defined('ABSPATH')) exit;

const SP_ADMIN_COLOR_DEFAULT = 'spira-rosso';

add_action('admin_init', function() {
    $base = get_stylesheet_directory_uri() . '/assets/admin-colors/';
    $dir  = get_stylesheet_directory() . '/assets/admin-colors/';

    wp_admin_css_color(
        'spira-rosso',
        'Spira',
        $base . 'spira-rosso.css?ver=' . filemtime($dir . 'spira-rosso.css'),
        ['#7C1715', '#211F26', '#F9877A', '#FFFCFB'],
        ['base' => '#F9877A', 'focus' => '#FFFCFB', 'current' => '#F9877A']
    );

    wp_admin_css_color(
        'spira-chiaro',
        'Spira chiaro',
        $base . 'spira-chiaro.css?ver=' . filemtime($dir . 'spira-chiaro.css'),
        ['#F3E7E3', '#7C1715', '#F9877A', '#211F26'],
        ['base' => '#7C1715', 'focus' => '#7C1715', 'current' => '#FFFCFB']
    );
});

// new users start with the brand scheme
add_action('user_register', function($user_id) {
    update_user_meta($user_id, 'admin_color', SP_ADMIN_COLOR_DEFAULT);
});
