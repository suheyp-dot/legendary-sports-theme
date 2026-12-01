<?php
/**
 * Theme Header Template
 *
 * Semantic HTML5 header with skip-to-content link and responsive Turkish navbar.
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;

$ls_current_user      = wp_get_current_user();
$ls_is_logged_in      = is_user_logged_in();
$ls_is_admin          = $ls_is_logged_in && current_user_can( 'manage_options' );
$ls_appearance        = function_exists( 'ls_get_appearance_settings' ) ? ls_get_appearance_settings() : array();
$ls_enable_health_lab = function_exists( 'ls_is_feature_enabled' ) ? ls_is_feature_enabled( 'health_lab' ) : true;
$ls_enable_spotlight  = function_exists( 'ls_is_feature_enabled' ) ? ls_is_feature_enabled( 'spotlight_search' ) : true;
$ls_show_announcement = ! empty( $ls_appearance['announcement_enabled'] ) && '' !== trim( (string) ( $ls_appearance['announcement_text'] ?? '' ) );
$ls_announcement_text = (string) ( $ls_appearance['announcement_text'] ?? '' );
$ls_announcement_url  = (string) ( $ls_appearance['announcement_url'] ?? '' );

$ls_nav_items = array(
    array(
        'label' => 'Ana Sayfa',
        'url'   => home_url( '/' ),
        'match' => is_front_page() || is_home(),
    ),
    array(
        'label' => 'PT & Paketler',
        'url'   => ls_get_page_url( 'pt-paketler' ),
        'match' => is_page( 'pt-paketler' ) || is_singular( 'pt_paket' ),
    ),
    array(
        'label' => 'Antrenörler',
        'url'   => ls_get_page_url( 'antrenorler' ),
        'match' => is_page( 'antrenorler' ) || is_singular( 'antrenor' ) || is_post_type_archive( 'antrenor' ),
    ),
    array(
        'label' => 'Salonlar',
        'url'   => ls_get_page_url( 'salonlar-ve-kiralama' ),
        'match' => is_page( 'salonlar-ve-kiralama' ) || is_singular( 'salon' ) || is_post_type_archive( 'salon' ),
    ),
    array(
        'label' => 'Maç Bul',
        'url'   => ls_get_page_url( 'mac-bul' ),
        'match' => is_page( 'mac-bul' ),
    ),
    array(
        'label' => 'Üyelik',
        'url'   => ls_get_page_url( 'uyelik-planlari' ),
        'match' => is_page( 'uyelik-planlari' ),
    ),
);

if ( $ls_enable_health_lab ) {
    $ls_nav_items[] = array(
        'label' => 'Kalori Lab',
        'url'   => home_url( '/#ls-health-lab-section' ),
        'match' => false,
    );
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="ls-skip-link" href="#primary-content">İçeriğe Atla</a>

<?php if ( $ls_show_announcement ) : ?>
    <div
        id="ls-announcement-bar"
        class="ls-announcement-bar"
        role="region"
        aria-label="Acil Kulüp Duyurusu"
        data-announcement-key="<?php echo esc_attr( md5( $ls_announcement_text . '|' . $ls_announcement_url ) ); ?>"
    >
        <div class="ls-container ls-announcement-bar__inner">
            <div class="ls-announcement-bar__content">
                <span class="ls-announcement-bar__pill">DUYURU</span>
                <span class="ls-announcement-bar__text"><?php echo esc_html( $ls_announcement_text ); ?></span>
                <?php if ( '' !== trim( $ls_announcement_url ) ) : ?>
                    <a href="<?php echo esc_url( $ls_announcement_url ); ?>" class="ls-announcement-bar__cta">
                        İncele &rarr;
                    </a>
                <?php endif; ?>
            </div>
            <button
                type="button"
                id="ls-announcement-close"
                class="ls-announcement-bar__close"
                aria-label="Duyuru Bandını Kapat"
            >
                ✕
            </button>
        </div>
    </div>
<?php endif; ?>

<header class="ls-header" id="ls-site-header" role="banner">
    <div class="ls-container ls-navbar">
        <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="ls-brand" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?> Ana Sayfa">
            <span class="ls-brand__mark" aria-hidden="true">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#F5EFE6" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2L15.09 8.26L22 9.27L17 14.14L18.18 21.02L12 17.77L5.82 21.02L7 14.14L2 9.27L8.91 8.26L12 2Z"/>
                </svg>
            </span>
            <span class="ls-brand__text">
                <span class="ls-brand__title">LEGENDARY SPORTS</span>
                <span class="ls-brand__subtitle">Mimari Spor Kompleksi</span>
            </span>
        </a>

        <button
            type="button"
            class="ls-mobile-toggle"
            id="ls-mobile-menu-toggle"
            aria-expanded="false"
            aria-controls="ls-primary-navigation"
            aria-label="Ana Menüyü Aç veya Kapat"
        >
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
        </button>

        <div class="ls-nav-collapse" id="ls-primary-navigation">
            <nav aria-label="Ana Navigasyon">
                <ul class="ls-nav-menu">
                    <?php foreach ( $ls_nav_items as $ls_item ) : ?>
                        <li>
                            <a
                                href="<?php echo esc_url( $ls_item['url'] ); ?>"
                                class="ls-nav-link<?php echo $ls_item['match'] ? ' is-active' : ''; ?>"
                                <?php echo $ls_item['match'] ? 'aria-current="page"' : ''; ?>
                            >
                                <?php echo esc_html( $ls_item['label'] ); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>

            <div class="ls-nav-actions">
                <?php if ( $ls_enable_spotlight ) : ?>
                    <button
                        type="button"
                        id="ls-spotlight-open-btn"
                        class="ls-icon-pill ls-icon-circle"
                        aria-label="Hızlı Ara (Ctrl+K)"
                        title="Hızlı Ara (Ctrl+K)"
                    >
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                    </button>
                <?php endif; ?>

                <?php if ( $ls_is_logged_in ) : ?>
                    <div class="ls-notif-wrap">
                        <button
                            type="button"
                            id="ls-notif-bell-btn"
                            class="ls-icon-pill ls-icon-circle ls-notif-bell"
                            aria-expanded="false"
                            aria-controls="ls-notif-dropdown"
                            aria-label="Randevu Hatırlatmaları ve Bildirimler"
                            title="Bildirimler"
                        >
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                                <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                            </svg>
                            <span id="ls-notif-badge" class="ls-notif-badge" style="display: none;">0</span>
                        </button>
                        <div id="ls-notif-dropdown" class="ls-notif-dropdown" role="region" aria-label="Bildirim Merkezi">
                            <div class="ls-notif-dropdown__head">
                                <strong>Bildirim Merkezi</strong>
                                <span class="ls-badge ls-badge--accent" style="font-size: 0.7rem;">2 Saat Öncesi Uyarı</span>
                            </div>
                            <button
                                type="button"
                                id="ls-enable-os-notif-btn"
                                class="ls-btn ls-btn--primary ls-btn--sm ls-btn--full"
                                style="display: none;"
                            >
                                Bildirimleri Etkinleştir
                            </button>
                            <div id="ls-notif-list" class="ls-notif-list">
                                <div class="ls-notif-empty">Yükleniyor...</div>
                            </div>
                            <a href="<?php echo esc_url( ls_get_page_url( 'uye-paneli' ) ); ?>" class="ls-btn ls-btn--outline ls-btn--sm ls-btn--full">
                                Tüm Randevuları Gör
                            </a>
                        </div>
                    </div>

                    <div class="ls-account-wrap" id="ls-account-dropdown-wrap">
                        <button
                            type="button"
                            id="ls-account-menu-btn"
                            class="ls-account-pill <?php echo $ls_is_admin ? 'ls-account-pill--admin' : 'ls-account-pill--member'; ?>"
                            aria-expanded="false"
                            aria-controls="ls-account-dropdown"
                            aria-haspopup="menu"
                        >
                            <span><?php echo esc_html( $ls_is_admin ? 'Yönetici' : 'Üye' ); ?></span>
                            <span class="ls-account-pill__caret" aria-hidden="true">▾</span>
                        </button>

                        <div id="ls-account-dropdown" class="ls-account-dropdown" role="menu" aria-label="Hesap Menüsü">
                            <div class="ls-account-dropdown__head">
                                <strong><?php echo esc_html( $ls_current_user->display_name ?: $ls_current_user->user_login ); ?></strong>
                                <span><?php echo esc_html( $ls_current_user->user_email ); ?></span>
                            </div>
                            <div class="ls-account-dropdown__links">
                                <?php if ( $ls_is_admin ) : ?>
                                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=legendary-yonetim' ) ); ?>" class="ls-account-dropdown__item ls-account-dropdown__item--accent" role="menuitem">
                                        Yönetim Paneli
                                    </a>
                                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=legendary-turnike' ) ); ?>" class="ls-account-dropdown__item" role="menuitem">
                                        QR Turnike Kontrol
                                    </a>
                                    <a href="<?php echo esc_url( ls_get_page_url( 'uye-paneli' ) ); ?>" class="ls-account-dropdown__item" role="menuitem">
                                        Üye Paneli
                                    </a>
                                <?php else : ?>
                                    <a href="<?php echo esc_url( ls_get_page_url( 'uye-paneli' ) ); ?>" class="ls-account-dropdown__item ls-account-dropdown__item--accent" role="menuitem">
                                        Üye Paneli
                                    </a>
                                    <a href="<?php echo esc_url( ls_get_page_url( 'mac-bul' ) ); ?>" class="ls-account-dropdown__item" role="menuitem">
                                        Maç Bul
                                    </a>
                                <?php endif; ?>
                                <a href="<?php echo esc_url( function_exists( 'ls_get_logout_url' ) ? ls_get_logout_url() : wp_logout_url( home_url( '/' ) ) ); ?>" class="ls-account-dropdown__item ls-account-dropdown__item--danger" role="menuitem">
                                    Çıkış Yap
                                </a>
                            </div>
                        </div>
                    </div>
                <?php else : ?>
                    <a href="<?php echo esc_url( ls_get_page_url( 'giris-yap' ) ); ?>" class="ls-btn ls-btn--outline ls-btn--sm" style="white-space: nowrap;">
                        Giriş Yap
                    </a>
                    <a href="<?php echo esc_url( ls_get_page_url( 'kayit-ol' ) ); ?>" class="ls-btn ls-btn--primary ls-btn--sm" style="white-space: nowrap;">
                        Kayıt Ol
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</header>

<main id="primary-content" role="main" tabindex="-1">
