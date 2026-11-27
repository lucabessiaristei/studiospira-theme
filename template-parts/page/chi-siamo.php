<?php
$banner_photo   = sp_shared_field('banner_photo'); // always the Italian page's, see i18n-fields.php
$fondazione     = get_field('fondazione');
$interventi     = get_field('interventi');
$sede           = get_field('sede');
$certificazione = get_field('certificazione');
$articoli       = sp_published_ids(get_field('articoli'));       // relationship, array of IDs
$pubblicazioni  = sp_published_ids(get_field('pubblicazioni'));   // relationship, array of IDs
?>

<?php if ($banner_photo) : ?>
    <div class="hero-photo mb-5 mb-lg-a">
        <?php echo sp_banner_image($banner_photo); ?>
    </div>
<?php endif; ?>

<div class="row g-0">

    <div class="chi-siamo__main col-12 col-lg-7 mt-5 mt-lg-0">

        <div class="entry-content">
            <?php the_content(); ?>
        </div>

        <div class="chi-siamo__servizi-cta dark mt-4 mt-md-5 mt-lg-b">
            <a href="<?php echo esc_url(sp_page_url('servizi')); ?>" class="sp-btn"><span class="sp-btn__label"><?php pll_e('Tutti i servizi'); ?></span></a>
        </div>

    </div>

    <aside class="chi-siamo__dati col-12 col-lg-4 offset-lg-1 d-lg-flex flex-column justify-content-between gap-5">

        <div class="chi-siamo__dati-list w-100 order-first d-flex flex-column">

            <?php if ($fondazione) : ?>
                <div class="intervento__dato d-grid align-items-baseline gap-3">
                    <span class="secondary-font fs-mono-body text-textlight"><?php pll_e('Fondazione'); ?></span>
                    <span><?php echo esc_html($fondazione); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($interventi) : ?>
                <div class="intervento__dato d-grid align-items-baseline gap-3">
                    <span class="secondary-font fs-mono-body text-textlight"><?php pll_e('Interventi'); ?></span>
                    <span><?php echo esc_html($interventi); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($sede) : ?>
                <div class="intervento__dato d-grid align-items-baseline gap-3">
                    <span class="secondary-font fs-mono-body text-textlight"><?php pll_e('Sede'); ?></span>
                    <span><?php echo esc_html($sede); ?></span>
                </div>
            <?php endif; ?>

        </div>

        <?php if ($certificazione) : ?>
            <div class="chi-siamo__certificazione w-100 mt-5 mt-lg-0">
                <div class="chi-siamo__certificazione-loghi d-flex flex-wrap mb-4 align-items-center justify-content-start">
                    <img class="chi-siamo__certificazione-img" src="<?php echo esc_url(get_stylesheet_directory_uri() . '/assets/certificazioni/iso_9001.svg'); ?>" alt="ISO 9001">
                    <img class="chi-siamo__certificazione-img" src="<?php echo esc_url(get_stylesheet_directory_uri() . '/assets/certificazioni/uni_pdr_125.svg'); ?>" alt="UNI/PdR 125">
                    <img class="chi-siamo__certificazione-img" src="<?php echo esc_url(get_stylesheet_directory_uri() . '/assets/certificazioni/accredia.svg'); ?>" alt="Accredia">
                </div>
                <p class="chi-siamo__certificazione-testo fs-body-small text-textlight mb-0"><?php echo nl2br(esc_html($certificazione)); ?></p>
                <?php if (sp_parita_pdf_url()) : ?>
                    <p class="chi-siamo__certificazione-testo fs-body-small text-textlight mt-3 mb-0">
                        <a href="<?php echo esc_url(sp_parita_pdf_url()); ?>" target="_blank" rel="noopener"><?php pll_e('Politica per la parità di genere'); ?><?php echo sp_new_tab_hint(); ?></a>
                    </p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </aside>

    <div class="col-12">

        <?php if ($articoli) : ?>
            <div class="mt-a mt-lg-f">
                <h3 class="section-label pb-3 d-flex align-items-center"><?php pll_e('Articoli'); ?></h3>
                <div class="intervento__articoli pt-4 pt-lg-5 border-top">
                    <?php foreach ($articoli as $aid) :
                        $a_url = get_field('url', $aid);
                        $a_dl  = (get_field('tipo_url', $aid) === 'download');
                    ?>
                        <div class="intervento__articolo py-3 d-flex justify-content-between align-items-center gap-3 border-bottom">
                            <span><?php echo esc_html(sp_title_i18n($aid)); ?></span>
                            <a href="<?php echo esc_url($a_url); ?>" class="sp-btn ghost no-underline"
                                <?php echo $a_dl ? 'download' : 'target="_blank" rel="noopener"'; ?>>
                                <?php pll_e('Leggi articolo'); ?><?php if (!$a_dl) echo sp_new_tab_hint(); ?>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($pubblicazioni) : ?>
            <div class="mt-a mt-lg-f pb-5 border-bottom">
                <h3 class="section-label pb-3 d-flex align-items-center"><?php pll_e('Pubblicazioni'); ?></h3>
                <div class="chi-siamo__pubblicazioni pt-5 pt-lg-a d-flex flex-column gap-5 gap-md-b border-top">
                    <?php foreach ($pubblicazioni as $pid) :
                        $p_sottotitolo = sp_field_i18n('sottotitolo', $pid);
                        $p_copertina   = get_field('copertina', $pid);
                        $p_a_cura_di   = get_field('a_cura_di', $pid);
                        $p_editore     = get_field('editore', $pid);
                        $p_anno        = get_field('anno', $pid);
                        $p_isbn        = get_field('isbn', $pid);
                        $p_pagine      = get_field('pagine', $pid);
                        $p_url         = get_field('url', $pid);
                        $p_dl          = (get_field('tipo_url', $pid) === 'download');
                    ?>
                        <?php $p_link_attrs = $p_dl ? 'download' : 'target="_blank" rel="noopener"'; ?>
                        <div class="chi-siamo__pubblicazione d-md-flex gap-4">

                            <div class="chi-siamo__pubblicazione-info">

                                <div class="chi-siamo__pubblicazione-testa">
                                    <h4 class="mb-3">
                                        <?php if ($p_url) : ?>
                                            <a href="<?php echo esc_url($p_url); ?>" class="chi-siamo__pubblicazione-title-link"
                                                <?php echo $p_link_attrs; ?>><?php echo esc_html(sp_title_i18n($pid)); ?><?php if (!$p_dl) echo sp_new_tab_hint(); ?></a>
                                        <?php else : ?>
                                            <?php echo esc_html(sp_title_i18n($pid)); ?>
                                        <?php endif; ?>
                                    </h4>

                                    <?php if ($p_sottotitolo) : ?>
                                        <p class="mb-3 mb-md-5 text-textlight"><?php echo esc_html($p_sottotitolo); ?></p>
                                    <?php endif; ?>
                                </div>

                                <div class="chi-siamo__pubblicazione-dati mt-md-3 d-flex flex-column gap-2">
                                    <?php if ($p_a_cura_di) : ?>
                                        <div class="intervento__dato d-grid align-items-baseline gap-3">
                                            <span class="secondary-font fs-mono-body text-textlight"><?php pll_e('A cura di'); ?></span>
                                            <span><?php echo esc_html($p_a_cura_di); ?></span>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($p_editore) : ?>
                                        <div class="intervento__dato d-grid align-items-baseline gap-3">
                                            <span class="secondary-font fs-mono-body text-textlight"><?php pll_e('Editore'); ?></span>
                                            <span><?php echo esc_html($p_editore); ?></span>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($p_anno) : ?>
                                        <div class="intervento__dato d-grid align-items-baseline gap-3">
                                            <span class="secondary-font fs-mono-body text-textlight"><?php pll_e('Anno'); ?></span>
                                            <span><?php echo esc_html($p_anno); ?></span>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($p_isbn) : ?>
                                        <div class="intervento__dato d-grid align-items-baseline gap-3">
                                            <span class="secondary-font fs-mono-body text-textlight"><?php pll_e('ISBN'); ?></span>
                                            <span><?php echo esc_html($p_isbn); ?></span>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($p_pagine) : ?>
                                        <div class="intervento__dato d-grid align-items-baseline gap-3">
                                            <span class="secondary-font fs-mono-body text-textlight"><?php pll_e('Pagine'); ?></span>
                                            <span><?php echo esc_html($p_pagine); ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>

                            </div>

                            <div class="chi-siamo__pubblicazione-cover position-md-relative">
                                <?php if ($p_copertina) : ?>
                                    <?php if ($p_url) : ?>
                                        <a href="<?php echo esc_url($p_url); ?>" class="chi-siamo__pubblicazione-cover-link" aria-hidden="true" tabindex="-1"
                                            <?php echo $p_link_attrs; ?>>
                                        <?php endif; ?>
                                        <?php echo sp_image($p_copertina, 'medium_large', '(max-width: 767.98px) 40vw, 200px', ['class' => 'chi-siamo__pubblicazione-cover-img']); ?>
                                        <?php if ($p_url) : ?>
                                        </a>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <?php if ($p_url) : ?>
                                    <div class="chi-siamo__pubblicazione-cta dark position-md-absolute bottom-0 w-100">
                                        <a href="<?php echo esc_url($p_url); ?>" class="sp-btn w-100 justify-content-center"
                                            <?php echo $p_link_attrs; ?>>
                                            <span class="sp-btn__label"><?php echo esc_html($p_dl ? pll__('Scarica') : pll__('Compra')); ?></span><?php if (!$p_dl) echo sp_new_tab_hint(); ?>
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>

                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

</div>