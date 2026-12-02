<?php

if (!defined('ABSPATH')) exit;

add_action('acf/init', function() {
    if (!function_exists('acf_add_local_field_group')) return;

    acf_add_local_field_group([
        'key'    => 'group_pubblicazioni',
        'show_in_rest' => 1,
        'title'  => 'Dati pubblicazione',
        'fields' => [

            [
                'key'          => 'field_pubblicazioni_titolo_en',
                'name'         => 'titolo_en',
                'label'        => 'Titolo (EN)',
                'type'         => 'text',
                'required'     => 0,
                'instructions' => "I campi (EN) sono opzionali: se vuoti, sul sito inglese viene mostrato il testo italiano.",
            ],
            [
                'key'      => 'field_pubblicazioni_sottotitolo',
                'name'     => 'sottotitolo',
                'label'    => 'Sottotitolo',
                'type'     => 'text',
                'required' => 0,
                'wrapper'  => ['width' => 50],
            ],
            [
                'key'      => 'field_pubblicazioni_sottotitolo_en',
                'name'     => 'sottotitolo_en',
                'label'    => 'Sottotitolo (EN)',
                'type'     => 'text',
                'required' => 0,
                'wrapper'  => ['width' => 50],
            ],
            [
                'key'           => 'field_pubblicazioni_copertina',
                'name'          => 'copertina',
                'label'         => 'Copertina',
                'type'          => 'image',
                'required'      => 0,
                'return_format' => 'array',
                'instructions'  => 'Ratio verticale tipo A4 (5:7 circa).',
            ],
            [
                'key'      => 'field_pubblicazioni_a_cura_di',
                'name'     => 'a_cura_di',
                'label'    => 'A cura di',
                'type'     => 'text',
                'required' => 0,
                'instructions' => 'Curatore o autore principale, es. Maurizio De Vita',
            ],
            [
                'key'      => 'field_pubblicazioni_editore',
                'name'     => 'editore',
                'label'    => 'Editore',
                'type'     => 'text',
                'required' => 0,
            ],
            [
                'key'      => 'field_pubblicazioni_anno',
                'name'     => 'anno',
                'label'    => 'Anno',
                'type'     => 'number',
                'required' => 0,
                'min'      => 1900,
                'max'      => 2100,
                'step'     => 1,
            ],
            [
                'key'      => 'field_pubblicazioni_isbn',
                'name'     => 'isbn',
                'label'    => 'ISBN',
                'type'     => 'text',
                'required' => 0,
            ],
            [
                'key'      => 'field_pubblicazioni_pagine',
                'name'     => 'pagine',
                'label'    => 'Pagine',
                'type'     => 'number',
                'required' => 0,
                'min'      => 1,
                'step'     => 1,
            ],
            [
                'key'          => 'field_pubblicazioni_info',
                'name'         => 'info',
                'label'        => 'Info',
                'type'         => 'textarea',
                'required'     => 0,
                'rows'         => 4,
                'instructions' => 'Note estese: saggio, pagine del contributo, autore specifico.',
                'wrapper'      => ['width' => 50],
            ],
            [
                'key'          => 'field_pubblicazioni_info_en',
                'name'         => 'info_en',
                'label'        => 'Info (EN)',
                'type'         => 'textarea',
                'required'     => 0,
                'rows'         => 4,
                'wrapper'      => ['width' => 50],
            ],
            [
                'key'           => 'field_pubblicazioni_tipo_url',
                'name'          => 'tipo_url',
                'label'         => 'Tipo link',
                'type'          => 'radio',
                'required'      => 0,
                'choices'       => [
                    'acquisto' => 'Acquisto',
                    'download' => 'Download',
                ],
                'default_value' => 'acquisto',
                'layout'        => 'horizontal',
                'allow_null'    => 1,
            ],
            [
                'key'              => 'field_pubblicazioni_url',
                'name'             => 'url',
                'label'            => 'URL',
                'type'             => 'url',
                'required'         => 0,
                'conditional_logic'=> [[
                    ['field' => 'field_pubblicazioni_tipo_url', 'operator' => '==', 'value' => 'acquisto'],
                ]],
            ],
            [
                'key'               => 'field_pubblicazioni_file',
                'name'              => 'file',
                'label'             => 'File',
                'type'              => 'file',
                'required'          => 1,
                'return_format'     => 'id',
                'library'           => 'all',
                'mime_types'        => SP_DOWNLOAD_MIME_TYPES,
                'instructions'      => 'PDF o documento di testo (doc, docx, odt, rtf, txt).',
                'conditional_logic' => [[
                    ['field' => 'field_pubblicazioni_tipo_url', 'operator' => '==', 'value' => 'download'],
                ]],
            ],
        ],
        'location' => [[
            ['param' => 'post_type', 'operator' => '==', 'value' => 'pubblicazioni'],
        ]],
        'menu_order'      => 0,
        'position'        => 'normal',
        'style'           => 'default',
        'label_placement' => 'top',
    ]);
});
