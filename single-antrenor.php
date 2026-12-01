<?php
/**
 * Single Trainer Profile (`single-antrenor.php`)
 *
 * Displays full trainer profile:
 * - Fotoğraf / Avatar & Branş Rozeti
 * - Uzmanlık Alanı & Deneyim Yılı
 * - Özgeçmiş (CV / Biyografi)
 * - Sertifika ve Belgeler (Onaylı Belgeler Listesi)
 * - İnteraktif Online Takvim (Live slot availability from ls_bookings + 1-click booking)
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
    the_post();

    $trainer_id    = get_the_ID();
    $spor_dali     = get_post_meta( $trainer_id, 'spor_dali', true ) ?: 'fitness';
    $spor_label    = function_exists( 'ls_get_sport_label' ) ? ls_get_sport_label( $spor_dali ) : $spor_dali;
    $uzmanlik      = get_post_meta( $trainer_id, 'uzmanlik', true );
    $deneyim       = (int) get_post_meta( $trainer_id, 'deneyim_yili', true ) ?: 10;
    $ozgecmis      = get_post_meta( $trainer_id, 'ozgecmis', true ) ?: get_the_content();
    $sertifikalar  = array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $trainer_id, 'sertifikalar', true ) ) ) );
    $musait_gunler = get_post_meta( $trainer_id, 'musait_gunler', true );

    $ls_packages = get_posts(
        array(
            'post_type'      => 'pt_paket',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
        )
    );

    $ls_time_slots = function_exists( 'ls_get_daily_time_slots' ) ? ls_get_daily_time_slots() : array( '09:00 - 10:00', '11:00 - 12:00', '15:00 - 16:00', '18:00 - 19:00', '19:00 - 20:00' );
    $ls_tomorrow   = gmdate( 'Y-m-d', strtotime( '+1 day' ) );

    $trainer_photo = function_exists( 'ls_get_trainer_image' ) ? ls_get_trainer_image( $trainer_id ) : '';
    $tr_rating     = function_exists( 'ls_get_rating_summary' ) ? ls_get_rating_summary( 'antrenor', $trainer_id ) : array( 'avg' => 0, 'count' => 0, 'formatted' => '0.0' );
    ?>

    <section class="ls-section">
        <div class="ls-container ls-flex-col ls-gap-lg">
            <!-- Breadcrumb & Back Link -->
            <div class="ls-flex-between" style="flex-wrap: wrap;">
                <a href="<?php echo esc_url( ls_get_page_url( 'antrenorler' ) ); ?>" class="ls-btn ls-btn--outline ls-btn--sm">
                    &larr; Tüm Antrenörlere Dön
                </a>
                <span class="ls-badge ls-badge--accent"><?php echo esc_html( $spor_label . ' Baş Antrenörü' ); ?></span>
            </div>

            <!-- Trainer Profile Header Card -->
            <div class="ls-glass-panel" style="padding: clamp(2rem, 4vw, 3rem);">
                <div class="ls-grid-2" style="align-items: center;">
                    <div class="ls-flex ls-gap-lg" style="align-items: center; flex-wrap: wrap;">
                        <div class="ls-trainer-single-photo">
                            <img
                                src="<?php echo esc_url( $trainer_photo ); ?>"
                                alt="<?php echo esc_attr( get_the_title() . ' — ' . $spor_label . ' Antrenörü' ); ?>"
                                class="ls-media-img ls-media-img--portrait"
                            >
                        </div>
                        <div class="ls-flex-col ls-gap-xs" style="flex: 1 1 240px;">
                            <div class="ls-flex-wrap">
                                <span class="ls-badge ls-badge--violet-solid"><?php echo esc_html( $spor_label ); ?></span>
                                <span class="ls-badge ls-badge--success"><?php echo esc_html( $deneyim . ' Yıl Profesyonel Deneyim' ); ?></span>
                                <a href="#ls-reviews-section" class="ls-star-pill js-ls-header-rating-pill">
                                    <?php echo esc_html( $tr_rating['count'] > 0 ? ( '★ ' . $tr_rating['formatted'] . ' (' . $tr_rating['count'] . ')' ) : '★ Yeni' ); ?>
                                </a>
                            </div>
                            <h1><?php the_title(); ?></h1>
                            <p style="font-size: 1.05rem; color: var(--ls-secondary); font-weight: 600;">
                                <?php echo esc_html( $uzmanlik ); ?>
                            </p>
                        </div>
                    </div>

                    <div class="ls-card" style="padding: 1.35rem;">
                        <span style="font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.08em; color: var(--ls-text-muted);">
                            HAFTALIK ÇALIŞMA VE MÜSAİTLİK GÜNLERİ
                        </span>
                        <strong style="font-size: 1rem; color: var(--ls-text-light);">
                            <?php echo esc_html( $musait_gunler ); ?>
                        </strong>
                        <a href="#antrenor-online-takvim" class="ls-btn ls-btn--primary ls-btn--sm" style="width: fit-content;">
                            Canlı Takvimden Seans Seç &darr;
                        </a>
                    </div>
                </div>
            </div>

            <!-- Bio (Özgeçmiş) & Certificates (Sertifika ve Belgeler) -->
            <div class="ls-grid-2">
                <div class="ls-card">
                    <span class="ls-badge">AKADEMİK &amp; PROFESYONEL GEÇMİŞ</span>
                    <h2>Özgeçmiş (CV) ve Antrenman Yaklaşımı</h2>
                    <p style="white-space: pre-line; font-size: 0.975rem;">
                        <?php echo esc_html( $ozgecmis ); ?>
                    </p>
                </div>

                <div class="ls-card">
                    <div class="ls-flex-between">
                        <span class="ls-badge ls-badge--accent">AKREDİTASYON</span>
                        <span class="ls-badge ls-badge--success">Doğrulanmış Belgeler</span>
                    </div>
                    <h2>Sertifika ve Belgeler</h2>
                    <div class="ls-flex-col ls-gap-sm">
                        <?php foreach ( $sertifikalar as $cert ) : ?>
                            <div class="ls-glass-panel" style="padding: 0.95rem 1.15rem; display: flex; align-items: center; gap: 0.85rem;">
                                <span class="ls-badge ls-badge--accent" aria-hidden="true">✓</span>
                                <strong style="color: var(--ls-text-light); font-size: 0.95rem;"><?php echo esc_html( $cert ); ?></strong>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Interactive Online Calendar (Online Takvim) -->
            <div id="antrenor-online-takvim" class="ls-glass-panel" style="padding: clamp(2rem, 4vw, 3rem); display: flex; flex-direction: column; gap: 1.5rem;">
                <div class="ls-flex-between" style="flex-wrap: wrap;">
                    <div class="ls-flex-col ls-gap-xs">
                        <span class="ls-badge ls-badge--accent">CANLI RANDEVU TAKVİMİ</span>
                        <h2><?php the_title(); ?> — Online Takvim &amp; Seans Rezervasyonu</h2>
                        <p>Tarih seçerek antrenörümüzün müsait ve dolu saatlerini canlı görüntüleyin, tek tıkla bireysel veya grupsal PT randevunuzu kaydedin.</p>
                    </div>
                </div>

                <form class="ls-form js-ls-booking-form" method="post">
                    <input type="hidden" name="booking_type" value="pt">
                    <input type="hidden" name="trainer_id" value="<?php echo esc_attr( (string) $trainer_id ); ?>">
                    <input type="hidden" name="time_slot" value="18:00 - 19:00">

                    <div class="ls-grid-2">
                        <div class="ls-field">
                            <label for="ls_tr_cal_date" class="ls-label">1. Antrenman Tarihi Seçin *</label>
                            <input
                                type="date"
                                id="ls_tr_cal_date"
                                name="booking_date"
                                class="ls-input"
                                min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>"
                                value="<?php echo esc_attr( $ls_tomorrow ); ?>"
                                required
                            >
                        </div>

                        <div class="ls-field">
                            <label for="ls_tr_cal_pkg" class="ls-label">2. PT Paketi Seçin *</label>
                            <select id="ls_tr_cal_pkg" name="target_id" class="ls-select" required>
                                <?php foreach ( $ls_packages as $pkg ) : ?>
                                    <?php
                                    $fiyat = (int) get_post_meta( $pkg->ID, 'fiyat', true );
                                    ?>
                                    <option value="<?php echo esc_attr( (string) $pkg->ID ); ?>">
                                        <?php echo esc_html( $pkg->post_title . ' (' . number_format( $fiyat, 0, ',', '.' ) . ' TL)' ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="ls-field">
                        <label class="ls-label">3. Online Takvim — Saat Dilimi Seçin *</label>
                        <div class="ls-slot-grid" role="group" aria-label="Antrenör Online Takvim Saat Dilimleri">
                            <?php foreach ( $ls_time_slots as $idx => $slot ) : ?>
                                <button
                                    type="button"
                                    class="ls-slot-btn js-ls-slot-btn<?php echo 8 === $idx ? ' is-selected' : ''; ?>"
                                    data-slot="<?php echo esc_attr( $slot ); ?>"
                                >
                                    <span><?php echo esc_html( $slot ); ?></span>
                                    <small class="js-slot-status" style="font-size: 0.72rem; opacity: 0.85;">Müsait</small>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="ls-flex-between" style="flex-wrap: wrap;">
                        <span style="font-size: 0.875rem; color: var(--ls-text-muted);">
                            Seçili Antrenör: <strong><?php the_title(); ?></strong> (<?php echo esc_html( $spor_label ); ?>)
                        </span>
                        <button type="submit" class="ls-btn ls-btn--primary ls-btn--lg">
                            Seansı Onayla ve Takvime İşle
                        </button>
                    </div>
                </form>
            </div>

            <?php
            if ( function_exists( 'ls_render_reviews_section' ) ) {
                ls_render_reviews_section( 'antrenor', $trainer_id );
            }
            ?>
        </div>
    </section>

    <?php
endwhile;

get_footer();
