<?php
/**
 * Single Court / Hall Template (`single-salon.php`)
 *
 * Detailed architectural view and live hourly slot booking for a single court/hall.
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
    the_post();

    $court_id      = get_the_ID();
    $konum_tipi    = get_post_meta( $court_id, 'konum_tipi', true ) ?: 'acik';
    $konum_label   = function_exists( 'ls_get_location_label' ) ? ls_get_location_label( $konum_tipi ) : $konum_tipi;
    $spor_dali     = get_post_meta( $court_id, 'spor_dali', true ) ?: 'futbol';
    $spor_label    = function_exists( 'ls_get_sport_label' ) ? ls_get_sport_label( $spor_dali ) : $spor_dali;
    $saatlik_ucret = (int) get_post_meta( $court_id, 'saatlik_ucret', true ) ?: 1200;
    $kapasite      = get_post_meta( $court_id, 'kapasite', true );
    $zemin_tipi    = get_post_meta( $court_id, 'zemin_tipi', true );
    $ozellikler    = array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $court_id, 'ozellikler', true ) ) ) );

    $ls_time_slots = function_exists( 'ls_get_daily_time_slots' ) ? ls_get_daily_time_slots() : array( '09:00 - 10:00', '11:00 - 12:00', '18:00 - 19:00', '19:00 - 20:00', '20:00 - 21:00' );
    $ls_tomorrow   = gmdate( 'Y-m-d', strtotime( '+1 day' ) );
    $court_rating  = function_exists( 'ls_get_rating_summary' ) ? ls_get_rating_summary( 'salon', $court_id ) : array( 'avg' => 0, 'count' => 0, 'formatted' => '0.0' );
    ?>

    <section class="ls-section">
        <div class="ls-container ls-flex-col ls-gap-lg">
            <div class="ls-flex-between" style="flex-wrap: wrap;">
                <a href="<?php echo esc_url( ls_get_page_url( 'salonlar-ve-kiralama' ) ); ?>" class="ls-btn ls-btn--outline ls-btn--sm">
                    &larr; Tüm Sahalara ve Salonlara Dön
                </a>
                <span class="ls-badge ls-badge--accent"><?php echo esc_html( $konum_label ); ?></span>
            </div>

            <div class="ls-grid-2">
                <div class="ls-glass-panel" style="padding: clamp(2rem, 4vw, 2.75rem); display: flex; flex-direction: column; gap: 1.5rem;">
                    <?php
                    $single_photo          = function_exists( 'ls_get_salon_image' ) ? ls_get_salon_image( $court_id ) : '';
                    $single_studio_payload = wp_json_encode(
                        array(
                            'id'            => (int) $court_id,
                            'title'         => html_entity_decode( get_the_title( $court_id ), ENT_QUOTES, 'UTF-8' ),
                            'konum_tipi'    => $konum_tipi,
                            'konum_label'   => html_entity_decode( (string) $konum_label, ENT_QUOTES, 'UTF-8' ),
                            'spor_dali'     => $spor_dali,
                            'spor_label'    => html_entity_decode( (string) $spor_label, ENT_QUOTES, 'UTF-8' ),
                            'saatlik_ucret' => $saatlik_ucret,
                            'kapasite'      => html_entity_decode( (string) $kapasite, ENT_QUOTES, 'UTF-8' ),
                            'image'         => $single_photo,
                            'permalink'     => get_permalink( $court_id ),
                        )
                    );
                    ?>
                    <div class="ls-media-header ls-media-header--16-10" style="border-radius: var(--ls-radius-md);">
                        <img
                            src="<?php echo esc_url( $single_photo ); ?>"
                            alt="<?php echo esc_attr( get_the_title() ); ?>"
                            class="ls-media-img"
                        >
                        <div class="ls-media-fade" aria-hidden="true"></div>
                        <div class="ls-media-badges">
                            <span class="ls-badge ls-badge--violet-solid"><?php echo esc_html( $spor_label ); ?></span>
                            <span class="ls-badge ls-badge--dark"><?php echo esc_html( $kapasite ); ?></span>
                            <a href="#ls-reviews-section" class="ls-star-pill js-ls-header-rating-pill">
                                <?php echo esc_html( $court_rating['count'] > 0 ? ( '★ ' . $court_rating['formatted'] . ' (' . $court_rating['count'] . ')' ) : '★ Yeni' ); ?>
                            </a>
                        </div>
                    </div>

                    <div class="ls-flex-wrap" style="align-items: center; justify-content: space-between;">
                        <h1><?php the_title(); ?></h1>
                        <?php if ( ! function_exists( 'ls_is_feature_enabled' ) || ls_is_feature_enabled( 'court_studio_3d' ) ) : ?>
                            <button
                                type="button"
                                class="ls-btn ls-btn--secondary ls-btn--sm js-open-court-studio"
                                data-court-json="<?php echo esc_attr( $single_studio_payload ); ?>"
                            >
                                3D İncele
                            </button>
                        <?php endif; ?>
                    </div>
                    <p style="font-size: 1rem;"><?php echo esc_html( get_the_content() ); ?></p>

                    <div class="ls-card" style="padding: 1.25rem;">
                        <div class="ls-flex-between">
                            <span style="color: var(--ls-text-muted);">Saatlik Kiralama Ücreti</span>
                            <strong style="font-size: 1.75rem; color: var(--ls-text-light);">
                                <?php echo esc_html( number_format( $saatlik_ucret, 0, ',', '.' ) ); ?> ₺ / Saat
                            </strong>
                        </div>
                        <span style="font-size: 0.85rem; color: var(--ls-secondary);">
                            Zemin Standardı: <?php echo esc_html( $zemin_tipi ); ?>
                        </span>
                    </div>

                    <div class="ls-flex-col ls-gap-xs">
                        <h3>Teknik Özellikler ve Donanım</h3>
                        <ul class="ls-check-list">
                            <?php foreach ( $ozellikler as $feat ) : ?>
                                <li class="ls-check-item">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                        <polyline points="20 6 9 17 4 12"></polyline>
                                    </svg>
                                    <span><?php echo esc_html( $feat ); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>

                <!-- Direct Hourly Booking Card -->
                <div class="ls-card" style="padding: clamp(1.75rem, 3.5vw, 2.5rem);">
                    <span class="ls-badge ls-badge--accent">CANLI SAAT SEÇİMİ</span>
                    <h2>Bu Sahayı Hemen Kirala</h2>

                    <form class="ls-form js-ls-booking-form" method="post">
                        <input type="hidden" name="booking_type" value="salon">
                        <input type="hidden" name="target_id" value="<?php echo esc_attr( (string) $court_id ); ?>">
                        <input type="hidden" name="trainer_id" value="0">
                        <input type="hidden" name="time_slot" value="19:00 - 20:00">

                        <div class="ls-field">
                            <label for="ls_single_court_date" class="ls-label">Kiralama Tarihi Seçin *</label>
                            <input
                                type="date"
                                id="ls_single_court_date"
                                name="booking_date"
                                class="ls-input"
                                min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>"
                                value="<?php echo esc_attr( $ls_tomorrow ); ?>"
                                required
                            >
                        </div>

                        <div class="ls-field">
                            <label class="ls-label">Müsait Saat Dilimi *</label>
                            <div class="ls-slot-grid" role="group" aria-label="Saatlik Saha Kiralama Dilimleri">
                                <?php foreach ( $ls_time_slots as $idx => $slot ) : ?>
                                    <button
                                        type="button"
                                        class="ls-slot-btn js-ls-slot-btn<?php echo 3 === $idx ? ' is-selected' : ''; ?>"
                                        data-slot="<?php echo esc_attr( $slot ); ?>"
                                    >
                                        <span><?php echo esc_html( $slot ); ?></span>
                                        <small class="js-slot-status" style="font-size: 0.72rem; opacity: 0.85;">Müsait</small>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <button type="submit" class="ls-btn ls-btn--primary ls-btn--lg ls-btn--full">
                            Rezervasyonu Onayla (<?php echo esc_html( number_format( $saatlik_ucret, 0, ',', '.' ) ); ?> ₺)
                        </button>
                    </form>
                </div>
            </div>

            <?php
            if ( function_exists( 'ls_render_reviews_section' ) ) {
                ls_render_reviews_section( 'salon', $court_id );
            }
            ?>
        </div>
    </section>

    <?php
endwhile;

get_footer();
