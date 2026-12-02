<?php

if (!defined('ABSPATH')) exit;

// --- Sitemap ----------------------------------------------------------------------
// only pages and interventi

add_filter('wp_sitemaps_post_types', function($post_types) {
    unset($post_types['articoli'], $post_types['pubblicazioni']);
    return $post_types;
});

add_filter('wp_sitemaps_taxonomies', function($taxonomies) {
    unset($taxonomies['destinazione_uso']);
    return $taxonomies;
});

add_filter('wp_sitemaps_add_provider', function($provider, $name) {
    return $name === 'users' ? false : $provider;
}, 10, 2);

// privacy policy (both languages) stays reachable but isn't suggested to search engines
add_filter('wp_sitemaps_posts_query_args', function($args, $post_type) {
    if ($post_type !== 'page') return $args;
    $privacy = (int) get_option('wp_page_for_privacy_policy');
    if (!$privacy) return $args;
    $ids = function_exists('pll_get_post_translations') ? array_values(pll_get_post_translations($privacy)) : [];
    $args['post__not_in'] = array_merge($args['post__not_in'] ?? [], $ids ?: [$privacy]);
    return $args;
}, 10, 2);

// plain XML: browsers dropped XSLT and show a warning instead of the styled list
add_filter('wp_sitemaps_stylesheet_url', '__return_false');
add_filter('wp_sitemaps_stylesheet_index_url', '__return_false');

// the Interventi list (/interventi/, /en/interventi/): core sitemaps skip archives
add_action('init', function() {
    if (!function_exists('wp_register_sitemap_provider') || !class_exists('WP_Sitemaps_Provider')) return;

    wp_register_sitemap_provider('archives', new class extends WP_Sitemaps_Provider {
        public function __construct() {
            $this->name        = 'archives';
            $this->object_type = 'archive';
        }

        public function get_url_list($page_num, $object_subtype = '') {
            if ($page_num > 1) return [];
            $langs = function_exists('pll_languages_list') ? pll_languages_list() : [''];
            $default = function_exists('pll_default_language') ? pll_default_language() : '';
            // Polylang serves one sitemap per language: list only that language's address
            $current = function_exists('pll_current_language') ? pll_current_language() : '';
            if ($current) $langs = [$current];
            $list = [];
            foreach ($langs as $lang) {
                $path = ($lang && $lang !== $default) ? '/' . $lang . '/interventi/' : '/interventi/';
                $list[] = ['loc' => home_url($path)];
            }
            return $list;
        }

        public function get_max_num_pages($object_subtype = '') {
            return 1;
        }
    });
});

// --- Pages outside the site ------------------------------------------------------
// noindex on articoli and pubblicazioni; author pages redirect home

add_filter('wp_robots', function($robots) {
    if (is_singular(['articoli', 'pubblicazioni'])) {
        $robots['noindex'] = true;
        $robots['follow']  = true;
    }
    return $robots;
});

add_action('template_redirect', function() {
    if (is_author()) {
        wp_safe_redirect(home_url('/'), 301);
        exit;
    }
}, 1); // before redirect_canonical

// --- Old site addresses -------------------------------------------------------------
// The previous site was Joomla: /index.php/it/lavori/item/551-…, /index.php/en/projects,
// /component/users/?view=login…, and an even older one with progetti.php & co.
// Any of these that now gives 404 is sent (301) to the closest page, in its language.
// Italian has no prefix: other old /it/… addresses go to the same address without /it.

const SP_LEGACY_SECTIONS = [
    'lavori'          => 'interventi',
    'projects'        => 'interventi',
    'gare'            => 'interventi',
    'competitions'    => 'interventi',
    'concorsi'        => 'interventi',
    'progetti'        => 'interventi',
    'realizzazioni'   => 'interventi',
    'sicurezza'       => 'servizi',
    'site-safety'     => 'servizi',
    'pubblicazioni'   => 'chi-siamo',
    'publications'    => 'chi-siamo',
    'chi_siamo'       => 'chi-siamo',
    'dove_siamo'      => 'contatti',
    'privacy-cookies' => 'privacy-policy',
    'component'       => 'home',
    'main'            => 'home',
];

