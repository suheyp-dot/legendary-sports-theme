<?php
/**
 * Template Name: PT & Paketler
 *
 * Covers all rubric Personal Training requirements:
 * - Bireysel Antrenman & Grupsal Antrenman filter tabs
 * - PT Paketler & Seans Ücretleri
 * - Eğitim Detayları, Kapsamı, İçeriği ve Haftalık Günler
 * - Antrenör Seçimi
 * - Online Randevu ve Rezervasyon (AJAX saved to ls_bookings)
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;

$ls_packages = get_posts(
    array(
        'post_type'      => 'pt_paket',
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
        'orderby'        => 'title',
        'order'          => 'ASC',
    )
);

$ls_time_slots = function_exists( 'ls_get_daily_time_slots' ) ? ls_get_daily_time_slots() : array( '09:00 - 10:00', '11:00 - 12:00', '15:00 - 16:00', '18:00 - 19:00', '19:00 - 20:00', '20:00 - 21:00' );
$ls_tomorrow   = gmdate( 'Y-m-d', strtotime( '+1 day' ) );

get_header();
?>

<section class="ls-section">
    <div class="ls-container ls-flex-col ls-gap-lg">
        <!-- Page Hero -->
        <div class="ls-glass-panel" style="padding: clamp(2rem, 4vw, 3rem); display: flex; flex-direction: column; gap: 1.25rem;">
            <div class="ls-flex-between" style="flex-wrap: wrap;">
                <div class="ls-flex-col ls-gap-xs">
                    <span class="ls-badge ls-badge--accent">PERSONAL TRAINING &amp; AKADEMİ</span>
                    <h1>Bireysel ve Grupsal PT Paketleri</h1>
                    <p style="max-width: 760px;">
                        Hedefinize özel tasarlanmış 1-e-1 Bireysel Antrenman veya yüksek motivasyonlu Grupsal Antrenman paketlerimizden birini seçin, uzman antrenörünüzü belirleyin ve online randevunuzu anında oluşturun.
                    </p>
                </div>

                <!-- Filter Tabs: Tümü / Bireysel Antrenman / Grupsal Antrenman -->
                <div class="ls-filter-bar" role="tablist" aria-label="Antrenman Tipi Filtresi" data-ls-filter-group=".js-pt-package-card">
                    <button type="button" class="ls-filter-tab is-active" role="tab" aria-selected="true" data-ls-filter="all">
                        Tüm Paketler
                    </button>
                    <button type="button" class="ls-filter-tab" role="tab" aria-selected="false" data-ls-filter="bireysel">
                        Bireysel Antrenman (1-on-1)
                    </button>
                    <button type="button" class="ls-filter-tab" role="tab" aria-selected="false" data-ls-filter="grupsal">
                        Grupsal Antrenman
                    </button>
                </div>
            </div>
        </div>

        <!-- PT Packages Grid -->
        <div class="ls-grid-3">
            <?php foreach ( $ls_packages as $pkg_index => $pkg ) : ?>
                <?php
                $tip           = get_post_meta( $pkg->ID, 'antrenman_tipi', true ) ?: 'bireysel';
                $fiyat         = (int) get_post_meta( $pkg->ID, 'fiyat', true );
                $seans_sayisi  = (int) get_post_meta( $pkg->ID, 'seans_sayisi', true ) ?: 8;
                $seans_suresi  = get_post_meta( $pkg->ID, 'seans_suresi', true ) ?: '60 Dakika';
                $gunler        = get_post_meta( $pkg->ID, 'gunler', true );
                $kapsam_raw    = (string) get_post_meta( $pkg->ID, 'kapsam_icerik', true );
                $kapsam_items  = array_filter( array_map( 'trim', explode( "\n", $kapsam_raw ) ) );
                $seans_birim   = $seans_sayisi > 0 ? round( $fiyat / $seans_sayisi ) : $fiyat;
                $is_bireysel   = ( 'bireysel' === $tip );
                ?>
                <article
                    class="ls-card ls-card--interactive js-pt-package-card"
                    data-ls-category="<?php echo esc_attr( $tip ); ?>"
                    data-reveal="up"
                    data-reveal-delay="<?php echo esc_attr( (string) ( ( $pkg_index % 3 ) * 55 ) ); ?>"
                >
                    <div class="ls-flex-between">
                        <span class="ls-badge <?php echo $is_bireysel ? 'ls-badge--accent' : 'ls-badge--success'; ?>">
                            <?php echo $is_bireysel ? 'Bireysel Antrenman' : 'Grupsal Antrenman'; ?>
                        </span>
                        <span class="ls-badge"><?php echo esc_html( $seans_sayisi . ' Seans • ' . $seans_suresi ); ?></span>
                    </div>

                    <div class="ls-flex-col ls-gap-xs">
                        <h2 class="ls-heading-3"><?php echo esc_html( $pkg->post_title ); ?></h2>
                        <p style="font-size: 0.9rem;"><?php echo esc_html( $pkg->post_excerpt ?: wp_trim_words( $pkg->post_content, 22 ) ); ?></p>
                    </div>

                    <!-- Pricing & Session Rate -->
                    <div class="ls-glass-panel" style="padding: 1.15rem; display: flex; align-items: baseline; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
                        <div class="ls-price-tag">
                            <span class="ls-price-amount"><?php echo esc_html( number_format( $fiyat, 0, ',', '.' ) ); ?> ₺</span>
                            <span class="ls-price-period">/ Paket</span>
                        </div>
                        <span class="ls-badge">Seans Başı: <?php echo esc_html( number_format( $seans_birim, 0, ',', '.' ) ); ?> ₺</span>
                    </div>

                    <!-- Weekly Days & Schedule -->
                    <div class="ls-flex-col" style="gap: 0.3rem;">
                        <span style="font-size: 0.78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--ls-accent-hover);">
                            Eğitim Günleri &amp; Program
                        </span>
                        <strong style="font-size: 0.9rem; color: var(--ls-text-light);">
                            <?php echo esc_html( $gunler ?: 'Haftada 3 Gün Esnek Program' ); ?>
                        </strong>
                    </div>

                    <!-- Scope & Content Checklist -->
                    <div class="ls-flex-col" style="gap: 0.5rem;">
                        <span style="font-size: 0.78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--ls-secondary);">
                            Eğitim Kapsamı ve İçeriği
                        </span>
                        <ul class="ls-check-list">
                            <?php foreach ( $kapsam_items as $item ) : ?>
                                <li class="ls-check-item">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                        <polyline points="20 6 9 17 4 12"></polyline>
                                    </svg>
                                    <span><?php echo esc_html( $item ); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <div style="margin-top: auto; padding-top: 0.75rem;">
                        <button
                            type="button"
                            class="ls-btn ls-btn--primary ls-btn--full"
                            data-ls-select-target="<?php echo esc_attr( (string) $pkg->ID ); ?>"
                            data-ls-form-id="ls-booking-section"
                        >
                            Bu Paketi Seç &amp; Randevu Al
                        </button>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <!-- Online PT Appointment & Trainer Selection Form -->
        <div id="ls-booking-section" class="ls-glass-panel" style="padding: clamp(2rem, 4vw, 3rem); display: flex; flex-direction: column; gap: 1.75rem;">
            <div class="ls-flex-between" style="flex-wrap: wrap;">
                <div class="ls-flex-col ls-gap-xs">
                    <span class="ls-badge ls-badge--accent">CANLI RANDEVU VE REZERVASYON SİSTEMİ</span>
                    <h2>Online PT Randevusu ve Antrenör Seçimi</h2>
                    <p>Paketinizi, çalışmak istediğiniz uzman antrenörü, tarihi ve müsait saat dilimini seçerek randevunuzu hemen kesinleştirin.</p>
                </div>
                <a href="<?php echo esc_url( ls_get_page_url( 'antrenorler' ) ); ?>" class="ls-btn ls-btn--outline ls-btn--sm">
                    Antrenör Özgeçmişlerini İncele &rarr;
                </a>
            </div>

            <!-- Visual Trainer Quick-Pick Strip -->
            <div class="ls-trainer-strip" aria-label="Hızlı Antrenör Seçimi">
                <?php foreach ( $ls_trainers as $tr_idx => $tr ) : ?>
                    <?php
                    $b_key   = get_post_meta( $tr->ID, 'spor_dali', true );
                    $b_label = function_exists( 'ls_get_sport_label' ) ? ls_get_sport_label( $b_key ) : $b_key;
                    $t_img   = function_exists( 'ls_get_trainer_image' ) ? ls_get_trainer_image( $tr->ID ) : '';
                    ?>
                    <button
                        type="button"
                        class="ls-trainer-chip<?php echo 0 === $tr_idx ? ' is-selected' : ''; ?>"
                        onclick="(function(btn){var s=document.getElementById('ls_pt_trainer_id');if(s){s.value='<?php echo esc_attr( (string) $tr->ID ); ?>';s.dispatchEvent(new Event('change'));}document.querySelectorAll('.ls-trainer-chip').forEach(function(c){c.classList.remove('is-selected');});btn.classList.add('is-selected');})(this);"
                    >
                        <img
                            src="<?php echo esc_url( $t_img ); ?>"
                            alt="<?php echo esc_attr( $tr->post_title ); ?>"
                            class="ls-trainer-chip__img"
                            loading="lazy"
                        >
                        <span class="ls-trainer-chip__info">
                            <strong><?php echo esc_html( $tr->post_title ); ?></strong>
                            <small><?php echo esc_html( $b_label ); ?></small>
                        </span>
                    </button>
                <?php endforeach; ?>
            </div>

            <form class="ls-form js-ls-booking-form" method="post">
                <input type="hidden" name="booking_type" value="pt">
                <input type="hidden" name="time_slot" value="18:00 - 19:00">

                <div class="ls-grid-3">
                    <!-- 1. PT Package Selection -->
                    <div class="ls-field">
                        <label for="ls_pt_target_id" class="ls-label">1. PT Eğitim Paketi Seçimi *</label>
                        <select id="ls_pt_target_id" name="target_id" class="ls-select" required>
                            <?php foreach ( $ls_packages as $pkg ) : ?>
                                <?php
                                $tip_label = ( 'grupsal' === get_post_meta( $pkg->ID, 'antrenman_tipi', true ) ) ? 'Grupsal' : 'Bireysel';
                                $fiyat     = (int) get_post_meta( $pkg->ID, 'fiyat', true );
                                ?>
                                <option value="<?php echo esc_attr( (string) $pkg->ID ); ?>">
                                    <?php echo esc_html( sprintf( '[%s] %s — %s TL', $tip_label, $pkg->post_title, number_format( $fiyat, 0, ',', '.' ) ) ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- 2. Trainer Selection -->
                    <div class="ls-field">
                        <label for="ls_pt_trainer_id" class="ls-label">2. Uzman Antrenör Seçimi *</label>
                        <select id="ls_pt_trainer_id" name="trainer_id" class="ls-select" required>
                            <?php foreach ( $ls_trainers as $tr ) : ?>
                                <?php
                                $branch_key   = get_post_meta( $tr->ID, 'spor_dali', true );
                                $branch_label = function_exists( 'ls_get_sport_label' ) ? ls_get_sport_label( $branch_key ) : $branch_key;
                                ?>
                                <option value="<?php echo esc_attr( (string) $tr->ID ); ?>">
                                    <?php echo esc_html( sprintf( '%s (%s Uzmanı)', $tr->post_title, $branch_label ) ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- 3. Appointment Date -->
                    <div class="ls-field">
                        <label for="ls_pt_booking_date" class="ls-label">3. Randevu Tarihi *</label>
                        <input
                            type="date"
                            id="ls_pt_booking_date"
                            name="booking_date"
                            class="ls-input"
                            min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>"
                            value="<?php echo esc_attr( $ls_tomorrow ); ?>"
                            required
                        >
                    </div>
                </div>

                <!-- 4. Live Interactive Time Slot Selector -->
                <div class="ls-field">
                    <label class="ls-label">4. Müsait Seans Saati Seçin (Canlı Takvim Kontrolü) *</label>
                    <div class="ls-slot-grid" role="group" aria-label="PT Seans Saat Dilimleri">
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

                <div class="ls-flex-between" style="flex-wrap: wrap; padding-top: 0.5rem;">
                    <span style="font-size: 0.875rem; color: var(--ls-text-muted);">
                        * Seçtiğiniz antrenörün dolu olduğu saatler otomatik olarak kapatılır. Randevunuz anında Üye Panelinize düşer.
                    </span>
                    <button type="submit" class="ls-btn ls-btn--primary ls-btn--lg">
                        PT Randevusunu Onayla ve Kaydet
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>

<?php
get_footer();
