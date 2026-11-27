<?php

if (!defined('ABSPATH')) exit;

add_action('admin_menu', function() {
    add_menu_page(
        'Footer',
        'Footer',
        'edit_pages', // editors too: the admin-only fields are locked for them, see below
        'footer-settings',
        'sp_render_footer_settings_page',
        'dashicons-phone',
        90 // near the bottom of the admin menu
    );
});

add_action('admin_init', function() {
    register_setting('sp_footer', 'sp_contatti_indirizzo',      ['sanitize_callback' => 'sanitize_text_field']);
    register_setting('sp_footer', 'sp_contatti_email',          ['sanitize_callback' => 'sanitize_email']);
    register_setting('sp_footer', 'sp_contatti_telefono',       ['sanitize_callback' => 'sanitize_text_field']);
    register_setting('sp_footer', 'sp_contatti_form_recipient', ['sanitize_callback' => 'sanitize_email']);
    register_setting('sp_footer', 'sp_turnstile_site_key',      ['sanitize_callback' => 'sanitize_text_field']);
    register_setting('sp_footer', 'sp_turnstile_secret_key',    ['sanitize_callback' => 'sanitize_text_field']);
    register_setting('sp_footer', 'sp_footer_registro_imprese', ['sanitize_callback' => 'sanitize_text_field']);
    register_setting('sp_footer', 'sp_footer_capitale_sociale', ['sanitize_callback' => 'sanitize_text_field']);
    register_setting('sp_footer', 'sp_footer_piva',             ['sanitize_callback' => 'sanitize_text_field']);
    register_setting('sp_footer', 'sp_footer_parita_pdf',       ['sanitize_callback' => 'absint']);

    add_settings_section('sp_footer_contatti', 'Contatti', '__return_false', 'footer-settings');

    add_settings_field(
        'sp_contatti_indirizzo',
        'Indirizzo',
        function() {
            printf(
                '<input type="text" name="sp_contatti_indirizzo" value="%s" class="regular-text">
                 <p class="description">L\'indirizzo della sede, mostrato in fondo al sito con un link diretto a Google Maps.</p>',
                esc_attr(get_option('sp_contatti_indirizzo'))
            );
        },
        'footer-settings',
        'sp_footer_contatti'
    );

    add_settings_field(
        'sp_contatti_email',
        'Email',
        function() {
            printf(
                '<input type="email" name="sp_contatti_email" value="%s" class="regular-text">
                 <p class="description">L\'email di contatto mostrata in fondo al sito.</p>',
                esc_attr(get_option('sp_contatti_email'))
            );
        },
        'footer-settings',
        'sp_footer_contatti'
    );

    add_settings_field(
        'sp_contatti_telefono',
        'Telefono',
        function() {
            printf(
                '<input type="text" name="sp_contatti_telefono" value="%s" class="regular-text">
                 <p class="description">Il numero di telefono mostrato in fondo al sito. Usa il formato internazionale, es. +39 06 1234567.</p>',
                esc_attr(get_option('sp_contatti_telefono'))
            );
        },
        'footer-settings',
        'sp_footer_contatti'
    );

    add_settings_field(
        'sp_contatti_form_recipient',
        'Email destinatario modulo',
        function() {
            printf(
                '<input type="email" name="sp_contatti_form_recipient" value="%s" class="regular-text"%s>
                 <p class="description">Indirizzo a cui arrivano i messaggi inviati dal form della pagina Contatti.</p>',
                esc_attr(get_option('sp_contatti_form_recipient')),
                sp_footer_locked_attr()
            );
        },
        'footer-settings',
        'sp_footer_contatti'
    );

    add_settings_section('sp_footer_turnstile', 'Cloudflare Turnstile', '__return_false', 'footer-settings');

    add_settings_field(
        'sp_turnstile_site_key',
        'Site Key',
        function() {
            printf(
                '<input type="text" name="sp_turnstile_site_key" value="%s" class="regular-text"%s>
                 <p class="description">Chiave pubblica del widget anti-spam, mostrata nel form dei contatti.</p>',
                esc_attr(get_option('sp_turnstile_site_key')),
                sp_footer_locked_attr()
            );
        },
        'footer-settings',
        'sp_footer_turnstile'
    );

    add_settings_field(
        'sp_turnstile_secret_key',
        'Secret Key',
        function() {
            printf(
                '<input type="password" name="sp_turnstile_secret_key" value="" placeholder="%s" class="regular-text" autocomplete="new-password"%s>
                 <p class="description">Chiave segreta, usata per la verifica lato server. Non condividerla. Per sostituirla incolla la nuova chiave; lasciando il campo vuoto resta quella salvata.</p>',
                // never printed: an empty input keeps the saved key
                get_option('sp_turnstile_secret_key') ? '••••••••••••' : '',
                sp_footer_locked_attr()
            );
        },
        'footer-settings',
        'sp_footer_turnstile'
    );

    add_settings_section('sp_footer_societa', 'Dati societari', '__return_false', 'footer-settings');

    add_settings_field(
        'sp_footer_registro_imprese',
        'Registro Imprese',
        function() {
            printf(
                '<input type="text" name="sp_footer_registro_imprese" value="%s" class="regular-text">
                 <p class="description">Es: Registro Imprese di Firenze</p>',
                esc_attr(get_option('sp_footer_registro_imprese'))
            );
        },
        'footer-settings',
        'sp_footer_societa'
    );

    add_settings_field(
        'sp_footer_capitale_sociale',
        'Capitale Sociale',
        function() {
            printf(
                '<input type="text" name="sp_footer_capitale_sociale" value="%s" class="regular-text">
                 <p class="description">Es: Capitale Sociale 10.000 € i.v.</p>',
                esc_attr(get_option('sp_footer_capitale_sociale'))
            );
        },
        'footer-settings',
        'sp_footer_societa'
    );

    add_settings_field(
        'sp_footer_piva',
        'Codice Fiscale / Partita IVA',
        function() {
            printf(
                '<input type="text" name="sp_footer_piva" value="%s" class="regular-text">
                 <p class="description">Es: C.F. / P.IVA 05449070480</p>',
                esc_attr(get_option('sp_footer_piva'))
            );
        },
        'footer-settings',
        'sp_footer_societa'
    );

    add_settings_section('sp_footer_documenti', 'Documenti', '__return_false', 'footer-settings');

    add_settings_field(
        'sp_footer_parita_pdf',
        'Politica per la parità di genere',
        function() {
            $id  = (int) get_option('sp_footer_parita_pdf');
            $url = $id ? wp_get_attachment_url($id) : '';
            ?>
            <div class="sp-footer-pdf">
                <input type="hidden" name="sp_footer_parita_pdf" value="<?php echo esc_attr($url ? $id : ''); ?>">
                <p class="sp-footer-pdf__file"<?php echo $url ? '' : ' hidden'; ?>>
                    <a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener"><?php echo esc_html($url ? wp_basename($url) : ''); ?></a>
                </p>
                <button type="button" class="button sp-footer-pdf__choose">Scegli PDF</button>
                <button type="button" class="button-link sp-footer-pdf__remove"<?php echo $url ? '' : ' hidden'; ?>>Rimuovi</button>
                <p class="description">Il PDF linkato nel footer accanto a Privacy Policy e nella pagina Chi siamo, sotto la certificazione. Se vuoto i link non vengono mostrati.</p>
            </div>
            <script>
            (function ($) {
                var root = $('.sp-footer-pdf'), frame;
                var input = root.find('input'), file = root.find('.sp-footer-pdf__file'), remove = root.find('.sp-footer-pdf__remove');
                root.find('.sp-footer-pdf__choose').on('click', function () {
                    if (!frame) {
                        frame = wp.media({ title: 'Scegli il PDF', library: { type: 'application/pdf' }, multiple: false });
                        frame.on('select', function () {
                            var pdf = frame.state().get('selection').first().toJSON();
                            input.val(pdf.id);
                            file.prop('hidden', false).find('a').attr('href', pdf.url).text(pdf.filename);
                            remove.prop('hidden', false);
                        });
                    }
                    frame.open();
                });
                remove.on('click', function () {
                    input.val('');
                    file.prop('hidden', true);
                    remove.prop('hidden', true);
                });
            })(jQuery);
            </script>
            <?php
        },
        'footer-settings',
        'sp_footer_documenti'
    );
});