// Italian slug of a page -> its URL in $lang
function sp_legacy_page_url($slug, $lang) {
    $page = get_page_by_path($slug);
    if (!$page) return '';
    if (function_exists('pll_get_post')) {
        $page_id = pll_get_post($page->ID, $lang) ?: $page->ID;
        return get_permalink($page_id);
    }
    return get_permalink($page);
}

function sp_legacy_redirect_target($path, $query) {
    $base = rtrim((string) parse_url(home_url('/'), PHP_URL_PATH), '/');
    if ($base !== '' && strpos($path, $base) === 0) $path = substr($path, strlen($base));

    $path  = preg_replace('#^/index\.php(?=/|$)#', '', $path);
    $parts = array_values(array_filter(explode('/', $path), 'strlen'));

    $default = function_exists('pll_default_language') ? pll_default_language() : 'it';
    $langs   = function_exists('pll_languages_list') ? pll_languages_list() : [$default];
    $lang    = $default;
    $had_default_prefix = false;
    if ($parts && in_array($parts[0], $langs, true)) {
        $lang = array_shift($parts);
        $had_default_prefix = ($lang === $default);
    }

    $home = function_exists('pll_home_url') ? pll_home_url($lang) : home_url('/');
    if (!$parts) return $home;

    // progetti_sx.php -> progetti
    $section = strtolower(preg_replace('#(_sx)?\.php$#', '', $parts[0]));

    if (isset(SP_LEGACY_SECTIONS[$section])) {
        $to = SP_LEGACY_SECTIONS[$section];
        if ($to === 'home') return $home;
        if ($to === 'interventi') {
            return $lang === $default ? home_url('/interventi/') : home_url('/' . $lang . '/interventi/');
        }
        return sp_legacy_page_url($to, $lang) ?: $home;
    }

    if ($had_default_prefix) {
        return home_url('/' . implode('/', $parts) . '/') . ($query !== '' ? '?' . $query : '');
    }

    return '';
}

add_action('template_redirect', function() {
    if (!is_404()) return;

    $target = sp_legacy_redirect_target(
        (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH),
        (string) ($_SERVER['QUERY_STRING'] ?? '')
    );
    if (!$target) return;

    wp_safe_redirect($target, 301);
    exit;
}, 1);

// --- SEO fields -------------------------------------------------------------------
// meta title/description per page and intervento; archive fields under
// Interventi > SEO elenco

const SP_SEO_BRAND = 'SPIRA srl';

add_action('acf/init', function() {
    if (!function_exists('acf_add_local_field_group')) return;

    acf_add_local_field_group([
        'key'      => 'group_seo',
        'show_in_rest' => 1,
        'title'    => 'SEO',
        'fields'   => [
            [
                'key'          => 'field_seo_title',
                'name'         => 'seo_title',
                'label'        => 'Meta title',
                'type'         => 'text',
                'instructions' => 'Titolo nei risultati di Google e nelle condivisioni. Massimo 60 caratteri circa.',
            ],
            [
                'key'          => 'field_seo_description',
                'name'         => 'seo_description',
                'label'        => 'Meta description',
                'type'         => 'textarea',
                'rows'         => 3,
                'new_lines'    => '',
                'instructions' => 'Testo sotto il titolo nei risultati di Google. Massimo 155 caratteri circa.',
            ],
        ],
        'location' => [
            [['param' => 'post_type', 'operator' => '==', 'value' => 'page']],
            [['param' => 'post_type', 'operator' => '==', 'value' => 'interventi']],
        ],
        'menu_order' => 100,
        'position'   => 'normal',
    ]);

    acf_add_local_field_group([
        'key'      => 'group_seo_image',
        'title'    => 'SEO – immagine di condivisione',
        'fields'   => [
            [
                'key'           => 'field_seo_image',
                'name'          => 'seo_image',
                'label'         => 'Immagine',
                'type'          => 'image',
                'return_format' => 'id',
                'preview_size'  => 'medium',
                'instructions'  => 'Mostrata quando la pagina viene condivisa (Facebook, LinkedIn, WhatsApp, X). Ideale 1200 × 630 px.',
            ],
        ],
        'location' => [
            [['param' => 'post_type', 'operator' => '==', 'value' => 'page']],
        ],
        'menu_order' => 101,
        'position'   => 'normal',
    ]);
});

