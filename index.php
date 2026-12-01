<?php
/**
 * Main Index Template
 *
 * Standard WordPress Loop template with Turkish architectural preview for Phase 1.
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>

<section class="ls-section">
    <div class="ls-container">
        <div class="ls-glass-panel" style="padding: clamp(2rem, 5vw, 3.5rem); display: flex; flex-direction: column; gap: 1.5rem;">
            <div class="ls-flex-wrap">
                <span class="ls-badge ls-badge--accent">LEGENDARY SPORTS KOMPLEKSİ</span>
                <span class="ls-badge ls-badge--success">8 Olimpik Spor Branşı</span>
                <span class="ls-badge">Açık Kampüs &amp; 2 Katlı Mimari Tesis</span>
            </div>

            <h1>Mimari Hassasiyet ve Lüks Spor Deneyimi</h1>
            <p style="max-width: 760px; font-size: 1.1rem;">
                Legendary Sports; açık ve kapalı futbol sahaları, çifte basketbol kortları, olimpik yüzme havuzları, profesyonel boks ringi, VIP fitness merkezi ve uzman PT kadrosuyla hizmetinizdedir.
            </p>

            <div class="ls-flex-wrap">
                <a href="<?php echo esc_url( ls_get_page_url( 'pt-paketler' ) ); ?>" class="ls-btn ls-btn--primary ls-btn--lg">
                    PT Paketlerini İncele
                </a>
                <a href="<?php echo esc_url( ls_get_page_url( 'salonlar-ve-kiralama' ) ); ?>" class="ls-btn ls-btn--secondary ls-btn--lg">
                    Saha &amp; Salon Kirala
                </a>
                <a href="<?php echo esc_url( ls_get_page_url( 'antrenorler' ) ); ?>" class="ls-btn ls-btn--outline ls-btn--lg">
                    Antrenörleri Keşfet
                </a>
            </div>
        </div>

        <?php if ( have_posts() ) : ?>
            <div class="ls-grid-3" style="margin-top: 2.5rem;">
                <?php
                while ( have_posts() ) :
                    the_post();
                    ?>
                    <article id="post-<?php the_ID(); ?>" <?php post_class( 'ls-card ls-card--interactive' ); ?>>
                        <div class="ls-flex-between">
                            <?php
                            $ls_pto   = get_post_type_object( get_post_type() );
                            $ls_label = ( $ls_pto && isset( $ls_pto->labels->singular_name ) ) ? $ls_pto->labels->singular_name : 'İçerik';
                            ?>
                            <span class="ls-badge"><?php echo esc_html( $ls_label ); ?></span>
                        </div>
                        <h2 class="ls-heading-3">
                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                        </h2>
                        <div>
                            <?php the_excerpt(); ?>
                        </div>
                        <div style="margin-top: auto;">
                            <a href="<?php the_permalink(); ?>" class="ls-btn ls-btn--outline ls-btn--sm">
                                Detayları Görüntüle
                            </a>
                        </div>
                    </article>
                <?php endwhile; ?>
            </div>
        <?php else : ?>
            <div class="ls-card" style="margin-top: 2rem;">
                <h2>İçerik Bulunamadı</h2>
                <p>Aradığınız kriterlere uygun bir kayıt bulunamadı. Lütfen üst menüden spor alanlarımızı inceleyin.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php
get_footer();
