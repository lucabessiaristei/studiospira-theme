<?php

// a post that stops being public (trash, draft, private, deleted) is unlinked from every
// hand-picked list that pointed to it: intervento articoli, Chi siamo articoli/pubblicazioni,
// Servizi examples, home featured. Republishing doesn't link it back.

if (!defined('ABSPATH')) exit;

const SP_LINKED_TYPES = ['articoli', 'pubblicazioni', 'interventi'];

// relationship meta keys that can hold the ID (LIKE patterns, already escaped)
function sp_relationship_meta_patterns() {
    global $wpdb;
    return [
        'articoli',
        'pubblicazioni',
        $wpdb->esc_like('esempi_fase_') . '%',
    ];
}

// removes one post ID from all the lists above
function sp_unlink_post($post_id) {
    global $wpdb;
    $post_id = (int) $post_id;
    if (!$post_id) return;

    foreach (sp_relationship_meta_patterns() as $pattern) {
        // ACF stores relationships as serialized arrays of string IDs: s:2:"12"
        // revisions skipped: update_post_meta() on a revision writes to its parent
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT DISTINCT pm.post_id, pm.meta_key FROM {$wpdb->postmeta} pm
             JOIN {$wpdb->posts} p ON p.ID = pm.post_id
             WHERE p.post_type <> 'revision' AND pm.meta_key LIKE %s AND pm.meta_value LIKE %s",
            $pattern,
            '%"' . $post_id . '"%'
        ));
        foreach ($rows as $row) {
            $ids  = (array) get_post_meta($row->post_id, $row->meta_key, true);
            $kept = array_values(array_filter($ids, function($id) use ($post_id) {
                return (int) $id !== $post_id;
            }));
            if (count($kept) !== count($ids)) update_post_meta($row->post_id, $row->meta_key, $kept);
        }
    }

    $evidenza = get_option('sp_interventi_evidenza', false);
    if (is_array($evidenza) && in_array($post_id, array_map('intval', $evidenza), true)) {
        update_option('sp_interventi_evidenza', array_values(array_filter($evidenza, function($id) use ($post_id) {
            return (int) $id !== $post_id;
        })));
    }
}

add_action('transition_post_status', function($new_status, $old_status, $post) {
    if ($old_status !== 'publish' || $new_status === 'publish') return;
    if (!in_array($post->post_type, SP_LINKED_TYPES, true)) return;
    sp_unlink_post($post->ID);
}, 10, 3);

// deleted without going through trash (e.g. REST force delete)
add_action('before_delete_post', function($post_id, $post) {
    if ($post && in_array($post->post_type, SP_LINKED_TYPES, true)) sp_unlink_post($post_id);
}, 10, 2);

// front-end safety net: only IDs of published posts
function sp_published_ids($ids) {
    return array_values(array_filter((array) $ids, function($id) {
        return $id && get_post_status((int) $id) === 'publish';
    }));
}