add_action('admin_enqueue_scripts', function($hook) {
    if ($hook === 'toplevel_page_footer-settings') wp_enqueue_media();
});

// URL of the gender equality policy PDF, '' if not set
function sp_parita_pdf_url() {
    $id = (int) get_option('sp_footer_parita_pdf');
    return $id ? (string) wp_get_attachment_url($id) : '';
}

function sp_render_footer_settings_page() {
    ?>
    <div class="wrap">
        <h1>Footer</h1>
        <form method="post" action="options.php">
            <?php
            settings_fields('sp_footer');
            do_settings_sections('footer-settings');
            submit_button();
            ?>
        </form>
    </div>
    <?php
}

// --- Admin-only fields -----------------------------------------------------------
// greyed out for editors, enforced server side too
const SP_FOOTER_ADMIN_ONLY = ['sp_contatti_form_recipient', 'sp_turnstile_site_key', 'sp_turnstile_secret_key'];

function sp_footer_locked_attr() {
    return current_user_can('manage_options') ? '' : ' disabled title="Modificabile solo dagli amministratori"';
}

// editors may save the page (options.php checks this capability)
add_filter('option_page_capability_sp_footer', function() {
    return 'edit_pages';
});

// an empty submission keeps the saved key
add_filter('pre_update_option_sp_turnstile_secret_key', function($value, $old) {
    return $value === '' ? $old : $value;
}, 5, 2);

foreach (SP_FOOTER_ADMIN_ONLY as $option) {
    add_filter('pre_update_option_' . $option, function($value, $old) {
        return current_user_can('manage_options') ? $value : $old;
    }, 10, 2);
}
