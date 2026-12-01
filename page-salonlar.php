<?php
/**
 * Template Name: Salonlar & Kiralama
 *
 * Courts, Halls & Rental Directory (`page-salonlar.php`) covering all 8 sports across:
 * - Açık Alan Kampüsü (`acik`)
 * - Ana Bina 1. Kat — Kapalı Salonlar (`kat_1`)
 * - Ana Bina 2. Kat — Fitness & Kulüp (`kat_2`)
 * Includes hourly rental prices, architectural specs, and live AJAX slot reservation system.
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;

$ls_active_konum = isset( $_GET['konum'] ) ? sanitize_text_field( wp_unslash( $_GET['konum'] ) ) : 'all';

$ls_courts = get_posts(
    array(
        'post_type'      => 'salon',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'orderby'        => 'menu_order date',
        'order'          => 'ASC',
    )
);

$ls_trainers = get_posts(
    array(
        'post_type'      => 'antrenor',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
    )
);

$ls_time_slots = function_exists( 'ls_get_daily_time_slots' ) ? ls_get_daily_time_slots() : array( '09:00 - 10:00', '11:00 - 12:00', '15:00 - 16:00', '18:00 - 19:00', '19:00 - 20:00', '20:00 - 21:00' );
$ls_tomorrow   = gmdate( 'Y-m-d', strtotime( '+1 day' ) );

get_header();
?>

<section class="ls-section">
    <div class="ls-container ls-flex-col ls-gap-lg">
        <!-- Page Header & Architectural Location Filter Tabs -->
        <div class="ls-glass-panel" style="padding: clamp(2rem, 4vw, 3rem); display: flex; flex-direction: column; gap: 1.5rem;">
            <div class="ls-flex-col ls-gap-xs">
                <span class="ls-badge ls-badge--accent">AÇIK KAMPÜS VE 2 KATLI MİMARİ SPOR TESİSİ</span>
                <h1>Salonlar, Sahalar ve Saatlik Kiralama</h1>
                <p style="max-width: 800px;">
                    Futbol, Basketbol, Tenis, Voleybol, Yüzme, Boks, Fitness &amp; Gym ve Masa Tenisi branşlarında FIFA, FIBA, ITF ve FINA standartlarındaki açık ve kapalı sahalarımızı inceleyin; saatlik ücretlerle online kiralayın.
                </p>
            </div>

            <div class="ls-filter-bar" role="tablist" aria-label="Mimari Kat ve Alan Filtresi" data-ls-filter-group=".js-court-card">
                <button
                    type="button"
                    class="ls-filter-tab<?php echo 'all' === $ls_active_konum ? ' is-active' : ''; ?>"
                    role="tab"
                    aria-selected="<?php echo 'all' === $ls_active_konum ? 'true' : 'false'; ?>"
                    data-ls-filter="all"
                >
                    Tümü (<?php echo count( $ls_courts ); ?> Saha &amp; Salon)
                </button>
                <button
                    type="button"
                    class="ls-filter-tab<?php echo 'acik' === $ls_active_konum ? ' is-active' : ''; ?>"
                    role="tab"
                    aria-selected="<?php echo 'acik' === $ls_active_konum ? 'true' : 'false'; ?>"
                    data-ls-filter="acik"
                >
                    Açık Alan Kampüsü
                </button>
                <button
                    type="button"
                    class="ls-filter-tab<?php echo 'kat_1' === $ls_active_konum ? ' is-active' : ''; ?>"
                    role="tab"
                    aria-selected="<?php echo 'kat_1' === $ls_active_konum ? 'true' : 'false'; ?>"
                    data-ls-filter="kat_1"
                >
                    1. Kat (Kapalı Salonlar)
                </button>
                <button
                    type="button"
                    class="ls-filter-tab<?php echo 'kat_2' === $ls_active_konum ? ' is-active' : ''; ?>"
                    role="tab"
                    aria-selected="<?php echo 'kat_2' === $ls_active_konum ? 'true' : 'false'; ?>"
                    data-ls-filter="kat_2"
                >
                    2. Kat (Fitness &amp; Kulüp)
                </button>
            </div>
        </div>

        <!-- Courts & Halls Grid -->
        <div class="ls-grid-3">
            <?php foreach ( $ls_courts as $court_index => $court ) : ?>
                <?php
                $konum_tipi    = get_post_meta( $court->ID, 'konum_tipi', true ) ?: 'acik';
                $konum_label   = function_exists( 'ls_get_location_label' ) ? ls_get_location_label( $konum_tipi ) : $konum_tipi;
                $spor_dali     = get_post_meta( $court->ID, 'spor_dali', true ) ?: 'futbol';
                $spor_label    = function_exists( 'ls_get_sport_label' ) ? ls_get_sport_label( $spor_dali ) : $spor_dali;
                $saatlik_ucret = (int) get_post_meta( $court->ID, 'saatlik_ucret', true ) ?: 1200;
                $kapasite      = get_post_meta( $court->ID, 'kapasite', true );
                $zemin_tipi    = get_post_meta( $court->ID, 'zemin_tipi', true );
                $ozellikler    = array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $court->ID, 'ozellikler', true ) ) ) );

                $initial_hidden = ( 'all' !== $ls_active_konum && $ls_active_konum !== $konum_tipi );
                $court_photo    = function_exists( 'ls_get_salon_image' ) ? ls_get_salon_image( $court->ID ) : '';
                $konum_short    = 'acik' === $konum_tipi ? 'Açık Alan' : ( 'kat_1' === $konum_tipi ? '1. Kat' : '2. Kat' );
                $court_rating   = function_exists( 'ls_get_rating_summary' ) ? ls_get_rating_summary( 'salon', $court->ID ) : array( 'avg' => 0, 'count' => 0, 'formatted' => '0.0' );
                ?>
                <article
                    class="ls-card ls-card--interactive ls-card--media js-court-card"
                    data-ls-category="<?php echo esc_attr( $konum_tipi . ' ' . $spor_dali ); ?>"
                    data-reveal="up"
                    data-reveal-delay="<?php echo esc_attr( (string) ( ( $court_index % 3 ) * 55 ) ); ?>"
                    <?php echo $initial_hidden ? 'style="display:none;"' : ''; ?>
                >
                    <a href="<?php echo esc_url( get_permalink( $court->ID ) ); ?>" class="ls-media-header ls-media-header--16-10" aria-label="<?php echo esc_attr( $court->post_title . ' detaylarını incele' ); ?>">
                        <img
                            src="<?php echo esc_url( $court_photo ); ?>"
                            alt="<?php echo esc_attr( $court->post_title ); ?>"
                            class="ls-media-img"
                            loading="lazy"
                        >
                        <div class="ls-media-fade" aria-hidden="true"></div>
                        <div class="ls-media-badges">
                            <span class="ls-badge ls-badge--violet-solid"><?php echo esc_html( $konum_short ); ?></span>
                            <span class="ls-badge ls-badge--dark"><?php echo esc_html( $spor_label ); ?></span>
                            <?php if ( $court_rating['count'] > 0 ) : ?>
                                <span class="ls-star-pill" aria-label="<?php echo esc_attr( 'Ortalama puan ' . $court_rating['formatted'] . ', ' . $court_rating['count'] . ' değerlendirme' ); ?>">
                                    ★ <?php echo esc_html( $court_rating['formatted'] . ' (' . $court_rating['count'] . ')' ); ?>
                                </span>
                            <?php else : ?>
                                <span class="ls-star-pill ls-star-pill--muted">★ Yeni</span>
                            <?php endif; ?>
                        </div>
                    </a>

                    <div class="ls-card__body">
                        <div class="ls-flex-col ls-gap-xs">
                            <h2 class="ls-heading-3">
                                <a href="<?php echo esc_url( get_permalink( $court->ID ) ); ?>">
                                    <?php echo esc_html( $court->post_title ); ?>
                                </a>
                            </h2>
                            <p style="font-size: 0.9rem;">
                                <?php echo esc_html( $court->post_excerpt ?: wp_trim_words( $court->post_content, 24 ) ); ?>
                            </p>
                        </div>

                        <!-- Hourly Price & Capacity Box -->
                        <div class="ls-glass-panel" style="padding: 1.1rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
                            <div class="ls-price-tag">
                                <span class="ls-price-amount" style="font-size: 1.85rem;">
                                    <?php echo esc_html( number_format( $saatlik_ucret, 0, ',', '.' ) ); ?> ₺
                                </span>
                                <span class="ls-price-period">/ Saat</span>
                            </div>
                            <span class="ls-badge"><?php echo esc_html( $kapasite ); ?></span>
                        </div>

                        <!-- Surface & Technical Features -->
                        <div class="ls-flex-col" style="gap: 0.45rem;">
                            <span style="font-size: 0.78rem; color: var(--ls-accent-hover); font-weight: 700;">
                                Zemin: <?php echo esc_html( $zemin_tipi ); ?>
                            </span>
                            <ul class="ls-check-list">
                                <?php foreach ( $ozellikler as $feat ) : ?>
                                    <li class="ls-check-item">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                            <polyline points="20 6 9 17 4 12"></polyline>
                                        </svg>
                                        <span><?php echo esc_html( $feat ); ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>

                        <?php
                        $court_studio_payload = wp_json_encode(
                            array(
                                'id'            => (int) $court->ID,
                                'title'         => html_entity_decode( get_the_title( $court->ID ), ENT_QUOTES, 'UTF-8' ),
                                'konum_tipi'    => $konum_tipi,
                                'konum_label'   => html_entity_decode( (string) $konum_label, ENT_QUOTES, 'UTF-8' ),
                                'spor_dali'     => $spor_dali,
                                'spor_label'    => html_entity_decode( (string) $spor_label, ENT_QUOTES, 'UTF-8' ),
                                'saatlik_ucret' => $saatlik_ucret,
                                'kapasite'      => html_entity_decode( (string) $kapasite, ENT_QUOTES, 'UTF-8' ),
                                'image'         => $court_photo,
                                'permalink'     => get_permalink( $court->ID ),
                            )
                        );
                        ?>
                        <?php
                        $ls_show_studio_btn = ! function_exists( 'ls_is_feature_enabled' ) || ls_is_feature_enabled( 'court_studio_3d' );
                        ?>
                        <div class="ls-grid-2" style="gap: 0.65rem; margin-top: auto; padding-top: 0.5rem; grid-template-columns: repeat(auto-fit, minmax(135px, 1fr));">
                            <?php if ( $ls_show_studio_btn ) : ?>
                                <button
                                    type="button"
                                    class="ls-btn ls-btn--secondary ls-btn--sm js-open-court-studio"
                                    data-court-json="<?php echo esc_attr( $court_studio_payload ); ?>"
                                >
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                        <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                                        <polyline points="2 17 12 22 22 17"></polyline>
                                        <polyline points="2 12 12 17 22 12"></polyline>
                                    </svg>
                                    <span>3D İncele</span>
                                </button>
                            <?php endif; ?>
                            <button
                                type="button"
                                class="ls-btn ls-btn--primary ls-btn--sm"
                                data-ls-select-target="<?php echo esc_attr( (string) $court->ID ); ?>"
                                data-ls-form-id="ls-court-booking-section"
                            >
                                Bu Sahayı Kirala
                            </button>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <!-- Live Court & Hall Slot Reservation System -->
        <div id="ls-court-booking-section" class="ls-glass-panel" style="padding: clamp(2rem, 4vw, 3rem); display: flex; flex-direction: column; gap: 1.75rem;">
            <div class="ls-flex-col ls-gap-xs">
                <span class="ls-badge ls-badge--accent">ANLIK SAHA VE KORT KİRALAMA SİSTEMİ</span>
                <h2>Online Saha &amp; Salon Rezervasyonu</h2>
                <p>Kiralama yapmak istediğiniz açık sahayı veya kapalı salonu, tarihi ve saat dilimini seçin. Dolu saatler otomatik olarak engellenir.</p>
            </div>

            <form class="ls-form js-ls-booking-form" method="post">
                <input type="hidden" name="booking_type" value="salon">
                <input type="hidden" name="time_slot" value="19:00 - 20:00">

                <div class="ls-grid-3">
                    <!-- 1. Court Selection -->
                    <div class="ls-field">
                        <label for="ls_court_target_id" class="ls-label">1. Saha veya Salon Seçin *</label>
                        <select id="ls_court_target_id" name="target_id" class="ls-select" required>
                            <?php foreach ( $ls_courts as $court ) : ?>
                                <?php
                                $ucret       = (int) get_post_meta( $court->ID, 'saatlik_ucret', true ) ?: 1200;
                                $konum_tipi  = get_post_meta( $court->ID, 'konum_tipi', true ) ?: 'acik';
                                $konum_short = 'acik' === $konum_tipi ? 'Açık Alan' : ( 'kat_1' === $konum_tipi ? '1. Kat' : '2. Kat' );
                                ?>
                                <option value="<?php echo esc_attr( (string) $court->ID ); ?>">
                                    <?php echo esc_html( sprintf( '[%s] %s — %s TL / Saat', $konum_short, $court->post_title, number_format( $ucret, 0, ',', '.' ) ) ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- 2. Optional Trainer Support -->
                    <div class="ls-field">
                        <label for="ls_court_trainer_id" class="ls-label">2. Antrenör / Hakem Eşliği (İsteğe Bağlı)</label>
                        <select id="ls_court_trainer_id" name="trainer_id" class="ls-select">
                            <option value="0">Sadece Saha Kiralama (Antrenörsüz)</option>
                            <?php foreach ( $ls_trainers as $tr ) : ?>
                                <?php
                                $b_key   = get_post_meta( $tr->ID, 'spor_dali', true );
                                $b_label = function_exists( 'ls_get_sport_label' ) ? ls_get_sport_label( $b_key ) : $b_key;
                                ?>
                                <option value="<?php echo esc_attr( (string) $tr->ID ); ?>">
                                    <?php echo esc_html( sprintf( '+ %s (%s Antrenörü)', $tr->post_title, $b_label ) ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- 3. Rental Date -->
                    <div class="ls-field">
                        <label for="ls_court_booking_date" class="ls-label">3. Kiralama Tarihi *</label>
                        <input
                            type="date"
                            id="ls_court_booking_date"
                            name="booking_date"
                            class="ls-input"
                            min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>"
                            value="<?php echo esc_attr( $ls_tomorrow ); ?>"
                            required
                        >
                    </div>
                </div>

                <!-- 4. Live Hourly Slot Selector -->
                <div class="ls-field">
                    <label class="ls-label">4. Saatlik Rezervasyon Dilimi Seçin *</label>
                    <div class="ls-slot-grid" role="group" aria-label="Saha Kiralama Saat Dilimleri">
                        <?php foreach ( $ls_time_slots as $idx => $slot ) : ?>
                            <button
                                type="button"
                                class="ls-slot-btn js-ls-slot-btn<?php echo 9 === $idx ? ' is-selected' : ''; ?>"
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
                        * VIP soyunma odası, yağmur duş ve 250 araçlık otopark kullanımı tüm saha kiralamalarına dahildir.
                    </span>
                    <button type="submit" class="ls-btn ls-btn--primary ls-btn--lg">
                        Saha Rezervasyonunu Tamamla
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>

<?php
get_footer();