// 1200×630 crop for share previews (Facebook/LinkedIn/X recommended size)
add_action('after_setup_theme', function() {
    add_image_size('sp-og', 1200, 630, true);
});

// --- Interventi archive SEO (Interventi > SEO elenco) ------------------------------

function sp_seo_archive_option($key, $lang = null) {
    $lang = $lang ?: (function_exists('pll_current_language') ? pll_current_language() : 'it');
    return trim((string) get_option("sp_seo_interventi_{$key}_{$lang}", ''));
}

add_action('admin_init', function() {
    $langs = function_exists('pll_languages_list') ? pll_languages_list() : ['it'];
    foreach ($langs as $lang) {
        register_setting('sp_seo_archive', "sp_seo_interventi_title_{$lang}", ['sanitize_callback' => 'sanitize_text_field']);
        register_setting('sp_seo_archive', "sp_seo_interventi_description_{$lang}", ['sanitize_callback' => 'sanitize_text_field']);
    }
    register_setting('sp_seo_archive', 'sp_seo_interventi_image', ['sanitize_callback' => 'absint']);
});

add_filter('option_page_capability_sp_seo_archive', function() { return 'edit_pages'; });

add_action('admin_menu', function() {
    add_submenu_page('edit.php?post_type=interventi', 'SEO elenco interventi', 'SEO elenco', 'edit_pages', 'sp-seo-interventi', 'sp_render_seo_archive_page');
});

add_action('admin_enqueue_scripts', function($hook) {
    if ($hook === 'interventi_page_sp-seo-interventi') wp_enqueue_media();
});

function sp_render_seo_archive_page() {
    $langs = function_exists('pll_languages_list') ? pll_languages_list(['fields' => '']) : [];
    $image = (int) get_option('sp_seo_interventi_image');
    ?>
    <div class="wrap">
        <h1>SEO elenco interventi</h1>
        <p>Meta title, description e immagine di condivisione della pagina Interventi.</p>
        <form method="post" action="options.php">
            <?php settings_fields('sp_seo_archive'); ?>
            <table class="form-table" role="presentation">
                <?php foreach ($langs as $l) : $s = $l->slug; ?>
                    <tr>
                        <th scope="row"><label for="sp-seo-t-<?php echo esc_attr($s); ?>">Meta title (<?php echo esc_html($l->name); ?>)</label></th>
                        <td><input type="text" class="large-text" id="sp-seo-t-<?php echo esc_attr($s); ?>" name="sp_seo_interventi_title_<?php echo esc_attr($s); ?>" value="<?php echo esc_attr(get_option("sp_seo_interventi_title_{$s}")); ?>">
                            <p class="description">Massimo 60 caratteri circa.</p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="sp-seo-d-<?php echo esc_attr($s); ?>">Meta description (<?php echo esc_html($l->name); ?>)</label></th>
                        <td><textarea class="large-text" rows="3" id="sp-seo-d-<?php echo esc_attr($s); ?>" name="sp_seo_interventi_description_<?php echo esc_attr($s); ?>"><?php echo esc_textarea(get_option("sp_seo_interventi_description_{$s}")); ?></textarea>
                            <p class="description">Massimo 155 caratteri circa.</p></td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <th scope="row">Immagine di condivisione</th>
                    <td>
                        <div id="sp-seo-image-preview" style="margin-bottom:8px;"><?php if ($image) echo wp_get_attachment_image($image, 'medium'); ?></div>
                        <input type="hidden" id="sp-seo-image" name="sp_seo_interventi_image" value="<?php echo esc_attr($image ?: ''); ?>">
                        <button type="button" class="button" id="sp-seo-image-select">Scegli immagine</button>
                        <button type="button" class="button-link-delete" id="sp-seo-image-remove" style="margin-left:8px;<?php echo $image ? '' : 'display:none;'; ?>">Rimuovi</button>
                        <p class="description">Mostrata quando la pagina viene condivisa. Ideale 1200 × 630 px.</p>
                    </td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>
    </div>
    <script>
    jQuery(function($) {
        var frame;
        $('#sp-seo-image-select').on('click', function() {
            if (!frame) {
                frame = wp.media({ title: 'Immagine di condivisione', library: { type: 'image' }, multiple: false });
                frame.on('select', function() {
                    var a = frame.state().get('selection').first().toJSON();
                    var src = (a.sizes && a.sizes.medium ? a.sizes.medium : a).url;
                    $('#sp-seo-image').val(a.id);
                    $('#sp-seo-image-preview').html($('<img>', { src: src, style: 'max-width:300px;height:auto;' }));
                    $('#sp-seo-image-remove').show();
                });
            }
            frame.open();
        });
        $('#sp-seo-image-remove').on('click', function() {
            $('#sp-seo-image').val('');
            $('#sp-seo-image-preview').empty();
            $(this).hide();
        });
    });
    </script>
    <?php
}

