<?php
/**
 * Template Name: Antrenörler
 *
 * Trainers Directory (`page-antrenorler.php`) filterable by all 8 sport branches,
 * displaying Specialization, Bio preview, Certificates count, and Online Takvim link.
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;

$ls_branches = function_exists( 'ls_get_sport_branches' ) ? ls_get_sport_branches() : array();
$ls_trainers = get_posts(
    array(
        'post_type'      => 'antrenor',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'orderby'        => 'menu_order date',
        'order'          => 'ASC',
    )
);

get_header();
?>

<section class="ls-section">
    <div class="ls-container ls-flex-col ls-gap-lg">
        <!-- Header & Sport Filter Bar -->
        <div class="ls-glass-panel" style="padding: clamp(2rem, 4vw, 3rem); display: flex; flex-direction: column; gap: 1.5rem;">
            <div class="ls-flex-col ls-gap-xs">
                <span class="ls-badge ls-badge--accent">AKADEMİK VE MİLLİ SPORCU KADROSU</span>
                <h1>Uzman Antrenörlerimiz</h1>
                <p style="max-width: 780px;">
                    Her biri kendi branşında uluslararası federasyon lisansına, akademik spor bilimleri diplomasına ve profesyonel saha deneyimine sahip antrenörlerimizin özgeçmişlerini, sertifikalarını ve canlı online takvimlerini inceleyin.
                </p>
            </div>

            <div class="ls-filter-bar" role="tablist" aria-label="Spor Branşına Göre Antrenör Filtresi" data-ls-filter-group=".js-trainer-card">
                <button type="button" class="ls-filter-tab is-active" role="tab" aria-selected="true" data-ls-filter="all">
                    Tüm Branşlar (<?php echo count( $ls_trainers ); ?>)
                </button>
                <?php foreach ( $ls_branches as $key => $label ) : ?>
                    <button type="button" class="ls-filter-tab" role="tab" aria-selected="false" data-ls-filter="<?php echo esc_attr( $key ); ?>">
                        <?php echo esc_html( $label ); ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Trainers Grid -->
        <div class="ls-grid-3">
            <?php foreach ( $ls_trainers as $tr_index => $tr ) : ?>
                <?php
                $spor_dali     = get_post_meta( $tr->ID, 'spor_dali', true ) ?: 'fitness';
                $spor_label    = function_exists( 'ls_get_sport_label' ) ? ls_get_sport_label( $spor_dali ) : $spor_dali;
                $uzmanlik      = get_post_meta( $tr->ID, 'uzmanlik', true );
                $deneyim       = (int) get_post_meta( $tr->ID, 'deneyim_yili', true ) ?: 10;
                $ozgecmis      = get_post_meta( $tr->ID, 'ozgecmis', true ) ?: $tr->post_content;
                $sertifikalar  = array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $tr->ID, 'sertifikalar', true ) ) ) );
                $musait_gunler = get_post_meta( $tr->ID, 'musait_gunler', true );

                $words         = explode( ' ', trim( $tr->post_title ) );
                $trainer_photo = function_exists( 'ls_get_trainer_image' ) ? ls_get_trainer_image( $tr->ID ) : '';
                $tr_rating     = function_exists( 'ls_get_rating_summary' ) ? ls_get_rating_summary( 'antrenor', $tr->ID ) : array( 'avg' => 0, 'count' => 0, 'formatted' => '0.0' );
                ?>
                <article
                    class="ls-card ls-card--interactive ls-card--media js-trainer-card"
                    data-ls-category="<?php echo esc_attr( $spor_dali ); ?>"
                    data-reveal="up"
                    data-reveal-delay="<?php echo esc_attr( (string) ( ( $tr_index % 3 ) * 55 ) ); ?>"
                >
                    <a href="<?php echo esc_url( get_permalink( $tr->ID ) ); ?>" class="ls-media-header ls-media-header--portrait" aria-label="<?php echo esc_attr( $tr->post_title . ' profilini görüntüle' ); ?>">
                        <img
                            src="<?php echo esc_url( $trainer_photo ); ?>"
                            alt="<?php echo esc_attr( $tr->post_title . ' — ' . $spor_label . ' Antrenörü' ); ?>"
                            class="ls-media-img ls-media-img--portrait"
                            loading="lazy"
                        >
                        <div class="ls-media-fade" aria-hidden="true"></div>
                        <div class="ls-media-badges">
                            <span class="ls-badge ls-badge--violet-solid"><?php echo esc_html( $spor_label ); ?></span>
                            <span class="ls-badge ls-badge--dark"><?php echo esc_html( $deneyim . ' Yıl Deneyim' ); ?></span>
                            <?php if ( $tr_rating['count'] > 0 ) : ?>
                                <span class="ls-star-pill" aria-label="<?php echo esc_attr( 'Ortalama puan ' . $tr_rating['formatted'] . ', ' . $tr_rating['count'] . ' değerlendirme' ); ?>">
                                    ★ <?php echo esc_html( $tr_rating['formatted'] . ' (' . $tr_rating['count'] . ')' ); ?>
                                </span>
                            <?php else : ?>
                                <span class="ls-star-pill ls-star-pill--muted">★ Yeni</span>
                            <?php endif; ?>
                        </div>
                    </a>

                    <div class="ls-card__body">
                        <div class="ls-flex-col" style="gap: 0.25rem;">
                            <h2 class="ls-heading-3">
                                <a href="<?php echo esc_url( get_permalink( $tr->ID ) ); ?>">
                                    <?php echo esc_html( $tr->post_title ); ?>
                                </a>
                            </h2>
                            <span style="font-size: 0.85rem; color: var(--ls-secondary); font-weight: 600;">
                                <?php echo esc_html( $uzmanlik ); ?>
                            </span>
                        </div>

                        <p style="font-size: 0.9rem;">
                            <?php echo esc_html( wp_trim_words( $ozgecmis, 24, '...' ) ); ?>
                        </p>

                        <!-- Certificates Preview -->
                        <div class="ls-flex-col" style="gap: 0.45rem;">
                            <span style="font-size: 0.76rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--ls-accent-hover);">
                                Sertifika ve Belgeler (<?php echo count( $sertifikalar ); ?>)
                            </span>
                            <ul class="ls-check-list">
                                <?php foreach ( array_slice( $sertifikalar, 0, 3 ) as $cert ) : ?>
                                    <li class="ls-check-item">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                                            <circle cx="12" cy="8" r="6"></circle>
                                            <path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"></path>
                                        </svg>
                                        <span><?php echo esc_html( $cert ); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>

                        <!-- Schedule Summary -->
                        <div class="ls-glass-panel" style="padding: 0.85rem 1rem; font-size: 0.82rem;">
                            <span style="color: var(--ls-text-muted); display: block;">Müsaitlik Takvimi:</span>
                            <strong style="color: var(--ls-text-light);"><?php echo esc_html( $musait_gunler ); ?></strong>
                        </div>

                        <div class="ls-flex-wrap" style="margin-top: auto; padding-top: 0.5rem;">
                            <a href="<?php echo esc_url( get_permalink( $tr->ID ) ); ?>" class="ls-btn ls-btn--primary ls-btn--full">
                                Özgeçmiş &amp; Online Takvim
                            </a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php
get_footer();
