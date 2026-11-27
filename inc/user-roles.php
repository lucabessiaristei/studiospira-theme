<?php

if (!defined('ABSPATH')) exit;

add_action('init', function() {
    if (get_role('sp_content_editor')) return;

    $editor = get_role('editor');
    if (!$editor) return;

    add_role('sp_content_editor', 'Redattore contenuti', $editor->capabilities);
});

add_action('admin_menu', function() {
    if (!current_user_can('sp_content_editor')) return;

    // Articoli (blog) and Commenti are hidden for everyone, see cpt-articoli.php
    remove_menu_page('tools.php');          // Strumenti
}, 999);

// pages: the content editor edits existing ones, can't create or delete them.
// Checked at runtime, nothing stored in the role.
add_filter('register_post_type_args', function($args, $post_type) {
    if ($post_type !== 'page') return $args;
    $args['capabilities'] = ($args['capabilities'] ?? []) + ['create_posts' => 'create_pages'];
    return $args;
}, 10, 2);

add_filter('user_has_cap', function($allcaps, $caps, $args, $user) {
    $is_content_editor = in_array('sp_content_editor', (array) $user->roles, true);

    // create_pages isn't a stored capability: whoever edits pages has it
    if (in_array('create_pages', $caps, true)) {
        $allcaps['create_pages'] = !$is_content_editor && !empty($allcaps['edit_pages']);
    }

    if ($is_content_editor) {
        foreach (['delete_pages', 'delete_published_pages', 'delete_others_pages', 'delete_private_pages'] as $cap) {
            $allcaps[$cap] = false;
        }
    }

    return $allcaps;
}, 10, 4);
