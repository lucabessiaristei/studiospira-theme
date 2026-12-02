<?php

if (!defined('ABSPATH')) exit;

add_action('acf/init', function() {
    if (!function_exists('acf_add_local_field_group')) return;

    acf_add_local_field_group([
        'key'    => 'group_articoli',
        'show_in_rest' => 1,
        'title'  => 'Dati articolo',
        'fields' => [

            [
                'key'          => 'field_articoli_titolo_en',
                'name'         => 'titolo_en',
                'label'        => 'Titolo (EN)',
                'type'         => 'text',
                'required'     => 0,
                'instructions' => "Se vuoto, sul sito inglese viene mostrato il titolo italiano.",
            ],
            [
                'key'           => 'field_articoli_tipo_url',
                'name'          => 'tipo_url',
                'label'         => 'Tipo link',
                'type'          => 'radio',
                'required'      => 0,
                'choices'       => [
                    'esterno'  => 'Esterno',
                    'download' => 'Download',
                ],
                'default_value' => 'esterno',
                'layout'        => 'horizontal',
                'allow_null'    => 0,
            ],
            [
                'key'               => 'field_articoli_url',
                'name'              => 'url',
                'label'             => 'URL',
                'type'              => 'url',
                'required'          => 1,
                'conditional_logic' => [[
                    ['field' => 'field_articoli_tipo_url', 'operator' => '!=', 'value' => 'download'],
                ]],
            ],
            [
                'key'               => 'field_articoli_file',
                'name'              => 'file',
                'label'             => 'File',
                'type'              => 'file',
                'required'          => 1,
                'return_format'     => 'id',
                'library'           => 'all',
                'mime_types'        => SP_DOWNLOAD_MIME_TYPES,
                'instructions'      => 'PDF o documento di testo (doc, docx, odt, rtf, txt).',
                'conditional_logic' => [[
                    ['field' => 'field_articoli_tipo_url', 'operator' => '==', 'value' => 'download'],
                ]],
            ],
        ],
        'location' => [[
            ['param' => 'post_type', 'operator' => '==', 'value' => 'articoli'],
        ]],
        'menu_order'      => 0,
        'position'        => 'normal',
        'style'           => 'default',
        'label_placement' => 'top',
    ]);
});
