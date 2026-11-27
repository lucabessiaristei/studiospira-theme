<?php get_header(); ?>

<main id="primary" class="site-main interventi-archive">

    <section class="py-5 py-md-a pt-lg-f pb-lg-c">
        <div class="container px-4">
            <?php get_template_part('template-parts/headline', null, ['title' => pll__('Interventi di restauro e recupero')]); ?>
        </div>
    </section>

    <?php if (have_posts()) : ?>
        <section class="pb-d pb-lg-g">
            <div class="container px-4">

                <?php get_template_part('template-parts/interventi-filters'); ?>

                <div class="interventi-grid-wrap pt-5 pt-lg-a pt-xxl-b">
                    <div class="interventi-grid intervento-cards row row-cols-1 row-cols-md-2 row-cols-lg-3 gx-3 gx-md-4 gx-lg-a gx-xl-c gy-4 gy-md-5 gy-lg-b gy-xl-d">
                        <?php while (have_posts()) :
                            the_post();
                            $fasi_slugs = wp_list_pluck(sp_intervento_fasi(get_the_ID()), 'post_name');

                            $destinazione_ids = sp_intervento_terms('destinazione_uso', get_the_ID(), ['fields' => 'ids']); // from the Italian original

                            $posizione = get_field('posizione');
                            $posizione_slug = $posizione ? sanitize_title($posizione) : '';
                        ?>
                            <div class="col"
                                 <?php // beyond the first batch until "Mostra altri"; main.js keeps the batch size in sync ?>
                                 <?php if ($wp_query->current_post >= 9) echo 'style="display: none;"'; ?>
                                 data-servizi="<?php echo esc_attr(implode(',', $fasi_slugs)); ?>"
                                 data-destinazione-uso="<?php echo esc_attr(implode(',', $destinazione_ids)); ?>"
                                 data-posizione="<?php echo esc_attr($posizione_slug); ?>">
                                <?php get_template_part('template-parts/intervento-card', null, [
                                    'intervento' => get_post(),
                                    'eager'      => $wp_query->current_post < 3, // first row is on screen at load
                                ]); ?>
                            </div>
                        <?php endwhile; ?>
                    </div>
                    <p class="interventi-grid__empty" aria-hidden="true">
                        <?php pll_e('Nessun intervento corrispondente ai filtri'); ?>
                    </p>
                    <?php // announces the result count after filtering (main.js) ?>
                    <p class="interventi-grid__status visually-hidden" role="status" data-template="<?php echo esc_attr(pll__('Interventi trovati: %d')); ?>"></p>
                </div>

                <div class="interventi-more dark mt-4 mt-md-5 mt-lg-b text-md-center"<?php if ($wp_query->post_count <= 9) echo ' hidden'; ?>>
                    <button type="button" class="interventi-more__btn sp-btn"><span class="sp-btn__label"><?php pll_e('Mostra altri'); ?></span></button>
                </div>

            </div>
        </section>
    <?php endif; ?>

</main>

<?php get_footer(); ?>
