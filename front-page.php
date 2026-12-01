<?php
/**
 * Homepage Template (`front-page.php`)
 *
 * Luxury Apple-inspired Turkish homepage featuring:
 * 1. Hero Section ("Efsanevi Performans, Tek Çatı Altında")
 * 2. Animated Live Stats Counter
 * 3. Interactive 3D Facility Map Placeholder (`#ls-3d-map-section`)
 * 4. Tesis Olanakları Apple Bento Grid (Soyunma Odası, Duş, Otopark, Kafe)
 * 5. Akıllı Program Önerici (3-Step Smart Matcher Quiz)
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;

global $wpdb;

$ls_appearance        = function_exists( 'ls_get_appearance_settings' ) ? ls_get_appearance_settings() : array();
$ls_club_settings     = function_exists( 'ls_get_club_settings' ) ? ls_get_club_settings() : array();
$ls_enable_map_3d     = function_exists( 'ls_is_feature_enabled' ) ? ls_is_feature_enabled( 'facility_map_3d' ) : true;
$ls_enable_studio_3d  = function_exists( 'ls_is_feature_enabled' ) ? ls_is_feature_enabled( 'court_studio_3d' ) : true;
$ls_enable_matcher    = function_exists( 'ls_is_feature_enabled' ) ? ls_is_feature_enabled( 'smart_matcher' ) : true;
$ls_enable_health_lab = function_exists( 'ls_is_feature_enabled' ) ? ls_is_feature_enabled( 'health_lab' ) : true;

$ls_hero_title    = (string) ( $ls_appearance['hero_title'] ?? 'Efsanevi Performans, Tek Çatı Altında' );
$ls_hero_subtitle = (string) ( $ls_appearance['hero_subtitle'] ?? 'Açık hava olimpik sahaları ve iki katlı modern mimari spor kompleksimizde; uluslararası sertifikalı antrenörlerle bireysel PT, grupsal akademi ve saatlik saha kiralama ayrıcalığını keşfedin.' );
$ls_hero_cta_text = (string) ( $ls_appearance['hero_cta_text'] ?? '3D Tesisi Keşfet' );
$ls_hero_cta_url  = $ls_enable_map_3d ? '#ls-3d-map-section' : ls_get_page_url( 'salonlar-ve-kiralama' );

$ls_hero_title_main   = $ls_hero_title;
$ls_hero_title_accent = '';
$ls_comma_pos         = strrpos( $ls_hero_title, ',' );
if ( false !== $ls_comma_pos ) {
    $ls_hero_title_main   = substr( $ls_hero_title, 0, $ls_comma_pos + 1 ) . ' ';
    $ls_hero_title_accent = trim( substr( $ls_hero_title, $ls_comma_pos + 1 ) );
}

$ls_occ_mode   = (string) ( $ls_appearance['occupancy_mode'] ?? 'auto' );
$ls_occ_values = isset( $ls_appearance['occupancy_values'] ) && is_array( $ls_appearance['occupancy_values'] )
    ? $ls_appearance['occupancy_values']
    : array(
        'fitness'   => 58,
        'yuzme'     => 34,
        'basketbol' => 62,
        'futbol'    => 76,
        'kafe'      => 28,
    );

$ls_court_count    = (int) ( wp_count_posts( 'salon' )->publish ?? 12 );
$ls_trainer_count  = (int) ( wp_count_posts( 'antrenor' )->publish ?? 8 );
$ls_users_count    = count_users();
$ls_counter_base   = isset( $ls_club_settings['member_counter_base'] ) ? max( 0, (int) $ls_club_settings['member_counter_base'] ) : 1480;
$ls_member_count   = $ls_counter_base + (int) ( $ls_users_count['total_users'] ?? 0 );
$ls_booking_table  = $wpdb->prefix . 'ls_bookings';
$ls_table_exists   = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $ls_booking_table ) ) === $ls_booking_table );
$ls_daily_sessions = 64 + ( $ls_table_exists ? (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$ls_booking_table}" ) : 0 );

get_header();
?>

<!-- =======================================================================
     1. HERO SECTION (CINEMATIC FULL-BLEED BACKDROP)
     ======================================================================= -->
<section class="ls-hero">
    <div class="ls-hero__backdrop" aria-hidden="true">
        <img
            src="<?php echo esc_url( function_exists( 'ls_get_hero_image' ) ? ls_get_hero_image() : '' ); ?>"
            alt=""
            class="ls-hero__bg-img"
            decoding="async"
        >
        <div class="ls-hero__bg-overlay"></div>
    </div>
    <div class="ls-container ls-hero__inner">
        <div class="ls-hero__grid">
            <div class="ls-hero__content" data-reveal="up" data-reveal-delay="0">
                <div class="ls-flex-wrap">
                    <span class="ls-badge ls-badge--accent">MİMARİ SPOR KOMPLEKSİ</span>
                    <span class="ls-badge ls-badge--success">8 Olimpik Branş • 12 Özel Saha</span>
                </div>

                <h1 class="ls-hero__title">
                    <?php echo esc_html( $ls_hero_title_main ); ?>
                    <?php if ( '' !== $ls_hero_title_accent ) : ?>
                        <span class="ls-hero__accent"><?php echo esc_html( $ls_hero_title_accent ); ?></span>
                    <?php endif; ?>
                </h1>

                <p class="ls-hero__subtitle">
                    <?php echo esc_html( $ls_hero_subtitle ); ?>
                </p>

                <div class="ls-flex-wrap" style="padding-top: 0.5rem;">
                    <a href="<?php echo esc_url( $ls_hero_cta_url ); ?>" class="ls-btn ls-btn--primary ls-btn--lg">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <polygon points="12 2 2 7 12 12 22 7 12 2"></polygon>
                            <polyline points="2 17 12 22 22 17"></polyline>
                            <polyline points="2 12 12 17 22 12"></polyline>
                        </svg>
                        <span><?php echo esc_html( $ls_hero_cta_text ); ?></span>
                    </a>
                    <a href="<?php echo esc_url( ls_get_page_url( 'uyelik-planlari' ) ); ?>" class="ls-btn ls-btn--secondary ls-btn--lg">
                        Üyelik Planları
                    </a>
                    <a href="<?php echo esc_url( ls_get_page_url( 'pt-paketler' ) ); ?>" class="ls-btn ls-btn--outline ls-btn--lg">
                        PT Paketleri &amp; Randevu
                    </a>
                </div>
            </div>

            <!-- Architectural Facility Quick Overview Card -->
            <div class="ls-glass-panel ls-hero__showcase" data-reveal="scale" data-reveal-delay="90">
                <div class="ls-flex-between">
                    <span class="ls-badge ls-badge--accent">KAMPÜS MİMARİSİ</span>
                    <span class="ls-badge ls-badge--success">Canlı Doluluk: Müsait</span>
                </div>

                <h3>3 Katmanlı Mimari Spor Deneyimi</h3>
                <p style="font-size: 0.9rem;">
                    Tüm açık kortlarımız ve iki katlı ana binamız aynı entegre rezervasyon sistemiyle çalışır:
                </p>

                <div class="ls-campus-layers">
                    <a href="<?php echo esc_url( ls_get_page_url( 'salonlar-ve-kiralama' ) ); ?>?konum=acik" class="ls-campus-layer">
                        <div class="ls-flex-col">
                            <strong style="color: var(--ls-text-light);">Açık Alan Kampüsü</strong>
                            <span style="font-size: 0.82rem; color: var(--ls-text-muted);">Açık Futbol, Tenis, Voleybol, 50m Havuz &amp; Otopark</span>
                        </div>
                        <span class="ls-badge">4 Saha</span>
                    </a>

                    <a href="<?php echo esc_url( ls_get_page_url( 'salonlar-ve-kiralama' ) ); ?>?konum=kat_1" class="ls-campus-layer">
                        <div class="ls-flex-col">
                            <strong style="color: var(--ls-text-light);">Ana Bina — 1. Kat (Kapalı Salonlar)</strong>
                            <span style="font-size: 0.82rem; color: var(--ls-text-muted);">Kapalı Futbol, 2x Basketbol, Tenis, Boks Ringi &amp; Havuz</span>
                        </div>
                        <span class="ls-badge ls-badge--accent">6 Salon</span>
                    </a>

                    <a href="<?php echo esc_url( ls_get_page_url( 'salonlar-ve-kiralama' ) ); ?>?konum=kat_2" class="ls-campus-layer">
                        <div class="ls-flex-col">
                            <strong style="color: var(--ls-text-light);">Ana Bina — 2. Kat (Fitness &amp; Kulüp)</strong>
                            <span style="font-size: 0.82rem; color: var(--ls-text-muted);">Panoramik Fitness &amp; Gym, Masa Tenisi, İdare &amp; Kafe</span>
                        </div>
                        <span class="ls-badge">2 Merkez</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- =======================================================================
     2. LIVE STATS COUNTER
     ======================================================================= -->
<section class="ls-section" style="padding-top: 1rem;">
    <div class="ls-container">
        <div class="ls-stats-bar" aria-label="Canlı Tesis İstatistikleri">
            <div class="ls-stat-card" data-reveal="up" data-reveal-delay="0">
                <div class="ls-stat-card__value">
                    <span data-ls-counter="<?php echo esc_attr( (string) $ls_member_count ); ?>"><?php echo esc_html( number_format_i18n( $ls_member_count ) ); ?></span>
                    <span class="ls-stat-card__suffix">+</span>
                </div>
                <span class="ls-stat-card__label">Aktif Üye Sayısı</span>
                <span class="ls-stat-card__desc">3B Dijital QR Kart sahibi sporcu</span>
            </div>

            <div class="ls-stat-card" data-reveal="up" data-reveal-delay="55">
                <div class="ls-stat-card__value">
                    <span data-ls-counter="<?php echo esc_attr( (string) max( 12, $ls_court_count ) ); ?>"><?php echo esc_html( (string) max( 12, $ls_court_count ) ); ?></span>
                    <span class="ls-stat-card__suffix">Alan</span>
                </div>
                <span class="ls-stat-card__label">Toplam Saha &amp; Salon</span>
                <span class="ls-stat-card__desc">Açık kampüs + 2 katlı kapalı kompleks</span>
            </div>

            <div class="ls-stat-card" data-reveal="up" data-reveal-delay="105">
                <div class="ls-stat-card__value">
                    <span data-ls-counter="<?php echo esc_attr( (string) max( 8, $ls_trainer_count ) ); ?>"><?php echo esc_html( (string) max( 8, $ls_trainer_count ) ); ?></span>
                    <span class="ls-stat-card__suffix">Kıdemli</span>
                </div>
                <span class="ls-stat-card__label">Uzman Antrenör</span>
                <span class="ls-stat-card__desc">Uluslararası federasyon sertifikalı</span>
            </div>

            <div class="ls-stat-card" data-reveal="up" data-reveal-delay="145">
                <div class="ls-stat-card__value">
                    <span data-ls-counter="<?php echo esc_attr( (string) $ls_daily_sessions ); ?>"><?php echo esc_html( (string) $ls_daily_sessions ); ?></span>
                    <span class="ls-stat-card__suffix">/ Gün</span>
                </div>
                <span class="ls-stat-card__label">Günlük Aktif Seans</span>
                <span class="ls-stat-card__desc">Bireysel PT, grup akademi ve kiralama</span>
            </div>
        </div>
    </div>
</section>

<!-- =======================================================================
     2.5 LIVE FACILITY OCCUPANCY MONITOR (CANLI TESİS YOĞUNLUĞU)
     ======================================================================= -->
<section id="ls-occupancy-strip" class="ls-section" style="padding-block: 0.75rem 1.25rem;">
    <div class="ls-container">
        <div class="ls-glass-panel ls-occ-shell" data-reveal="up" data-reveal-delay="0" aria-label="Canlı Tesis Yoğunluğu Monitörü">
            <div class="ls-occ-head">
                <div class="ls-flex" style="align-items: center; gap: 0.55rem;">
                    <span class="ls-occ-dot is-calm" aria-hidden="true"></span>
                    <strong style="font-size: 0.92rem; color: var(--ls-text-light);">Canlı Tesis Yoğunluğu</strong>
                </div>
                <span style="font-size: 0.78rem; color: var(--ls-text-muted);">Anlık Turnike &amp; Rezervasyon Akışı</span>
            </div>

            <div class="ls-occ-grid">
                <?php
                $ls_occ_cards = array(
                    'fitness'   => array( 'dom_id' => 'occ-fitness', 'label' => 'Fitness & Gym' ),
                    'yuzme'     => array( 'dom_id' => 'occ-yuzme', 'label' => 'Yüzme Havuzu' ),
                    'basketbol' => array( 'dom_id' => 'occ-basketbol', 'label' => 'Kapalı Basketbol' ),
                    'futbol'    => array( 'dom_id' => 'occ-futbol', 'label' => 'Açık Futbol' ),
                    'kafe'      => array( 'dom_id' => 'occ-kafe', 'label' => 'Legendary Kafe' ),
                );
                foreach ( $ls_occ_cards as $z_key => $z_meta ) :
                    $z_pct    = max( 0, min( 100, (int) ( $ls_occ_values[ $z_key ] ?? 45 ) ) );
                    $z_status = $z_pct >= 72 ? 'Yoğun' : ( $z_pct >= 45 ? 'Orta' : 'Sakin' );
                    $z_class  = $z_pct >= 72 ? 'is-busy' : ( $z_pct >= 45 ? 'is-moderate' : 'is-calm' );
                    ?>
                    <div class="ls-occ-item" id="<?php echo esc_attr( $z_meta['dom_id'] ); ?>" data-occ-key="<?php echo esc_attr( $z_key ); ?>">
                        <div class="ls-flex-between">
                            <span class="ls-occ-name"><?php echo esc_html( $z_meta['label'] ); ?></span>
                            <span class="ls-occ-dot js-occ-dot <?php echo esc_attr( $z_class ); ?>" aria-hidden="true"></span>
                        </div>
                        <div class="ls-flex-between" style="align-items: baseline;">
                            <strong class="ls-occ-pct js-occ-pct">%<?php echo esc_html( (string) $z_pct ); ?></strong>
                            <span class="ls-occ-status js-occ-status"><?php echo esc_html( $z_status ); ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<?php if ( $ls_enable_map_3d ) : ?>
<!-- =======================================================================
     3. 3D INTERACTIVE FACILITY MAP CONTAINER (PHASE 3 THREE.JS ARCHITECTURAL MAP)
     ======================================================================= -->
<section id="ls-3d-map-section" class="ls-section">
    <div class="ls-container">
        <div class="ls-map3d-shell" data-reveal="scale" data-reveal-delay="0">
            <!-- Turkish Top Control Bar -->
            <div class="ls-map3d-toolbar">
                <div class="ls-map3d-toolbar__title">
                    <div class="ls-flex-wrap" style="gap: 0.45rem;">
                        <span class="ls-badge ls-badge--accent">2D MİMARİ PLANDAN 3D KAMPÜSE</span>
                        <span class="ls-badge ls-badge--success">Canlı Rezervasyon Entegreli</span>
                    </div>
                    <h2 style="font-size: clamp(1.35rem, 2.2vw, 1.85rem);">İnteraktif 3D Tesis Haritası</h2>
                </div>

                <div class="ls-map3d-toolbar__controls" role="toolbar" aria-label="3D Harita Kat ve Görünüm Kontrolleri">
                    <button type="button" class="ls-map3d-btn is-active" data-map3d-view="2d">
                        2D Genel Bakış (Sıfırla)
                    </button>
                    <button type="button" class="ls-map3d-btn" data-map3d-view="acik">
                        Açık Alan
                    </button>
                    <button type="button" class="ls-map3d-btn" data-map3d-view="kat_1">
                        1. Kat (Kapalı Salonlar)
                    </button>
                    <button type="button" class="ls-map3d-btn" data-map3d-view="kat_2">
                        2. Kat (Fitness &amp; Kulüp)
                    </button>
                    <button
                        type="button"
                        id="ls-map3d-daynight-toggle"
                        class="ls-map3d-btn ls-map3d-btn--mode"
                        aria-pressed="false"
                    >
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                        </svg>
                        <span class="js-daynight-label">Gündüz / Gece Modu</span>
                    </button>
                </div>
            </div>

            <!-- 3D WebGL Viewport + Floating Pins + Glassmorphism Side Drawer -->
            <div class="ls-map3d-stage">
                <div id="ls-3d-canvas-container" class="ls-map3d-canvas-wrap" aria-label="İnteraktif 3D Tesis Modeli"></div>
                <div id="ls-3d-labels-container" class="ls-map3d-labels"></div>

                <!-- Bottom-Left Interactive Hint Pill & Color Legend -->
                <div class="ls-map3d-hud-legend" aria-hidden="true">
                    <span class="ls-map3d-legend-item" style="color: var(--ls-text-light); font-weight: 700;">
                        <span>Sürükle: Döndür • Tekerlek: Yakınlaştır • Tıkla: Seç</span>
                    </span>
                    <span class="ls-map3d-legend-item">
                        <span class="ls-map3d-swatch" style="background: #2E7D4F; border: 1px solid #E8DCC4;"></span>
                        <span>Açık Alan</span>
                    </span>
                    <span class="ls-map3d-legend-item">
                        <span class="ls-map3d-swatch" style="background: #8B5CF6;"></span>
                        <span>Seçili / Hover</span>
                    </span>
                </div>

                <!-- Glassmorphism Side Drawer (Live WordPress Data & 1-Click Booking) -->
                <aside id="ls-map3d-drawer" class="ls-map3d-drawer" aria-label="Seçili Saha Detayları ve Canlı Rezervasyon">
                    <div class="ls-drawer-hero">
                        <img
                            id="ls-drawer-photo"
                            src="<?php echo esc_url( function_exists( 'ls_get_salon_image' ) ? ls_get_salon_image( 0 ) : '' ); ?>"
                            alt="Seçili spor alanı fotoğrafı"
                            class="ls-drawer-hero__img"
                            loading="lazy"
                        >
                        <div class="ls-drawer-hero__fade" aria-hidden="true"></div>
                        <span id="ls-drawer-konum" class="ls-badge ls-badge--accent ls-drawer-hero__badge">Açık Alan Kampüsü</span>
                        <button type="button" id="ls-map3d-drawer-close" class="ls-map3d-drawer__close ls-drawer-hero__close" aria-label="Detay Panelini Kapat">
                            ✕
                        </button>
                    </div>

                    <div class="ls-map3d-drawer__header" style="padding-top: 0;">
                        <div class="ls-flex-col" style="gap: 0.25rem;">
                            <h3 id="ls-drawer-title" style="font-size: 1.2rem;">Açık Futbol Sahası</h3>
                        </div>
                    </div>

                    <?php if ( $ls_enable_studio_3d ) : ?>
                        <button type="button" id="ls-drawer-studio-btn" class="ls-btn ls-btn--secondary ls-btn--sm ls-btn--full">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path d="M12 2L2 7l10 5 10-5-10-5z"></path>
                                <path d="M2 17l10 5 10-5"></path>
                                <path d="M2 12l10 5 10-5"></path>
                            </svg>
                            <span>3D Modeli Ayrı İncele</span>
                        </button>
                    <?php endif; ?>

                    <div class="ls-map3d-meta-grid">
                        <div class="ls-map3d-meta-box">
                            <span style="font-size: 0.72rem; color: var(--ls-text-muted);">SAATLİK ÜCRET</span>
                            <strong id="ls-drawer-price" style="color: var(--ls-text-light); font-size: 1rem;">2.800 ₺ / Saat</strong>
                        </div>
                        <div class="ls-map3d-meta-box">
                            <span style="font-size: 0.72rem; color: var(--ls-text-muted);">KAPASİTE</span>
                            <strong id="ls-drawer-capacity" style="color: var(--ls-secondary); font-size: 0.88rem;">14 Oyuncu</strong>
                        </div>
                    </div>

                    <!-- Assigned Branch Trainers -->
                    <div class="ls-flex-col" style="gap: 0.45rem;">
                        <span style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--ls-secondary);">
                            Görevli Branş Antrenörleri
                        </span>
                        <div id="ls-drawer-trainers" class="ls-flex-col" style="gap: 0.45rem;"></div>
                    </div>

                    <!-- Live Booking Section -->
                    <div id="ls-drawer-booking-section" class="ls-flex-col" style="gap: 0.75rem;">
                        <div class="ls-field">
                            <label for="ls-drawer-date" class="ls-label" style="font-size: 0.8rem;">Rezervasyon Tarihi Seçin</label>
                            <input
                                type="date"
                                id="ls-drawer-date"
                                class="ls-input"
                                style="padding: 0.55rem 0.8rem; font-size: 0.88rem;"
                                min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>"
                                value="<?php echo esc_attr( gmdate( 'Y-m-d', strtotime( '+1 day' ) ) ); ?>"
                            >
                        </div>

                        <div class="ls-field">
                            <span class="ls-label" style="font-size: 0.8rem;">Canlı Saat Dilimleri (08:00 – 22:00)</span>
                            <div id="ls-drawer-slots" class="ls-map3d-slots"></div>
                        </div>

                        <button type="button" id="ls-drawer-book-btn" class="ls-btn ls-btn--primary ls-btn--full">
                            Seçili Saati Hemen Rezerve Et
                        </button>
                    </div>

                    <div id="ls-drawer-service-notice" style="display: none;">
                        <a href="<?php echo esc_url( ls_get_page_url( 'uyelik-planlari' ) ); ?>" class="ls-btn ls-btn--secondary ls-btn--full">
                            Üyelik Planlarını İncele
                        </a>
                    </div>
                </aside>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- =======================================================================
     4. TESİS OLANAKLARI (APPLE BENTO GRID: SOYUNMA ODASI, DUŞ, OTOPARK, KAFE)
     ======================================================================= -->
<section class="ls-section" id="tesis-olanaklari">
    <div class="ls-container ls-flex-col ls-gap-lg">
        <div class="ls-flex-between" style="flex-wrap: wrap;">
            <div class="ls-flex-col ls-gap-xs">
                <span class="ls-badge ls-badge--accent">KONFOR VE MİMARİ AYRICALIKLAR</span>
                <h2>Tesis Olanakları</h2>
                <p>Antrenman öncesi ve sonrasında ihtiyaç duyduğunuz tüm lüks detaylar tek çatı altında.</p>
            </div>
            <a href="<?php echo esc_url( ls_get_page_url( 'uyelik-planlari' ) ); ?>" class="ls-btn ls-btn--outline">
                Üyelik Ayrıcalıklarını Gör
            </a>
        </div>

        <div class="ls-bento-grid">
            <!-- 1. Soyunma Odası (Span 7) -->
            <article class="ls-bento-card ls-bento-card--photo ls-bento-card--span-7" data-reveal="up" data-reveal-delay="0">
                <img
                    src="<?php echo esc_url( function_exists( 'ls_get_amenity_image' ) ? ls_get_amenity_image( 'soyunma' ) : '' ); ?>"
                    alt="Legendary Sports VIP Soyunma Odası ve Akıllı Dolaplar"
                    class="ls-bento-photo"
                    loading="lazy"
                >
                <div class="ls-bento-scrim" aria-hidden="true"></div>
                <div class="ls-bento-top">
                    <div class="ls-bento-icon" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="4" y="2" width="16" height="20" rx="2"></rect>
                            <line x1="12" y1="2" x2="12" y2="22"></line>
                            <circle cx="9" cy="12" r="1"></circle>
                            <circle cx="15" cy="12" r="1"></circle>
                        </svg>
                    </div>
                    <span class="ls-badge ls-badge--accent">VIP Konfor</span>
                </div>
                <div class="ls-bento-glass">
                    <h3>Soyunma Odası &amp; Akıllı Dolap Sistemi</h3>
                    <p>
                        Dijital QR bilekliğinizle çalışan temassız kilitli havalandırmalı dolaplar, yerden ısıtmalı antibakteriyel zemin ve özel takım soyunma odaları.
                    </p>
                    <div class="ls-bento-features">
                        <span class="ls-badge">QR Akıllı Kilit</span>
                        <span class="ls-badge">Takım &amp; Bireysel Kabinler</span>
                        <span class="ls-badge">Dezenfekte Havlu</span>
                    </div>
                </div>
            </article>

            <!-- 2. Duş (Span 5) -->
            <article class="ls-bento-card ls-bento-card--photo ls-bento-card--span-5" data-reveal="up" data-reveal-delay="65">
                <img
                    src="<?php echo esc_url( function_exists( 'ls_get_amenity_image' ) ? ls_get_amenity_image( 'dus' ) : '' ); ?>"
                    alt="Legendary Sports Spa Yağmur Duş ve Termal Alanları"
                    class="ls-bento-photo"
                    loading="lazy"
                >
                <div class="ls-bento-scrim" aria-hidden="true"></div>
                <div class="ls-bento-top">
                    <div class="ls-bento-icon" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M4 4l5 5"></path>
                            <path d="M13 6a4 4 0 0 1 5.66 5.66l-7 7A4 4 0 0 1 6 13z"></path>
                            <line x1="14" y1="15" x2="14.01" y2="15"></line>
                            <line x1="17" y1="18" x2="17.01" y2="18"></line>
                            <line x1="11" y1="18" x2="11.01" y2="18"></line>
                        </svg>
                    </div>
                    <span class="ls-badge ls-badge--success">Spa &amp; Yenilenme</span>
                </div>
                <div class="ls-bento-glass">
                    <h3>Duş &amp; Termal Dinlenme Alanları</h3>
                    <p>
                        32 bağımsız tek kişilik yağmur duş kabini, organik bakım ürünleri, antrenman sonrası kas gevşetici buhar odası ve sauna.
                    </p>
                    <div class="ls-bento-features">
                        <span class="ls-badge">Özel Yağmur Duş</span>
                        <span class="ls-badge">7/24 Termal Su</span>
                    </div>
                </div>
            </article>

            <!-- 3. Otopark (Span 5) -->
            <article class="ls-bento-card ls-bento-card--photo ls-bento-card--span-5" data-reveal="up" data-reveal-delay="115">
                <img
                    src="<?php echo esc_url( function_exists( 'ls_get_amenity_image' ) ? ls_get_amenity_image( 'otopark' ) : '' ); ?>"
                    alt="Legendary Sports 250 Araçlık Modern Otopark ve Elektrikli Şarj İstasyonları"
                    class="ls-bento-photo"
                    loading="lazy"
                >
                <div class="ls-bento-scrim" aria-hidden="true"></div>
                <div class="ls-bento-top">
                    <div class="ls-bento-icon" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="18" height="18" rx="3"></rect>
                            <path d="M9 17V7h4a3 3 0 0 1 0 6H9"></path>
                        </svg>
                    </div>
                    <span class="ls-badge">Ücretsiz Erişim</span>
                </div>
                <div class="ls-bento-glass">
                    <h3>Otopark &amp; Elektrikli Şarj İstasyonu</h3>
                    <p>
                        250 araç kapasiteli plaka tanımalı modern otopark, 12 adet yüksek hızlı elektrikli araç (EV) şarj ünitesi ve bisiklet parkı.
                    </p>
                    <div class="ls-bento-features">
                        <span class="ls-badge">250 Araç Kapasite</span>
                        <span class="ls-badge">12x Hızlı EV Şarj</span>
                    </div>
                </div>
            </article>

            <!-- 4. Kafe (Span 7) -->
            <article class="ls-bento-card ls-bento-card--photo ls-bento-card--span-7" data-reveal="up" data-reveal-delay="160">
                <img
                    src="<?php echo esc_url( function_exists( 'ls_get_amenity_image' ) ? ls_get_amenity_image( 'kafe' ) : '' ); ?>"
                    alt="Legendary Sports 2. Kat Panoramik Kafe ve Sporcu Vitamin Bar"
                    class="ls-bento-photo"
                    loading="lazy"
                >
                <div class="ls-bento-scrim" aria-hidden="true"></div>
                <div class="ls-bento-top">
                    <div class="ls-bento-icon" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M17 8h1a4 4 0 1 1 0 8h-1"></path>
                            <path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"></path>
                            <line x1="6" y1="2" x2="6" y2="4"></line>
                            <line x1="10" y1="2" x2="10" y2="4"></line>
                            <line x1="14" y1="2" x2="14" y2="4"></line>
                        </svg>
                    </div>
                    <span class="ls-badge ls-badge--accent">2. Kat Panoramik Teras</span>
                </div>
                <div class="ls-bento-glass">
                    <h3>Kafe &amp; Sporcu Vitamin Bar</h3>
                    <p>
                        Ana binanın 2. katında tüm açık sahalara bakan Legendary Kafe; taze protein shake’ler, makro dengeli sporcu kaseleri ve nitelikli espresso çeşitleriyle hizmetinizdedir.
                    </p>
                    <div class="ls-bento-features">
                        <span class="ls-badge">İzole Whey &amp; Vegan Shake</span>
                        <span class="ls-badge">Makro Sporcu Menüsü</span>
                        <span class="ls-badge">Wi-Fi Lounge</span>
                    </div>
                </div>
            </article>
        </div>
    </div>
</section>

<?php if ( $ls_enable_matcher ) : ?>
<!-- =======================================================================
     5. AKILLI PROGRAM ÖNERİCİ (3-STEP INTERACTIVE SMART MATCHER)
     ======================================================================= -->
<section class="ls-section" id="akilli-program-onerici">
    <div class="ls-container">
        <div class="ls-glass-panel ls-matcher-shell" id="ls-smart-matcher" data-reveal="up" data-reveal-delay="40">
            <div class="ls-flex-between" style="flex-wrap: wrap;">
                <div class="ls-flex-col ls-gap-xs">
                    <span class="ls-badge ls-badge--accent">YAPAY ZEKA DESTEKLİ EŞLEŞTİRME</span>
                    <h2>Akıllı Program Önerici</h2>
                    <p>3 kısa soruda hedefinize en uygun spor branşını, PT paketini ve uzman antrenörü bulalım.</p>
                </div>
                <div class="ls-matcher-progress" style="width: 180px;" aria-hidden="true">
                    <span class="ls-matcher-step-dot is-active" data-matcher-dot="1"></span>
                    <span class="ls-matcher-step-dot" data-matcher-dot="2"></span>
                    <span class="ls-matcher-step-dot" data-matcher-dot="3"></span>
                </div>
            </div>

            <!-- Step 1: Hedef -->
            <div class="ls-matcher-step is-active" data-matcher-step="1">
                <h3>1. Adım: Birincil antrenman hedefiniz nedir?</h3>
                <div class="ls-matcher-options">
                    <button type="button" class="ls-matcher-option" data-matcher-field="goal" data-matcher-choice="kondisyon" data-matcher-next="2">
                        <span class="ls-badge ls-badge--accent">Kuvvet &amp; Kondisyon</span>
                        <strong>Yağ Yakımı, Patlayıcı Hız &amp; Atletik Fizik</strong>
                        <span style="font-size: 0.85rem; color: var(--ls-text-muted);">Yüksek kalori yakımı, kas kütlesi ve dayanıklılık odaklı.</span>
                    </button>

                    <button type="button" class="ls-matcher-option" data-matcher-field="goal" data-matcher-choice="teknik" data-matcher-next="2">
                        <span class="ls-badge ls-badge--success">Branş Uzmanlığı</span>
                        <strong>Bireysel Teknik, Şut &amp; Raket Ustalaşması</strong>
                        <span style="font-size: 0.85rem; color: var(--ls-text-muted);">Tenis, basketbol, yüzme veya masa tenisinde birebir teknik gelişim.</span>
                    </button>

                    <button type="button" class="ls-matcher-option" data-matcher-field="goal" data-matcher-choice="takim" data-matcher-next="2">
                        <span class="ls-badge">Takım &amp; Grup Ruhu</span>
                        <strong>Takım Maçları, Taktik &amp; Grup Akademisi</strong>
                        <span style="font-size: 0.85rem; color: var(--ls-text-muted);">Futbol, basketbol ve voleybolda grup enerjisiyle antrenman.</span>
                    </button>
                </div>
            </div>

            <!-- Step 2: Mimari Alan Tercihi -->
            <div class="ls-matcher-step" data-matcher-step="2">
                <h3>2. Adım: Açık alan kampüsünü mü yoksa kapalı salonları mı tercih edersiniz?</h3>
                <div class="ls-matcher-options">
                    <button type="button" class="ls-matcher-option" data-matcher-field="environment" data-matcher-choice="acik" data-matcher-next="3">
                        <span class="ls-badge">Açık Alan Kampüsü</span>
                        <strong>Açık Hava Sahaları &amp; Olimpik Havuz</strong>
                        <span style="font-size: 0.85rem; color: var(--ls-text-muted);">Doğal temiz havada hibrit çim futbol, tenis, voleybol ve 50m havuz.</span>
                    </button>

                    <button type="button" class="ls-matcher-option" data-matcher-field="environment" data-matcher-choice="kapali" data-matcher-next="3">
                        <span class="ls-badge ls-badge--accent">Ana Bina (1. &amp; 2. Kat)</span>
                        <strong>İklimlendirmeli Kapalı Salonlar &amp; VIP Gym</strong>
                        <span style="font-size: 0.85rem; color: var(--ls-text-muted);">1. Kat kapalı kortlar, boks ringi ve 2. Kat panoramik fitness salonu.</span>
                    </button>
                </div>
            </div>

            <!-- Step 3: Tercih Edilen Saat -->
            <div class="ls-matcher-step" data-matcher-step="3">
                <h3>3. Adım: Antrenman için hangi zaman dilimi size daha uygun?</h3>
                <div class="ls-matcher-options">
                    <button type="button" class="ls-matcher-option" data-matcher-field="schedule" data-matcher-choice="sabah" data-matcher-next="4">
                        <span class="ls-badge ls-badge--success">07:00 – 12:00</span>
                        <strong>Sabah Dinamik Başlangıç Seansları</strong>
                        <span style="font-size: 0.85rem; color: var(--ls-text-muted);">Güne yüksek enerji ve sakin saha atmosferiyle başlayın.</span>
                    </button>

                    <button type="button" class="ls-matcher-option" data-matcher-field="schedule" data-matcher-choice="aksam" data-matcher-next="4">
                        <span class="ls-badge ls-badge--accent">17:00 – 22:30</span>
                        <strong>İş &amp; Okul Çıkışı Akşam Prime Seansları</strong>
                        <span style="font-size: 0.85rem; color: var(--ls-text-muted);">LED projektör aydınlatmalı akşam PT ve maç atmosferi.</span>
                    </button>

                    <button type="button" class="ls-matcher-option" data-matcher-field="schedule" data-matcher-choice="haftasonu" data-matcher-next="4">
                        <span class="ls-badge">Cumartesi – Pazar</span>
                        <strong>Hafta Sonu Yoğunlaştırılmış Program</strong>
                        <span style="font-size: 0.85rem; color: var(--ls-text-muted);">Hafta sonu bireysel gelişim ve grup akademi kampları.</span>
                    </button>
                </div>
            </div>

            <!-- Result View -->
            <div class="ls-matcher-step" id="ls-matcher-result">
                <div class="ls-card" style="background: rgba(139, 92, 246, 0.14); border-color: var(--ls-accent);">
                    <div class="ls-flex-between" style="flex-wrap: wrap;">
                        <span class="ls-badge ls-badge--accent">SİZE ÖZEL LEGENDARY SPORTS REÇETESİ</span>
                        <button type="button" id="ls-matcher-reset" class="ls-btn ls-btn--outline ls-btn--sm">
                            Testi Yeniden Başlat
                        </button>
                    </div>

                    <h3 id="ls-rec-package" style="font-size: 1.65rem; color: var(--ls-text-light);">Pro Performans Bireysel PT Paketi</h3>
                    <p id="ls-rec-desc"></p>

                    <div class="ls-grid-3" style="margin-top: 0.5rem;">
                        <div class="ls-glass-panel" style="padding: 1rem;">
                            <span style="font-size: 0.78rem; color: var(--ls-text-muted);">ÖNERİLEN SPOR BRANŞI</span>
                            <strong id="ls-rec-sport" style="display: block; color: var(--ls-text-light); margin-top: 0.25rem;">Futbol &amp; Kondisyon</strong>
                        </div>
                        <div class="ls-glass-panel" style="padding: 1rem;">
                            <span style="font-size: 0.78rem; color: var(--ls-text-muted);">EŞLEŞEN UZMAN ANTRENÖR</span>
                            <strong id="ls-rec-trainer" style="display: block; color: var(--ls-text-light); margin-top: 0.25rem;">Burak Demirtaş</strong>
                        </div>
                        <div class="ls-glass-panel" style="padding: 1rem;">
                            <span style="font-size: 0.78rem; color: var(--ls-text-muted);">MİMARİ SAHA &amp; SEANS</span>
                            <strong id="ls-rec-court" style="display: block; color: var(--ls-text-light); margin-top: 0.25rem;">Açık Futbol Sahası</strong>
                        </div>
                    </div>

                    <div class="ls-flex-wrap" style="margin-top: 0.75rem;">
                        <a href="<?php echo esc_url( ls_get_page_url( 'pt-paketler' ) ); ?>#ls-booking-section" class="ls-btn ls-btn--primary ls-btn--lg">
                            Bu Program İçin Hemen Randevu Al
                        </a>
                        <a href="<?php echo esc_url( ls_get_page_url( 'antrenorler' ) ); ?>" class="ls-btn ls-btn--secondary ls-btn--lg">
                            Antrenör Takvimini İncele
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ( $ls_enable_health_lab ) : ?>
<!-- =======================================================================
     6. PRO CALORIE, MACRO & HEALTH LAB (AKILLI KALORİ & SAĞLIK LABORATUVARI)
     ======================================================================= -->
<section class="ls-section" id="ls-health-lab-section">
    <div class="ls-container">
        <div class="ls-glass-panel ls-hl-shell" data-reveal="up" data-reveal-delay="30">
            <div class="ls-flex-between" style="flex-wrap: wrap;">
                <div class="ls-flex-col ls-gap-xs">
                    <span class="ls-badge ls-badge--accent">MİFFLİN-ST JEOR BİLİMSEL ANALİZ</span>
                    <h2>Akıllı Kalori &amp; Sağlık Laboratuvarı</h2>
                    <p style="max-width: 740px;">
                        Biyometrik değerlerinizi girin; günlük kalori ihtiyacınızı, bazal metabolizma hızınızı (BMR), BMI durumunuzu, su ve protein hedeflerinizi saniyeler içinde canlı hesaplayın.
                    </p>
                </div>
            </div>

            <div class="ls-hl-grid">
                <!-- Left Inputs Panel -->
                <div class="ls-card ls-hl-inputs">
                    <div class="ls-field">
                        <span class="ls-label">Cinsiyet</span>
                        <div class="ls-hl-gender-row" role="radiogroup" aria-label="Cinsiyet Seçimi">
                            <label class="ls-hl-radio">
                                <input type="radio" name="ls_hl_gender" value="erkek" checked>
                                <span>Erkek</span>
                            </label>
                            <label class="ls-hl-radio">
                                <input type="radio" name="ls_hl_gender" value="kadin">
                                <span>Kadın</span>
                            </label>
                        </div>
                    </div>

                    <div class="ls-form-row" style="grid-template-columns: repeat(3, 1fr);">
                        <div class="ls-field">
                            <label for="ls-hl-age" class="ls-label">Yaş</label>
                            <input type="number" id="ls-hl-age" class="ls-input" min="14" max="90" value="26">
                        </div>
                        <div class="ls-field">
                            <label for="ls-hl-height" class="ls-label">Boy (cm)</label>
                            <input type="number" id="ls-hl-height" class="ls-input" min="130" max="230" value="178">
                        </div>
                        <div class="ls-field">
                            <label for="ls-hl-weight" class="ls-label">Kilo (kg)</label>
                            <input type="number" id="ls-hl-weight" class="ls-input" min="35" max="200" value="75">
                        </div>
                    </div>

                    <div class="ls-field">
                        <label for="ls-hl-activity" class="ls-label">Aktivite Seviyesi</label>
                        <select id="ls-hl-activity" class="ls-select">
                            <option value="1.2">Hareketsiz (Masa Başı / Egzersiz Yok)</option>
                            <option value="1.375">Hafif Aktif (Haftada 1–2 Gün Spor)</option>
                            <option value="1.55" selected>Orta Aktif (Haftada 3–4 Gün Antrenman)</option>
                            <option value="1.725">Çok Aktif (Haftada 5–6 Gün Yoğun Spor)</option>
                            <option value="1.9">Profesyonel Sporcu (Çift Antrenman)</option>
                        </select>
                    </div>

                    <div class="ls-field">
                        <label for="ls-hl-goal" class="ls-label">Antrenman &amp; Beslenme Hedefi</label>
                        <select id="ls-hl-goal" class="ls-select">
                            <option value="ver">Kilo Ver (Sağlıklı Yağ Yakımı)</option>
                            <option value="koru" selected>Formu Koru (Atletik Denge)</option>
                            <option value="kazan">Kas Kazan (Hipertrofi &amp; Kuvvet)</option>
                        </select>
                    </div>
                </div>

                <!-- Right Live Real-Time Outputs Panel -->
                <div class="ls-flex-col ls-gap-md">
                    <div class="ls-hl-kpi-grid">
                        <div class="ls-card ls-hl-kpi" style="border-color: rgba(139, 92, 246, 0.45);">
                            <span class="ls-hl-kpi__label">GÜNLÜK KALORİ HEDEFİ</span>
                            <strong class="ls-hl-kpi__val"><span id="ls-hl-out-calories">2.675</span> <small>kcal</small></strong>
                            <span class="ls-hl-kpi__sub">Bazal Metabolizma (BMR): <strong id="ls-hl-out-bmr">1.726 kcal</strong></span>
                        </div>

                        <div class="ls-card ls-hl-kpi">
                            <span class="ls-hl-kpi__label">GÜNLÜK SU &amp; PROTEİN</span>
                            <div class="ls-flex-between" style="gap: 0.75rem;">
                                <div>
                                    <strong class="ls-hl-kpi__val" id="ls-hl-out-water" style="font-size: 1.55rem;">3.2 Lt</strong>
                                    <span class="ls-hl-kpi__sub" style="display: block;">Su İhtiyacı</span>
                                </div>
                                <div>
                                    <strong class="ls-hl-kpi__val" id="ls-hl-out-protein" style="font-size: 1.55rem; color: var(--ls-accent-hover);">201 g</strong>
                                    <span class="ls-hl-kpi__sub" style="display: block;">Protein Hedefi</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- BMI Meter Bar -->
                    <div class="ls-card" style="padding: 1.25rem; gap: 0.65rem;">
                        <div class="ls-flex-between">
                            <span class="ls-hl-kpi__label">VÜCUT KİTLE İNDEKSİ (BMI)</span>
                            <div class="ls-flex" style="align-items: center; gap: 0.5rem;">
                                <strong id="ls-hl-out-bmi" style="font-size: 1.15rem; color: var(--ls-text-light);">23.7</strong>
                                <span id="ls-hl-out-bmi-label" class="ls-badge" style="font-size: 0.78rem;">Normal</span>
                            </div>
                        </div>
                        <div class="ls-hl-bar-track" aria-hidden="true">
                            <div id="ls-hl-out-bmi-bar" class="ls-hl-bar-fill" style="width: 44%;"></div>
                        </div>
                        <div class="ls-flex-between" style="font-size: 0.72rem; color: var(--ls-text-muted);">
                            <span>Zayıf (&lt;18.5)</span>
                            <span>Normal (18.5–24.9)</span>
                            <span>Fazla Kilolu (25–29.9)</span>
                        </div>
                    </div>

                    <!-- Macro Distribution Stacked Bar -->
                    <div class="ls-card" style="padding: 1.25rem; gap: 0.75rem;">
                        <span class="ls-hl-kpi__label">GÜNLÜK MAKRO DAĞILIMI</span>
                        <div class="ls-macro-bar" aria-hidden="true">
                            <div id="ls-macro-seg-protein" class="ls-macro-seg ls-macro-seg--protein" style="width: 30%;"></div>
                            <div id="ls-macro-seg-carb" class="ls-macro-seg ls-macro-seg--carb" style="width: 45%;"></div>
                            <div id="ls-macro-seg-fat" class="ls-macro-seg ls-macro-seg--fat" style="width: 25%;"></div>
                        </div>
                        <div class="ls-flex-wrap" style="gap: 0.65rem; font-size: 0.8rem;">
                            <span class="ls-badge ls-badge--violet-solid" id="ls-macro-lbl-protein">Protein: %30 (201g)</span>
                            <span class="ls-badge" id="ls-macro-lbl-carb">Karbonhidrat: %45 (301g)</span>
                            <span class="ls-badge ls-badge--success" id="ls-macro-lbl-fat">Sağlıklı Yağ: %25 (74g)</span>
                        </div>
                    </div>

                    <!-- Dynamic PT Recommendation CTA -->
                    <div class="ls-glass-panel" style="padding: 1.25rem; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; border-color: rgba(139, 92, 246, 0.38);">
                        <div class="ls-flex-col" style="gap: 0.2rem; flex: 1 1 240px;">
                            <span style="font-size: 0.74rem; font-weight: 700; color: var(--ls-accent-hover);">ÖNERİLEN PT PROGRAMI</span>
                            <strong id="ls-hl-rec-title" style="color: var(--ls-text-light);">Pro Performans Bireysel PT Paketi (16 Seans)</strong>
                            <span id="ls-hl-rec-desc" style="font-size: 0.84rem; color: var(--ls-secondary);">Mevcut atletik formunuzu koruyarak kuvvet ve kondisyonunuzu bir üst seviyeye taşımak için ideal program.</span>
                        </div>
                        <a id="ls-hl-rec-link" href="<?php echo esc_url( ls_get_page_url( 'pt-paketler' ) ); ?>#ls-booking-section" class="ls-btn ls-btn--primary">
                            Eşleşen PT Paketini Gör &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<?php
$ls_leaderboard = function_exists( 'ls_get_club_leaderboard' ) ? ls_get_club_leaderboard( 5 ) : array();
if ( ! empty( $ls_leaderboard ) ) :
    $ls_current_uid = get_current_user_id();
    ?>
<!-- =======================================================================
     8. KULÜP LİDERLİK TABLOSU (EN AKTİF ÜYELER)
     ======================================================================= -->
<section id="ls-leaderboard-section" class="ls-section">
    <div class="ls-container">
        <div class="ls-glass-panel ls-lb-shell" data-reveal="up" data-reveal-delay="0">
            <div class="ls-flex-between" style="flex-wrap: wrap; gap: 1rem;">
                <div class="ls-flex-col ls-gap-xs">
                    <div class="ls-flex-wrap" style="gap: 0.5rem;">
                        <span class="ls-badge ls-badge--accent">CANLI PUAN SIRALAMASI</span>
                        <span class="ls-badge ls-badge--success">QR Giriş +10 • Rezervasyon +20 • Maç +15</span>
                    </div>
                    <h2>Kulüp Liderlik Tablosu (En Aktif Üyeler)</h2>
                    <p style="max-width: 720px;">
                        Turnike geçişleri, saha/PT rezervasyonları ve maç katılımlarından kazanılan canlı puanlarla tesisimizin en aktif ilk 5 üyesi.
                    </p>
                </div>

                <a href="<?php echo esc_url( is_user_logged_in() ? ls_get_page_url( 'uye-paneli' ) : ls_get_page_url( 'giris-yap' ) ); ?>" class="ls-btn ls-btn--secondary">
                    <?php echo esc_html( is_user_logged_in() ? 'Sıralamamı Gör' : 'Giriş Yap & Puan Kazan' ); ?>
                </a>
            </div>

            <div class="ls-lb-list" role="list" aria-label="En Aktif İlk 5 Kulüp Üyesi">
                <?php foreach ( $ls_leaderboard as $lb_row ) : ?>
                    <?php
                    $rank       = (int) $lb_row['rank'];
                    $rank_class = $rank <= 3 ? ( 'ls-lb-rank--' . $rank ) : 'ls-lb-rank--other';
                    $is_me      = ( $ls_current_uid > 0 && $ls_current_uid === (int) $lb_row['user_id'] );
                    $initial    = mb_strtoupper( mb_substr( (string) $lb_row['display_name'], 0, 1, 'UTF-8' ), 'UTF-8' );
                    ?>
                    <div class="ls-lb-row<?php echo $is_me ? ' is-current-user' : ''; ?>" role="listitem">
                        <div class="ls-lb-identity">
                            <span class="ls-lb-rank <?php echo esc_attr( $rank_class ); ?>" aria-label="<?php echo esc_attr( $rank . '. sıra' ); ?>">
                                #<?php echo esc_html( (string) $rank ); ?>
                            </span>
                            <span class="ls-lb-avatar" aria-hidden="true"><?php echo esc_html( $initial ); ?></span>
                            <div class="ls-flex-col" style="gap: 0.15rem;">
                                <div class="ls-flex-wrap" style="gap: 0.45rem; align-items: center;">
                                    <strong class="ls-lb-name"><?php echo esc_html( (string) $lb_row['display_name'] ); ?></strong>
                                    <?php if ( $is_me ) : ?>
                                        <span class="ls-badge ls-badge--violet-solid" style="font-size: 0.68rem; padding: 0.15rem 0.55rem;">Sen</span>
                                    <?php endif; ?>
                                </div>
                                <div class="ls-lb-pills">
                                    <span class="ls-lb-pill"><?php echo esc_html( (int) $lb_row['checkins'] . ' Giriş' ); ?></span>
                                    <span class="ls-lb-pill"><?php echo esc_html( (int) $lb_row['bookings'] . ' Rezervasyon' ); ?></span>
                                    <span class="ls-lb-pill"><?php echo esc_html( (int) $lb_row['matches'] . ' Maç' ); ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="ls-lb-points">
                            <strong><?php echo esc_html( number_format( (int) $lb_row['points'], 0, ',', '.' ) ); ?></strong>
                            <span>Puan</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<?php
get_footer();
