<?php

// REST API for content entry. ACF fields come through show_in_rest on their groups;
// here the gallery and Polylang language/translation linking, which free
// Polylang doesn't expose over REST. Usage: docs/api-interventi.md

if (!defined('ABSPATH')) exit;

// a top-level field, not "meta": REST meta needs custom-fields support, which
// would add a Custom Fields box to the editor
add_action('rest_api_init', function() {
    register_rest_field('interventi', 'galleria', [
        'get_callback'    => fn($post) => sp_intervento_galleria($post['id']),
        'update_callback' => function($ids, $post) {
            update_post_meta($post->ID, 'galleria', array_values(array_filter(array_map('absint', (array) $ids))));
        },
        'schema'          => ['type' => 'array', 'items' => ['type' => 'integer'], 'description' => 'Attachment IDs, in display order. Set on the Italian intervento.'],
    ]);
});

function sp_rest_pll_ready() {
    return function_exists('pll_set_post_language') && function_exists('pll_save_post_translations');
}

add_action('rest_api_init', function() {
    if (!sp_rest_pll_ready()) return;

    register_rest_field('interventi', 'lang', [
        'get_callback' => fn($post) => pll_get_post_language($post['id']) ?: null,
        'schema'       => ['type' => 'string', 'description' => 'Language slug (it, en). Defaults to Italian on create.'],
    ]);

    register_rest_field('interventi', 'translation_of', [
        'get_callback' => fn($post) => sp_intervento_source($post['id']),
        'schema'       => ['type' => 'integer', 'description' => 'ID of the Italian intervento this one translates.'],
    ]);

    register_rest_field('interventi', 'translations', [
        'get_callback' => fn($post) => (object) pll_get_post_translations($post['id']),
        'schema'       => ['type' => 'object', 'readonly' => true, 'description' => 'Language slug => post ID.'],
    ]);
});

// validate before the post is written, so a bad request creates nothing
add_filter('rest_pre_insert_interventi', function($prepared, $request) {
    if (!sp_rest_pll_ready()) return $prepared;

    $default = pll_default_language();
    $post_id = (int) $request['id'];
    $lang    = $request->has_param('lang') ? (string) $request['lang'] : null;

    if ($lang !== null && !in_array($lang, pll_languages_list(['fields' => 'slug']), true)) {
        return new WP_Error('sp_invalid_lang', "Unknown language '$lang'.", ['status' => 400]);
    }

    if ($request->has_param('translation_of')) {
        $source = (int) $request['translation_of'];
        if (get_post_type($source) !== 'interventi' || pll_get_post_language($source) !== $default) {
            return new WP_Error('sp_invalid_source', 'translation_of must be the ID of an Italian intervento.', ['status' => 400]);
        }

        $target = $lang ?? ($post_id ? pll_get_post_language($post_id) : $default);
        if ($target === $default) {
            return new WP_Error('sp_invalid_lang', 'A translation needs lang set to a non-Italian language.', ['status' => 400]);
        }

        $existing = pll_get_post($source, $target);
        if ($existing && $existing !== $post_id) {
            return new WP_Error('sp_translation_exists', "Intervento $source already has a '$target' translation: $existing.", ['status' => 409]);
        }
    }

    return $prepared;
}, 10, 2);

add_action('rest_after_insert_interventi', function($post, $request, $creating) {
    if (!sp_rest_pll_ready()) return;

    if ($request->has_param('lang')) {
        pll_set_post_language($post->ID, $request['lang']);
    } elseif ($creating && !pll_get_post_language($post->ID)) {
        pll_set_post_language($post->ID, pll_default_language());
    }

    if ($request->has_param('translation_of')) {
        $source = (int) $request['translation_of'];
        $translations = pll_get_post_translations($source);
        $translations[pll_default_language()] = $source;
        $translations[pll_get_post_language($post->ID)] = $post->ID;
        pll_save_post_translations($translations);
    }
}, 10, 3);

// servizi: over REST the phase is the core "parent" field (Fase is only the admin
// UI for it and is never stored), so it mustn't be required there
add_filter('acf/load_field/key=field_servizi_fase', function($field) {
    if (defined('REST_REQUEST') && REST_REQUEST) $field['required'] = 0;
    return $field;
});
