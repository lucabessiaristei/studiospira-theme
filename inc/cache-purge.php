<?php
// Any content change made in the admin clears the whole LiteSpeed cache
// (visitors' copy and the editor's own logged-in copy), so it goes live at once.
// LiteSpeed alone misses the theme's settings pages (In evidenza, Footer).
// Harmless without the plugin: the actions just have no listener.

if (!defined('ABSPATH')) exit;

function sp_purge_cache() {
    static $done = false;
    if ($done) return;
    $done = true;
    do_action('litespeed_purge_all');
    do_action('litespeed_purge_private_all');
}

add_action('save_post', function($post_id) {
    if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) return;
    sp_purge_cache();
});
add_action('deleted_post', 'sp_purge_cache');
add_action('trashed_post', 'sp_purge_cache');
add_action('untrashed_post', 'sp_purge_cache');

add_action('created_term', 'sp_purge_cache');
add_action('edited_term', 'sp_purge_cache');
add_action('delete_term', 'sp_purge_cache');

add_action('wp_update_nav_menu', 'sp_purge_cache');

// theme settings pages: every option they save starts with "sp_"
add_action('updated_option', function($option) {
    if (strpos($option, 'sp_') === 0) sp_purge_cache();
});
add_action('added_option', function($option) {
    if (strpos($option, 'sp_') === 0) sp_purge_cache();
});