// --- What the current page says about itself ------------------------------------

function sp_seo_clean($text) {
    return trim(preg_replace('/\s+/', ' ', wp_strip_all_tags((string) $text)));
}

function sp_seo_data() {
    static $data = null;
    if ($data !== null) return $data;

    $data = ['title' => '', 'description' => '', 'image' => 0, 'url' => '', 'type' => 'website'];

    if (is_singular(['page', 'interventi'])) {
        $id = get_queried_object_id();
        $data['title']       = sp_seo_clean(get_field('seo_title', $id)) ?: sp_seo_clean(get_the_title($id)) . ' | ' . SP_SEO_BRAND;
        $data['description'] = sp_seo_clean(get_field('seo_description', $id));
        $data['url']         = is_front_page() && function_exists('pll_home_url') ? pll_home_url() : wp_get_canonical_url($id);

        if (get_post_type($id) === 'interventi') {
            $cover = get_field('copertina', $id); // from the Italian original
            $data['image'] = is_array($cover) ? (int) ($cover['ID'] ?? 0) : (int) $cover;
            $data['type']  = 'article';
        } else {
            $data['image'] = (int) (sp_shared_field('seo_image', $id) ?: 0);
            if (!$data['image']) {
                $banner = sp_shared_field('banner_photo', $id);
                $data['image'] = is_array($banner) ? (int) ($banner['ID'] ?? 0) : (int) $banner;
            }
        }
    } elseif (is_post_type_archive('interventi')) {
        $data['title']       = sp_seo_archive_option('title') ?: post_type_archive_title('', false) . ' | ' . SP_SEO_BRAND;
        $data['description'] = sp_seo_archive_option('description');
        $data['image']       = (int) get_option('sp_seo_interventi_image');
        $data['url']         = get_post_type_archive_link('interventi'); // also for ?servizio= (noindex)
    }

    // last resort for the share image: the home page's
    if (!$data['image'] && ($home = (int) get_option('page_on_front'))) {
        $data['image'] = (int) (get_field('seo_image', $home) ?: 0);
    }

    return $data;
}

add_filter('pre_get_document_title', function($title) {
    $seo = sp_seo_data();
    return $seo['title'] ?: $title;
});

// --- Meta tags: Google, Open Graph (Facebook, LinkedIn, WhatsApp), X ----------------

