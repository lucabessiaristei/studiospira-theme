<?php

add_action('init', function() {
    register_post_type('interventi', [
        'labels' => [
            'name'               => 'Interventi',
            'singular_name'      => 'Intervento',
            'add_new_item'       => 'Aggiungi intervento',
            'edit_item'          => 'Modifica intervento',
            'view_item'          => 'Visualizza intervento',
            'search_items'       => 'Cerca interventi',
            'not_found'          => 'Nessun intervento trovato',
        ],
        'public'            => true,
        'has_archive'       => true,
        'show_in_rest'      => true,
        'supports'          => ['title', 'editor'],
        'menu_icon'         => 'dashicons-building',
        'rewrite'           => ['slug' => 'interventi'],
    ]);

    register_taxonomy('destinazione_uso', 'interventi', [
        'labels' => [
            'name'          => 'Destinazioni d\'uso',
            'singular_name' => 'Destinazione d\'uso',
            'all_items'     => 'Tutte le destinazioni',
            'add_new_item'  => 'Aggiungi destinazione',
            'edit_item'     => 'Modifica destinazione',
        ],
        'hierarchical'      => false,
        // internal tags for the filters: editable, no public archive pages
        'public'            => false,
        'show_ui'           => true,
        'show_in_rest'      => true,
        'show_admin_column' => false, // own column below, reading from the Italian original
        'rewrite'           => false,
        'query_var'         => false,
        'meta_box_cb'       => false, // set via ACF
    ]);

    register_post_type('servizi', [
        'labels' => [
            'name'               => 'Servizi',
            'singular_name'      => 'Servizio',
            'add_new_item'       => 'Aggiungi servizio',
            'edit_item'          => 'Modifica servizio',
            'view_item'          => 'Visualizza servizio',
        ],
        // no public URLs: shown only on the Servizi page and in interventi
        'public'            => false,
        'show_ui'           => true,
        'show_in_menu'      => true,
        'has_archive'       => false,
        'rewrite'           => false,
        'show_in_rest'      => true,
        // top-level = phase, children = services
        'hierarchical'      => true,
        'supports'          => ['title', 'page-attributes'],
        'menu_icon'         => 'dashicons-list-view',
    ]);
});

// register CPTs with Polylang so they are translatable
add_filter('pll_get_post_types', function($post_types) {
    $post_types['interventi'] = 'interventi';
    return $post_types;
});

// servizi aren't translatable (English in "_en" fields)
add_filter('pll_get_post_types', function($post_types) {
    unset($post_types['servizi']);
    return $post_types;
}, 99);

// destinazione_uso isn't translatable (English in "nome_en")
add_filter('pll_get_taxonomies', function($taxonomies) {
    unset($taxonomies['destinazione_uso']);
    return $taxonomies;
}, 99);

// project metadata, copied as-is to translations
add_filter('pll_copy_post_metas', function($metas, $sync) {
    $interventi_metas = [
        'copertina',
        'anno_inizio',
        'anno_fine',
        'posizione',
        'committenza',
        'team',
        'budget',
        'categoria',
        'servizi',
        'articoli',
        'galleria',
    ];
    return array_merge($metas, $interventi_metas);
}, 10, 2);

// list column: terms live on the Italian intervento, so translations show the
// original's (core's taxonomy column would read the translation's own, empty)
add_filter('manage_interventi_posts_columns', function($columns) {
    $column = ['destinazione_uso' => 'Destinazioni d\'uso'];
    $pos = array_search('date', array_keys($columns), true);
    if ($pos === false) return $columns + $column;
    return array_slice($columns, 0, $pos, true) + $column + array_slice($columns, $pos, null, true);
});

add_action('manage_interventi_posts_custom_column', function($column, $post_id) {
    if ($column !== 'destinazione_uso') return;
    $terms = sp_intervento_terms('destinazione_uso', $post_id);
    if (!$terms) {
        echo '<span aria-hidden="true">—</span>';
        return;
    }
    echo esc_html(implode(', ', wp_list_pluck($terms, 'name')));
}, 10, 2);

// internal tags: no slug/description
add_filter('manage_edit-destinazione_uso_columns', function($columns) {
    unset($columns['description']);
    return $columns;
});

add_action('admin_head-edit-tags.php', 'sp_hide_destinazione_uso_term_fields');
add_action('admin_head-term.php', 'sp_hide_destinazione_uso_term_fields');
function sp_hide_destinazione_uso_term_fields() {
    $screen = get_current_screen();
    if (!$screen || $screen->taxonomy !== 'destinazione_uso') return;
    ?>
    <style>
        .term-slug-wrap,
        .term-description-wrap { display: none; }
    </style>
    <?php
}

// archive: every intervento on one page; filters and "Mostra altri" work client-side over the full set
add_action('pre_get_posts', function($query) {
    if (is_admin() || !$query->is_main_query() || !$query->is_post_type_archive('interventi')) return;
    $query->set('posts_per_page', -1);
    $query->set('no_found_rows', true);
});

// --- Title length -------------------------------------------------------------
// the longest title (91 chars, English) rounded up; keeps cards and headings in shape

const SP_INTERVENTI_TITLE_MAX = 100;

// editor: hard limit and live counter under the title
add_action('admin_footer-post.php', 'sp_interventi_title_counter');
add_action('admin_footer-post-new.php', 'sp_interventi_title_counter');
function sp_interventi_title_counter() {
    $screen = get_current_screen();
    if (!$screen || $screen->post_type !== 'interventi') return;
    ?>
    <script>
    (function () {
        var title = document.getElementById('title');
        if (!title) return;
        var max = <?php echo (int) SP_INTERVENTI_TITLE_MAX; ?>;
        title.maxLength = max;
        var counter = document.createElement('p');
        counter.className = 'description';
        title.closest('#titlewrap').after(counter);
        function update() { counter.textContent = title.value.length + ' / ' + max + ' caratteri'; }
        title.addEventListener('input', update);
        update();
    })();
    </script>
    <?php
}

// REST (API imports, block editor): reject longer titles
add_filter('rest_pre_insert_interventi', function($prepared_post) {
    if (!isset($prepared_post->post_title)) return $prepared_post;
    $length = mb_strlen(wp_strip_all_tags($prepared_post->post_title));
    if ($length <= SP_INTERVENTI_TITLE_MAX) return $prepared_post;
    return new WP_Error(
        'sp_title_too_long',
        sprintf('Il titolo supera %d caratteri (%d).', SP_INTERVENTI_TITLE_MAX, $length),
        ['status' => 400]
    );
});
