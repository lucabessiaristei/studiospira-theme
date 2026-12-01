<?php

require_once get_stylesheet_directory() . '/inc/cpt-interventi.php';
require_once get_stylesheet_directory() . '/inc/acf-interventi.php';
require_once get_stylesheet_directory() . '/inc/acf-servizi.php';
require_once get_stylesheet_directory() . '/inc/cpt-pubblicazioni.php';
require_once get_stylesheet_directory() . '/inc/acf-pubblicazioni.php';
require_once get_stylesheet_directory() . '/inc/cpt-articoli.php';
require_once get_stylesheet_directory() . '/inc/acf-articoli.php';
require_once get_stylesheet_directory() . '/inc/acf-pages.php';
require_once get_stylesheet_directory() . '/inc/acf-home.php';
require_once get_stylesheet_directory() . '/inc/home-text.php';
require_once get_stylesheet_directory() . '/inc/interventi-evidenza.php';
require_once get_stylesheet_directory() . '/inc/relationship-cleanup.php';
require_once get_stylesheet_directory() . '/inc/admin-colors.php';
require_once get_stylesheet_directory() . '/inc/acf-chi-siamo.php';
require_once get_stylesheet_directory() . '/inc/footer-settings.php';
require_once get_stylesheet_directory() . '/inc/contact-form.php';
require_once get_stylesheet_directory() . '/inc/smtp.php';
require_once get_stylesheet_directory() . '/inc/cache-purge.php';
require_once get_stylesheet_directory() . '/inc/polylang-strings.php';
require_once get_stylesheet_directory() . '/inc/i18n-fields.php';
require_once get_stylesheet_directory() . '/inc/rest-interventi.php';
require_once get_stylesheet_directory() . '/inc/template-tags.php';
require_once get_stylesheet_directory() . '/inc/seo.php';
require_once get_stylesheet_directory() . '/inc/user-roles.php';
require_once get_stylesheet_directory() . '/inc/editor-restrictions.php';
// site-lockdown.php (maintenance gate) is disabled

add_action('after_setup_theme', function() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails', ['post', 'pubblicazioni']);
    add_theme_support('custom-logo');
    // admin bar sits at the bottom (src/_admin-bar.scss): no WP top spacing
    add_theme_support('admin-bar', ['callback' => '__return_false']);
    add_image_size('logo', 200, 50);
    add_theme_support('html5', ['search-form', 'comment-form', 'gallery', 'caption']);

    register_nav_menus([
        'primary' => 'Primary Menu',
    ]);
});

// also matches the page's Polylang translations
function sp_post_slug_is($slug, $post_id = null) {
    $post_id = $post_id ?: get_the_ID();
    if (!$post_id) return false;

    if (get_post_field('post_name', $post_id) === $slug) return true;

    if (function_exists('pll_get_post') && function_exists('pll_languages_list')) {
        foreach (pll_languages_list() as $lang) {
            $translated_id = pll_get_post($post_id, $lang);
            if ($translated_id && get_post_field('post_name', $translated_id) === $slug) {
                return true;
            }
        }
    }

    return false;
}

// URL of a page by its Italian slug, in the current language
function sp_page_url($it_slug) {
    $page = get_page_by_path($it_slug);
    if (!$page) return home_url('/' . $it_slug);

    if (function_exists('pll_get_post')) {
        $translated_id = pll_get_post($page->ID);
        if ($translated_id) $page = get_post($translated_id);
    }

    return get_permalink($page);
}

// $duplicate: a second copy of the logo link, hidden from screen readers and Tab
function sp_logo($variant = 'black', $duplicate = false) {
    $file = ($variant === 'white') ? 'spira-logo-bianco-thick.svg' : 'spira-logo-colore-thick.svg';
    $url = get_stylesheet_directory_uri() . '/assets/logo/' . $file;
    $extra = $duplicate ? ' aria-hidden="true" tabindex="-1"' : '';
    return '<a href="' . esc_url(home_url('/')) . '" class="site-logo site-logo-' . esc_attr($variant) . '"' . $extra . '>'
         . '<img src="' . esc_url($url) . '" alt="' . esc_attr(get_bloginfo('name')) . '">'
         . '</a>';
}


add_action('wp_enqueue_scripts', function() {
    // fonts are self-hosted, see src/_typography.scss
    wp_enqueue_style(
        'theme-main',
        get_stylesheet_directory_uri() . '/dist/main.css',
        [],
        filemtime(get_stylesheet_directory() . '/dist/main.css')
    );

    wp_enqueue_style(
        'theme-style',
        get_stylesheet_directory_uri() . '/dist/style.css',
        ['theme-main'],
        filemtime(get_stylesheet_directory() . '/dist/style.css')
    );

    wp_enqueue_script(
        'theme-main-js',
        get_stylesheet_directory_uri() . '/main.js',
        [],
        filemtime(get_stylesheet_directory() . '/main.js'),
        true
    );
});