add_action('wp_head', function() {
    $seo = sp_seo_data();
    if (!$seo['title']) return;

    $locale  = function_exists('pll_current_language') ? pll_current_language('locale') : get_locale();
    $locales = [];
    if (function_exists('pll_languages_list')) {
        foreach (pll_languages_list(['fields' => 'locale']) as $l) if ($l !== $locale) $locales[] = $l;
    }

    $tags = [];
    if ($seo['description']) $tags[] = ['name', 'description', $seo['description']];

    $tags[] = ['property', 'og:site_name', SP_SEO_BRAND];
    $tags[] = ['property', 'og:type', $seo['type']];
    $tags[] = ['property', 'og:title', $seo['title']];
    if ($seo['description']) $tags[] = ['property', 'og:description', $seo['description']];
    if ($seo['url'])         $tags[] = ['property', 'og:url', $seo['url']];
    $tags[] = ['property', 'og:locale', $locale];
    foreach ($locales as $l) $tags[] = ['property', 'og:locale:alternate', $l];

    $tags[] = ['name', 'twitter:card', $seo['image'] ? 'summary_large_image' : 'summary'];
    $tags[] = ['name', 'twitter:title', $seo['title']];
    if ($seo['description']) $tags[] = ['name', 'twitter:description', $seo['description']];

    if ($seo['image'] && ($src = wp_get_attachment_image_src($seo['image'], 'sp-og'))) {
        $alt = sp_seo_clean(get_post_meta($seo['image'], '_wp_attachment_image_alt', true));
        $tags[] = ['property', 'og:image', $src[0]];
        $tags[] = ['property', 'og:image:width', $src[1]];
        $tags[] = ['property', 'og:image:height', $src[2]];
        if ($mime = get_post_mime_type($seo['image'])) $tags[] = ['property', 'og:image:type', $mime];
        if ($alt) $tags[] = ['property', 'og:image:alt', $alt];
        $tags[] = ['name', 'twitter:image', $src[0]];
        if ($alt) $tags[] = ['name', 'twitter:image:alt', $alt];
    }

    echo "\n<!-- SEO (theme) -->\n";
    foreach ($tags as [$attr, $key, $value]) {
        printf('<meta %s="%s" content="%s">' . "\n", $attr, esc_attr($key), esc_attr($value));
    }

    // Google: who the site belongs to, on the home page
    if (is_front_page()) {
        $home = function_exists('pll_home_url') ? pll_home_url() : home_url('/');
        $org  = array_filter([
            '@type'     => 'Organization',
            '@id'       => home_url('/#organization'),
            'name'      => SP_SEO_BRAND,
            'url'       => home_url('/'),
            'logo'      => get_stylesheet_directory_uri() . '/assets/favicons/apple-touch-icon.png',
            'email'     => get_option('sp_contatti_email') ?: null,
            'telephone' => get_option('sp_contatti_telefono') ?: null,
            'address'   => get_option('sp_contatti_indirizzo') ?: null,
            'image'     => $seo['image'] ? wp_get_attachment_image_url($seo['image'], 'sp-og') : null,
        ]);
        $site = [
            '@type'      => 'WebSite',
            '@id'        => $home . '#website',
            'name'       => SP_SEO_BRAND,
            'url'        => $home,
            'inLanguage' => str_replace('_', '-', $locale),
            'publisher'  => ['@id' => home_url('/#organization')],
        ];
        echo '<script type="application/ld+json">' . wp_json_encode(['@context' => 'https://schema.org', '@graph' => [$org, $site]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "</script>\n";
    }
}, 1);

// Google Search Console ownership check for www.studiospira.it
add_action('wp_head', function() {
    echo '<meta name="google-site-verification" content="QXwiGhm4sf3uoWMWRq6CLVl0ueiNkAKjMSnd1EzNIEM" />' . "\n";
}, 1);

// --- Favicons ------------------------------------------------------------------------
// From the theme (assets/favicons/), not from the Site Icon setting: the SVG alone
// isn't enough for iPhone (needs PNG on a solid background) and for /favicon.ico.
// Google picks the 48/96 px PNGs (it wants multiples of 48).

remove_action('wp_head', 'wp_site_icon', 99);

add_action('wp_head', function() {
    $dir = get_stylesheet_directory_uri() . '/assets/favicons/';
    printf('<link rel="icon" href="%s" type="image/svg+xml">' . "\n", esc_url($dir . 'favicon.svg'));
    foreach ([48, 96, 192] as $size) {
        printf('<link rel="icon" href="%s" sizes="%2$dx%2$d" type="image/png">' . "\n", esc_url($dir . "favicon-$size.png"), $size);
    }
    printf('<link rel="apple-touch-icon" href="%s" sizes="180x180">' . "\n", esc_url($dir . 'apple-touch-icon.png'));
}, 2);

// /favicon.ico: WordPress would redirect it to the Site Icon (an SVG)
add_action('do_faviconico', function() {
    $file = get_stylesheet_directory() . '/assets/favicons/favicon.ico';
    if (!is_readable($file)) return;
    header('Content-Type: image/x-icon');
    header('Cache-Control: public, max-age=604800');
    header('Content-Length: ' . filesize($file));
    readfile($file);
    exit;
}, 1);
