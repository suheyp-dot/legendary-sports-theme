<?php
/**
 * Full-Power WordPress Admin Control Center (`Legendary Yönetim`)
 * (`/inc/wp-admin-panel.php`)
 *
 * Provides real-time management of bookings, memberships, appearance & feature toggles,
 * live facility occupancy, dynamic membership pricing, club settings, system tools,
 * and UTF-8 BOM Excel-ready CSV exports.
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;

/* ==========================================================================
   1. GLOBAL SETTINGS GETTERS & SAFE FALLBACKS (FRONTEND + BACKEND)
   ========================================================================== */

/**
 * Return the list of admin page slugs belonging to Legendary Yönetim.
 *
 * @return string[]
 */
function ls_get_admin_panel_slugs() {
    return array(
        'legendary-yonetim',
        'legendary-rezervasyonlar',
        'legendary-uyelikler',
        'legendary-turnike',
        'legendary-degerlendirmeler',
        'legendary-gorunum',
        'legendary-fiyatlar',
        'legendary-ayarlar',
        'ls-email-settings',
    );
}

/**
 * Return Appearance, Hero, Occupancy & Feature Toggles settings (`ls_appearance_settings`).
 *
 * @return array<string, mixed>
 */
function ls_get_appearance_settings() {
    $defaults = array(
        'announcement_enabled' => false,
        'announcement_text'    => 'Yeni üyelere ilk bireysel PT seansı ücretsiz!',
        'announcement_url'     => '',
        'hero_title'           => 'Efsanevi Performans, Tek Çatı Altında',
        'hero_subtitle'        => 'Açık hava olimpik sahaları ve iki katlı modern mimari spor kompleksimizde; uluslararası sertifikalı antrenörlerle bireysel PT, grupsal akademi ve saatlik saha kiralama ayrıcalığını keşfedin.',
        'hero_cta_text'        => '3D Tesisi Keşfet',
        'occupancy_mode'       => 'auto',
        'occupancy_values'     => array(
            'fitness'   => 58,
            'yuzme'     => 34,
            'basketbol' => 62,
            'futbol'    => 76,
            'kafe'      => 28,
        ),
        'features'             => array(
            'facility_map_3d'  => true,
            'court_studio_3d'  => true,
            'health_lab'       => true,
            'smart_matcher'    => true,
            'spotlight_search' => true,
            'voice_reader'     => true,
        ),
    );

    $saved = get_option( 'ls_appearance_settings', array() );
    if ( ! is_array( $saved ) ) {
        $saved = array();
    }

    $merged                     = wp_parse_args( $saved, $defaults );
    $merged['announcement_enabled'] = ! empty( $merged['announcement_enabled'] );
    $merged['announcement_text']    = (string) ( $merged['announcement_text'] ?? $defaults['announcement_text'] );
    $merged['announcement_url']     = (string) ( $merged['announcement_url'] ?? '' );
    $merged['hero_title']           = trim( (string) ( $merged['hero_title'] ?? '' ) ) !== '' ? (string) $merged['hero_title'] : $defaults['hero_title'];
    $merged['hero_subtitle']        = trim( (string) ( $merged['hero_subtitle'] ?? '' ) ) !== '' ? (string) $merged['hero_subtitle'] : $defaults['hero_subtitle'];
    $merged['hero_cta_text']        = trim( (string) ( $merged['hero_cta_text'] ?? '' ) ) !== '' ? (string) $merged['hero_cta_text'] : $defaults['hero_cta_text'];
    $merged['occupancy_mode']       = ( isset( $merged['occupancy_mode'] ) && 'manual' === $merged['occupancy_mode'] ) ? 'manual' : 'auto';

    $saved_occ = ( isset( $saved['occupancy_values'] ) && is_array( $saved['occupancy_values'] ) ) ? $saved['occupancy_values'] : array();
    $occ       = array();
    foreach ( $defaults['occupancy_values'] as $zone_key => $default_val ) {
        $val              = isset( $saved_occ[ $zone_key ] ) ? (int) $saved_occ[ $zone_key ] : $default_val;
        $occ[ $zone_key ] = max( 0, min( 100, $val ) );
    }
    $merged['occupancy_values'] = $occ;

    $saved_features = ( isset( $saved['features'] ) && is_array( $saved['features'] ) ) ? $saved['features'] : null;
    $features       = array();
    foreach ( $defaults['features'] as $feat_key => $default_enabled ) {
        if ( null === $saved_features ) {
            $features[ $feat_key ] = $default_enabled;
        } else {
            $features[ $feat_key ] = ! empty( $saved_features[ $feat_key ] );
        }
    }
    $merged['features'] = $features;

    return $merged;
}

/**
 * Check whether an interactive site-wide feature toggle is enabled.
 *
 * @param string $feature_key Feature key from `ls_appearance_settings['features']`.
 * @return bool
 */
function ls_is_feature_enabled( $feature_key ) {
    $settings = ls_get_appearance_settings();
    if ( ! isset( $settings['features'][ $feature_key ] ) ) {
        return true;
    }
    return (bool) $settings['features'][ $feature_key ];
}

/**
 * Return default & saved Membership Plans pricing config (`ls_membership_plans_config`).
 *
 * @return array<string, array<string, mixed>>
 */
function ls_get_membership_plans_config() {
    $defaults = array(
        'standart' => array(
            'key'           => 'standart',
            'name'          => 'Standart Üyelik',
            'description'   => 'Seçtiğiniz ana spor branşında sınırsız tesis kullanımı, VIP soyunma odası, duş ve otopark erişimi.',
            'monthly_price' => 3250,
            'discount_3m'   => 10,
            'discount_12m'  => 20,
            'badge'         => 'Esnek Başlangıç',
            'featured'      => false,
            'features'      => array(
                'Seçili Branş Sahalarına & Fitness Alanına Erişim',
                'VIP Soyunma Odası & Akıllı Dolap Kullanımı',
                'Yağmur Duş & Dinlenme Alanı Erişimi',
                'Ücretsiz 250 Araçlık Akıllı Otopark',
                'Dijital QR Üye Kartı ile Hızlı Turnike Geçişi',
            ),
        ),
        'pro'      => array(
            'key'           => 'pro',
            'name'          => 'Pro Performans',
            'description'   => 'Tüm açık ve kapalı salonlara tam erişim, aylık InBody vücut analizi ve ücretsiz saha kiralama avantajı.',
            'monthly_price' => 4500,
            'discount_3m'   => 15,
            'discount_12m'  => 20,
            'badge'         => 'En Popüler',
            'featured'      => true,
            'features'      => array(
                'Tüm Açık Alan ve 1./2. Kat Salonlarına Erişim',
                'Her Ay 1 Saatlik Ücretsiz Saha / Kort Kiralama Hakkı',
                'Uzman Antrenör ile Aylık InBody Vücut Analizi',
                'VIP Soyunma Odası, Sauna & Yağmur Duş',
                'Legendary Kafe & Vitamin Bar’da %15 Üye İndirimi',
            ),
        ),
        'vip'      => array(
            'key'           => 'vip',
            'name'          => 'Legendary VIP',
            'description'   => '8 spor branşının tamamında sınırsız kullanım, özel PT seans hediyesi ve öncelikli saha rezervasyonu.',
            'monthly_price' => 6200,
            'discount_3m'   => 15,
            'discount_12m'  => 20,
            'badge'         => 'Sınırsız VIP',
            'featured'      => false,
            'features'      => array(
                '8 Olimpik Spor Branşının Tamamında Sınırsız Erişim',
                '4 Seans Bireysel PT Özel Antrenman Hediyesi',
                'Ayda 2 Saat Ücretsiz Açık/Kapalı Saha Kiralama',
                '7 Gün Önceden Öncelikli Online Rezervasyon Hakkı',
                'İsme Özel 3B Holografik Dijital QR Üyelik Kartı & Misafir Hakkı',
            ),
        ),
    );

    $saved = get_option( 'ls_membership_plans_config', array() );
    if ( ! is_array( $saved ) ) {
        $saved = array();
    }

    $result = array();
    foreach ( $defaults as $key => $def ) {
        $row      = ( isset( $saved[ $key ] ) && is_array( $saved[ $key ] ) ) ? $saved[ $key ] : array();
        $features = isset( $row['features'] ) && is_array( $row['features'] ) ? array_values( array_filter( array_map( 'trim', $row['features'] ) ) ) : $def['features'];
        if ( empty( $features ) ) {
            $features = $def['features'];
        }

        $result[ $key ] = array(
            'key'           => $key,
            'name'          => trim( (string) ( $row['name'] ?? '' ) ) !== '' ? (string) $row['name'] : $def['name'],
            'description'   => trim( (string) ( $row['description'] ?? '' ) ) !== '' ? (string) $row['description'] : $def['description'],
            'monthly_price' => isset( $row['monthly_price'] ) ? max( 100, (int) $row['monthly_price'] ) : $def['monthly_price'],
            'discount_3m'   => isset( $row['discount_3m'] ) ? max( 0, min( 80, (int) $row['discount_3m'] ) ) : $def['discount_3m'],
            'discount_12m'  => isset( $row['discount_12m'] ) ? max( 0, min( 80, (int) $row['discount_12m'] ) ) : $def['discount_12m'],
            'badge'         => isset( $row['badge'] ) && '' !== trim( (string) $row['badge'] ) ? (string) $row['badge'] : $def['badge'],
            'featured'      => ! empty( $def['featured'] ),
            'features'      => $features,
        );
    }

    return $result;
}

/**
 * Compute authoritative total & monthly price for a plan and billing duration.
 *
 * @param array<string, mixed> $plan            Plan config entry.
 * @param int                  $duration_months Billing duration in months (1, 3, 6, 12).
 * @return array{total:int,monthly:int,original:int,discount_pct:int}
 */
function ls_calculate_membership_plan_price( $plan, $duration_months ) {
    $duration_months = max( 1, (int) $duration_months );
    $monthly_base    = max( 0, (int) ( $plan['monthly_price'] ?? 3250 ) );
    $discount_pct    = 0;

    if ( $duration_months >= 12 ) {
        $discount_pct = max( 0, min( 80, (int) ( $plan['discount_12m'] ?? 20 ) ) );
    } elseif ( $duration_months >= 3 ) {
        $discount_pct = max( 0, min( 80, (int) ( $plan['discount_3m'] ?? 10 ) ) );
    }

    $original = $monthly_base * $duration_months;
    $total    = (int) round( $original * ( 1 - ( $discount_pct / 100 ) ) );
    $monthly  = (int) round( $total / $duration_months );

    return array(
        'total'        => $total,
        'monthly'      => $monthly,
        'original'     => $original,
        'discount_pct' => $discount_pct,
    );
}

/**
 * Return Club Settings (`ls_club_settings`) with safe Turkish defaults.
 *
 * @return array<string, mixed>
 */
function ls_get_club_settings() {
    $defaults = array(
        'phone'               => '+90 (212) 480 90 10',
        'email'               => 'iletisim@legendarysports.com.tr',
        'address'             => 'Levent Spor Bulvarı No: 42, Beşiktaş / İstanbul',
        'working_hours'       => 'Hafta İçi: 06:00 - 23:00 | Hafta Sonu: 08:00 - 22:00',
        'member_counter_base' => 1480,
    );

    $saved = get_option( 'ls_club_settings', array() );
    if ( ! is_array( $saved ) ) {
        $saved = array();
    }

    $merged = wp_parse_args( $saved, $defaults );

    return array(
        'phone'               => trim( (string) ( $merged['phone'] ?? '' ) ) !== '' ? (string) $merged['phone'] : $defaults['phone'],
        'email'               => trim( (string) ( $merged['email'] ?? '' ) ) !== '' ? (string) $merged['email'] : $defaults['email'],
        'address'             => trim( (string) ( $merged['address'] ?? '' ) ) !== '' ? (string) $merged['address'] : $defaults['address'],
        'working_hours'       => trim( (string) ( $merged['working_hours'] ?? '' ) ) !== '' ? (string) $merged['working_hours'] : $defaults['working_hours'],
        'member_counter_base' => isset( $saved['member_counter_base'] ) ? max( 0, (int) $saved['member_counter_base'] ) : $defaults['member_counter_base'],
    );
}

/**
 * Generate a unique `LS-2026-XXXX` QR code token for memberships.
 *
 * @return string
 */
function ls_generate_admin_qr_token() {
    global $wpdb;

    $table = $wpdb->prefix . 'ls_memberships';
    $year  = current_time( 'Y' );
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $len   = strlen( $chars );

    for ( $attempt = 0; $attempt < 10; $attempt++ ) {
        $suffix = '';
        for ( $i = 0; $i < 4; $i++ ) {
            $suffix .= $chars[ wp_rand( 0, $len - 1 ) ];
        }
        $token = 'LS-' . $year . '-' . $suffix;

        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table ) {
            $exists = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE qr_code_token = %s", $token ) );
            if ( 0 === $exists ) {
                return $token;
            }
        } else {
            return $token;
        }
    }

    return 'LS-' . $year . '-' . strtoupper( substr( md5( uniqid( '', true ) ), 0, 4 ) );
}

/**
 * Helper to check if a booking status represents a cancelled booking.
 *
 * @param string $status Booking status string.
 * @return bool
 */
function ls_is_booking_cancelled( $status ) {
    return in_array( (string) $status, array( 'iptal', 'iptal_edildi' ), true );
}

/* ==========================================================================
   2. WORDPRESS ADMIN MENU REGISTRATION & CONDITIONAL ASSET ENQUEUING
   ========================================================================== */

/**
 * Register the `Legendary Yönetim` top-level menu and all submenus.
 */
function ls_register_admin_menus() {
    add_menu_page(
        'Legendary Yönetim — Genel Bakış',
        'Legendary Yönetim',
        'manage_options',
        'legendary-yonetim',
        'ls_render_admin_overview_page',
        'dashicons-awards',
        3
    );

    add_submenu_page(
        'legendary-yonetim',
        'Genel Bakış — Legendary Yönetim',
        'Genel Bakış',
        'manage_options',
        'legendary-yonetim',
        'ls_render_admin_overview_page'
    );

    add_submenu_page(
        'legendary-yonetim',
        'Rezervasyonlar — Legendary Yönetim',
        'Rezervasyonlar',
        'manage_options',
        'legendary-rezervasyonlar',
        'ls_render_admin_bookings_page'
    );

    add_submenu_page(
        'legendary-yonetim',
        'Üyelikler & Üyeler — Legendary Yönetim',
        'Üyelikler & Üyeler',
        'manage_options',
        'legendary-uyelikler',
        'ls_render_admin_memberships_page'
    );

    add_submenu_page(
        'legendary-yonetim',
        'Görünüm & Özellikler — Legendary Yönetim',
        'Görünüm & Özellikler',
        'manage_options',
        'legendary-gorunum',
        'ls_render_admin_appearance_page'
    );

    add_submenu_page(
        'legendary-yonetim',
        'Üyelik Fiyatları — Legendary Yönetim',
        'Üyelik Fiyatları',
        'manage_options',
        'legendary-fiyatlar',
        'ls_render_admin_pricing_page'
    );

    add_submenu_page(
        'legendary-yonetim',
        'Tesis Ayarları — Legendary Yönetim',
        'Tesis Ayarları',
        'manage_options',
        'legendary-ayarlar',
        'ls_render_admin_settings_page'
    );
}
add_action( 'admin_menu', 'ls_register_admin_menus', 10 );

/**
 * Enqueue custom admin stylesheet and helper JS ONLY on Legendary Yönetim screens.
 *
 * @param string $hook_suffix Current admin screen hook suffix.
 */
function ls_enqueue_admin_panel_assets( $hook_suffix ) {
    $current_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
    $allowed      = ls_get_admin_panel_slugs();

    $is_ls_screen = in_array( $current_page, $allowed, true );
    if ( ! $is_ls_screen ) {
        foreach ( $allowed as $slug ) {
            if ( false !== strpos( (string) $hook_suffix, $slug ) ) {
                $is_ls_screen = true;
                break;
            }
        }
    }

    if ( ! $is_ls_screen ) {
        return;
    }

    if ( file_exists( LS_THEME_DIR . '/assets/css/wp-admin-custom.css' ) ) {
        wp_enqueue_style(
            'ls-wp-admin-custom',
            LS_THEME_URI . '/assets/css/wp-admin-custom.css',
            array(),
            (string) filemtime( LS_THEME_DIR . '/assets/css/wp-admin-custom.css' )
        );
    }

    if ( file_exists( LS_THEME_DIR . '/assets/js/wp-admin-panel.js' ) ) {
        wp_enqueue_script(
            'ls-wp-admin-panel',
            LS_THEME_URI . '/assets/js/wp-admin-panel.js',
            array(),
            (string) filemtime( LS_THEME_DIR . '/assets/js/wp-admin-panel.js' ),
            true
        );
    }
}
add_action( 'admin_enqueue_scripts', 'ls_enqueue_admin_panel_assets' );

/* ==========================================================================
   3. EXCEL-READY UTF-8 BOM CSV EXPORTS (`admin_init`)
   ========================================================================== */

/**
 * Handle CSV exports cleanly before any admin HTML is output.
 */
function ls_handle_admin_csv_exports() {
    if ( ! is_admin() || ! isset( $_GET['ls_export_csv'] ) ) {
        return;
    }

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'Bu işlemi gerçekleştirmek için yönetici yetkisine sahip olmanız gerekir.', 'Yetkisiz Erişim', array( 'response' => 403 ) );
    }

    $export_type = sanitize_key( wp_unslash( $_GET['ls_export_csv'] ) );
    global $wpdb;

    if ( 'bookings' === $export_type ) {
        check_admin_referer( 'ls_export_bookings_csv' );

        $table = $wpdb->prefix . 'ls_bookings';
        $rows  = array();
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table ) {
            $rows = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY booking_date DESC, id DESC" );
        }

        while ( ob_get_level() > 0 ) {
            ob_end_clean();
        }

        $filename = 'legendary-rezervasyonlar-' . current_time( 'Y-m-d' ) . '.csv';
        header( 'Content-Type: text/csv; charset=UTF-8' );
        header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
        header( 'Pragma: no-cache' );
        header( 'Expires: 0' );

        $output = fopen( 'php://output', 'w' );
        if ( false !== $output ) {
            // UTF-8 BOM for clean Turkish Excel import (ş, ğ, ü, ö, ç, İ).
            fwrite( $output, "\xEF\xBB\xBF" );
            fputcsv(
                $output,
                array( 'ID', 'Üye Adı', 'E-posta', 'Tür', 'Salon / PT Paketi', 'Antrenör', 'Tarih', 'Saat Dilimi', 'Durum', 'Oluşturulma' )
            );

            if ( is_array( $rows ) ) {
                foreach ( $rows as $row ) {
                    $is_guest = ( 0 === (int) $row->user_id );
                    if ( $is_guest ) {
                        $g_name     = trim( (string) ( $row->guest_name ?? '' ) );
                        $g_phone    = trim( (string) ( $row->guest_phone ?? '' ) );
                        $user_name  = ( '' !== $g_name ? $g_name : 'Misafir Ziyaretçi' ) . ' (Misafir)';
                        $user_email = trim( (string) ( $row->guest_email ?? '' ) ) . ( '' !== $g_phone ? ' | ' . $g_phone : '' );
                    } else {
                        $user       = get_userdata( (int) $row->user_id );
                        $user_name  = $user instanceof WP_User ? $user->display_name : 'Üye #' . (int) $row->user_id;
                        $user_email = $user instanceof WP_User ? $user->user_email : '';
                    }
                    $type_label    = 'pt' === $row->booking_type ? 'PT Randevusu' : 'Salon / Saha';
                    $target_title  = $row->target_id ? html_entity_decode( get_the_title( (int) $row->target_id ), ENT_QUOTES, 'UTF-8' ) : 'Genel Seans';
                    $trainer_title = $row->trainer_id ? html_entity_decode( get_the_title( (int) $row->trainer_id ), ENT_QUOTES, 'UTF-8' ) : 'Antrenörsüz';
                    $status_label  = ls_is_booking_cancelled( $row->status ) ? 'İptal Edildi' : 'Onaylandı';

                    fputcsv(
                        $output,
                        array(
                            (int) $row->id,
                            $user_name,
                            $user_email,
                            $type_label,
                            $target_title ? $target_title : '-',
                            $trainer_title ? $trainer_title : '-',
                            (string) $row->booking_date,
                            (string) $row->time_slot,
                            $status_label,
                            (string) ( $row->created_at ?? '' ),
                        )
                    );
                }
            }
            fclose( $output );
        }
        exit;
    }

    if ( 'memberships' === $export_type ) {
        check_admin_referer( 'ls_export_memberships_csv' );

        $table = $wpdb->prefix . 'ls_memberships';
        $rows  = array();
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table ) {
            $rows = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id DESC" );
        }

        while ( ob_get_level() > 0 ) {
            ob_end_clean();
        }

        $filename = 'legendary-uyelikler-' . current_time( 'Y-m-d' ) . '.csv';
        header( 'Content-Type: text/csv; charset=UTF-8' );
        header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
        header( 'Pragma: no-cache' );
        header( 'Expires: 0' );

        $output = fopen( 'php://output', 'w' );
        if ( false !== $output ) {
            fwrite( $output, "\xEF\xBB\xBF" );
            fputcsv(
                $output,
                array( 'ID', 'Üye Adı', 'E-posta', 'Telefon', 'Spor Branşı', 'Plan Adı', 'Süre (Ay)', 'Tutar (₺)', 'Durum', 'QR Kod Token', 'Başlangıç Tarihi', 'Bitiş Tarihi' )
            );

            if ( is_array( $rows ) ) {
                foreach ( $rows as $row ) {
                    $user       = get_userdata( (int) $row->user_id );
                    $user_name  = $user instanceof WP_User ? $user->display_name : 'Üye #' . (int) $row->user_id;
                    $user_email = $user instanceof WP_User ? $user->user_email : '';
                    $user_phone = $user instanceof WP_User ? (string) get_user_meta( $user->ID, 'ls_phone', true ) : '';
                    $status_map = array(
                        'aktif'        => 'Aktif',
                        'pasif'        => 'Pasif',
                        'suresi_doldu' => 'Süresi Doldu',
                    );
                    $status_lbl = $status_map[ (string) $row->status ] ?? (string) $row->status;

                    fputcsv(
                        $output,
                        array(
                            (int) $row->id,
                            $user_name,
                            $user_email,
                            $user_phone,
                            (string) $row->sport_branch,
                            (string) $row->plan_name,
                            (int) $row->duration_months,
                            number_format( (float) $row->price, 2, '.', '' ),
                            $status_lbl,
                            (string) $row->qr_code_token,
                            (string) $row->start_date,
                            (string) $row->end_date,
                        )
                    );
                }
            }
            fclose( $output );
        }
        exit;
    }
}
add_action( 'admin_init', 'ls_handle_admin_csv_exports' );

/* ==========================================================================
   4. SHARED ADMIN LAYOUT HELPERS
   ========================================================================== */

/**
 * Render unified Legendary Yönetim header banner and quick submenu navigation tabs.
 *
 * @param string $title        Main Turkish heading.
 * @param string $subtitle     Descriptive Turkish subtitle.
 * @param string $active_slug  Current admin page slug.
 * @param string $actions_html Optional right-side action buttons HTML.
 */
function ls_render_admin_header( $title, $subtitle, $active_slug, $actions_html = '' ) {
    $tabs = array(
        'legendary-yonetim'          => 'Genel Bakış',
        'legendary-rezervasyonlar'   => 'Rezervasyonlar',
        'legendary-uyelikler'        => 'Üyelikler & Üyeler',
        'legendary-turnike'          => 'QR Turnike Kontrol',
        'legendary-degerlendirmeler' => 'Değerlendirmeler',
        'legendary-gorunum'          => 'Görünüm & Özellikler',
        'legendary-fiyatlar'         => 'Üyelik Fiyatları',
        'legendary-ayarlar'          => 'Tesis Ayarları',
        'ls-email-settings'          => 'E-posta & Bildirimler',
    );
    ?>
    <header class="ls-adm-hero">
        <div class="ls-adm-hero__top">
            <div class="ls-adm-hero__brand">
                <div class="ls-adm-kicker-row">
                    <span class="ls-adm-kicker">LEGENDARY SPORTS • KONTROL MERKEZİ</span>
                    <a
                        href="https://github.com/suheyp-dot"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="ls-adm-github-link"
                        aria-label="Geliştirici GitHub profili: suheyp-dot"
                    >
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M12 .5C5.65.5.5 5.65.5 12c0 5.08 3.29 9.39 7.86 10.91.57.1.78-.25.78-.55 0-.27-.01-1.16-.02-2.11-3.2.7-3.87-1.36-3.87-1.36-.52-1.33-1.28-1.69-1.28-1.69-1.05-.72.08-.7.08-.7 1.16.08 1.77 1.19 1.77 1.19 1.03 1.76 2.7 1.25 3.36.96.1-.75.4-1.25.73-1.54-2.55-.29-5.24-1.28-5.24-5.69 0-1.26.45-2.29 1.19-3.09-.12-.29-.52-1.46.11-3.05 0 0 .97-.31 3.18 1.18a11.06 11.06 0 0 1 5.79 0c2.2-1.49 3.17-1.18 3.17-1.18.63 1.59.23 2.76.11 3.05.74.8 1.19 1.83 1.19 3.09 0 4.42-2.69 5.39-5.26 5.68.41.36.78 1.06.78 2.14 0 1.55-.01 2.79-.01 3.17 0 .31.21.66.79.55A11.51 11.51 0 0 0 23.5 12C23.5 5.65 18.35.5 12 .5Z"/>
                        </svg>
                        <span>github.com/suheyp-dot</span>
                    </a>
                </div>
                <h1 class="ls-adm-hero__title"><?php echo esc_html( $title ); ?></h1>
                <p class="ls-adm-hero__sub"><?php echo esc_html( $subtitle ); ?></p>
            </div>
            <?php if ( '' !== $actions_html ) : ?>
                <div class="ls-adm-hero__actions">
                    <?php echo $actions_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </div>
            <?php endif; ?>
        </div>

        <nav class="ls-adm-tabs" aria-label="Legendary Yönetim Sayfaları">
            <?php foreach ( $tabs as $slug => $label ) : ?>
                <a
                    href="<?php echo esc_url( admin_url( 'admin.php?page=' . $slug ) ); ?>"
                    class="ls-adm-tab<?php echo ( $slug === $active_slug ) ? ' is-active' : ''; ?>"
                >
                    <?php echo esc_html( $label ); ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </header>
    <?php
}

/**
 * Render a styled Turkish admin status notice.
 *
 * @param string $message Notice text.
 * @param string $type    Notice type ('success'|'error'|'info').
 */
function ls_render_admin_notice( $message, $type = 'success' ) {
    if ( '' === $message ) {
        return;
    }
    $allowed_types = array( 'success', 'error', 'info' );
    $safe_type     = in_array( $type, $allowed_types, true ) ? $type : 'success';
    ?>
    <div class="ls-adm-notice ls-adm-notice--<?php echo esc_attr( $safe_type ); ?>" role="status">
        <span><?php echo esc_html( $message ); ?></span>
    </div>
    <?php
}

/* ==========================================================================
   5. PAGE 1: GENEL BAKIŞ (`legendary-yonetim`)
   ========================================================================== */

function ls_render_admin_overview_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    global $wpdb;

    $bookings_table    = $wpdb->prefix . 'ls_bookings';
    $memberships_table = $wpdb->prefix . 'ls_memberships';
    $has_bookings      = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $bookings_table ) ) === $bookings_table );
    $has_memberships   = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $memberships_table ) ) === $memberships_table );

    $notice_msg  = '';
    $notice_type = 'success';

    // Nonce-protected system tool: Clean up cancelled bookings.
    if ( isset( $_POST['ls_cleanup_cancelled_action'] ) ) {
        check_admin_referer( 'ls_cleanup_cancelled_bookings', 'ls_cleanup_nonce' );
        if ( $has_bookings ) {
            $deleted = $wpdb->query(
                $wpdb->prepare(
                    "DELETE FROM {$bookings_table} WHERE status IN (%s, %s)",
                    'iptal',
                    'iptal_edildi'
                )
            );
            $count       = is_numeric( $deleted ) ? (int) $deleted : 0;
            $notice_msg  = $count > 0
                ? sprintf( '%d adet iptal edilmiş randevu kaydı veritabanından güvenle temizlendi.', $count )
                : 'Temizlenecek iptal edilmiş randevu kaydı bulunamadı.';
            $notice_type = 'success';
        }
    }

    // Gather KPIs.
    $user_counts     = count_users();
    $total_members   = (int) ( $user_counts['total_users'] ?? 0 );
    $active_subs     = $has_memberships ? (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$memberships_table} WHERE status = %s", 'aktif' ) ) : 0;
    $total_bookings  = $has_bookings ? (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$bookings_table}" ) : 0;
    $monthly_revenue = $has_memberships
        ? (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(price / GREATEST(duration_months, 1)), 0) FROM {$memberships_table} WHERE status = %s", 'aktif' ) )
        : 0.0;

    // Booking distribution metrics.
    $pt_count        = $has_bookings ? (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$bookings_table} WHERE booking_type = %s", 'pt' ) ) : 0;
    $salon_count     = $has_bookings ? (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$bookings_table} WHERE booking_type = %s", 'salon' ) ) : 0;
    $cancelled_count = $has_bookings ? (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$bookings_table} WHERE status IN (%s, %s)", 'iptal', 'iptal_edildi' ) ) : 0;
    $confirmed_count = max( 0, $total_bookings - $cancelled_count );

    $type_total    = max( 1, $pt_count + $salon_count );
    $pt_pct        = $total_bookings > 0 ? (int) round( ( $pt_count / $type_total ) * 100 ) : 0;
    $salon_pct     = $total_bookings > 0 ? (int) round( ( $salon_count / $type_total ) * 100 ) : 0;
    $status_total  = max( 1, $confirmed_count + $cancelled_count );
    $confirmed_pct = $total_bookings > 0 ? (int) round( ( $confirmed_count / $status_total ) * 100 ) : 0;
    $cancelled_pct = $total_bookings > 0 ? (int) round( ( $cancelled_count / $status_total ) * 100 ) : 0;

    // Recent 5 bookings for quick visibility.
    $recent_bookings = $has_bookings ? $wpdb->get_results( "SELECT * FROM {$bookings_table} ORDER BY id DESC LIMIT 5" ) : array();
    if ( ! is_array( $recent_bookings ) ) {
        $recent_bookings = array();
    }

    // SVG donut stroke calculation (radius 42 -> circumference ~263.89).
    $circ          = 263.89;
    $confirmed_len = $total_bookings > 0 ? round( ( $confirmed_pct / 100 ) * $circ, 2 ) : 0;

    $actions_html = sprintf(
        '<a href="%s" target="_blank" rel="noopener noreferrer" class="ls-adm-btn ls-adm-btn--sand">Siteyi Görüntüle ↗</a>',
        esc_url( home_url( '/' ) )
    );
    ?>
    <div class="wrap ls-adm-wrap">
        <?php
        ls_render_admin_header(
            'Genel Bakış',
            'Tesis üyelikleri, canlı rezervasyon dağılımları, tahmini aylık gelir ve hızlı sistem yönetim araçları.',
            'legendary-yonetim',
            $actions_html
        );
        ls_render_admin_notice( $notice_msg, $notice_type );
        ?>

        <!-- 4 KPI Cards -->
        <section class="ls-adm-kpi-grid" aria-label="Temel Performans Göstergeleri">
            <article class="ls-adm-kpi">
                <span class="ls-adm-kpi__label">Toplam Üye</span>
                <strong class="ls-adm-kpi__val"><?php echo esc_html( number_format( $total_members, 0, ',', '.' ) ); ?></strong>
                <span class="ls-adm-kpi__meta">Kayıtlı WordPress üye hesabı</span>
            </article>

            <article class="ls-adm-kpi">
                <span class="ls-adm-kpi__label">Aktif Abonelik</span>
                <strong class="ls-adm-kpi__val"><?php echo esc_html( number_format( $active_subs, 0, ',', '.' ) ); ?></strong>
                <span class="ls-adm-kpi__meta">Geçerli Dijital QR kartlı üyelik</span>
            </article>

            <article class="ls-adm-kpi">
                <span class="ls-adm-kpi__label">Toplam Rezervasyon</span>
                <strong class="ls-adm-kpi__val"><?php echo esc_html( number_format( $total_bookings, 0, ',', '.' ) ); ?></strong>
                <span class="ls-adm-kpi__meta"><?php echo esc_html( sprintf( '%d Onaylı • %d İptal', $confirmed_count, $cancelled_count ) ); ?></span>
            </article>

            <article class="ls-adm-kpi ls-adm-kpi--accent">
                <span class="ls-adm-kpi__label">Tahmini Aylık Gelir (₺)</span>
                <strong class="ls-adm-kpi__val"><?php echo esc_html( number_format( $monthly_revenue, 0, ',', '.' ) . ' ₺' ); ?></strong>
                <span class="ls-adm-kpi__meta">Aktif aboneliklerin aylık bazlı toplamı</span>
            </article>
        </section>

        <!-- Analytics Chart + System Tools -->
        <div class="ls-adm-grid-2">
            <!-- Pure-CSS / SVG Rezervasyon Dağılım Grafiği -->
            <section class="ls-adm-card">
                <div class="ls-adm-card__head">
                    <div>
                        <h2>Rezervasyon Dağılım Grafiği</h2>
                        <p>PT seansları, salon kiralamaları ve onay durumlarının anlık yüzdesel dağılımı.</p>
                    </div>
                    <span class="ls-adm-badge ls-adm-badge--violet"><?php echo esc_html( $total_bookings . ' Kayıt' ); ?></span>
                </div>

                <div class="ls-adm-chart-layout">
                    <div class="ls-adm-donut" aria-hidden="true">
                        <svg viewBox="0 0 110 110" width="110" height="110">
                            <circle cx="55" cy="55" r="42" fill="none" stroke="rgba(232,220,196,0.22)" stroke-width="12" />
                            <circle
                                cx="55"
                                cy="55"
                                r="42"
                                fill="none"
                                stroke="#8B5CF6"
                                stroke-width="12"
                                stroke-linecap="round"
                                stroke-dasharray="<?php echo esc_attr( $confirmed_len . ' ' . $circ ); ?>"
                                transform="rotate(-90 55 55)"
                            />
                        </svg>
                        <div class="ls-adm-donut__center">
                            <strong>%<?php echo esc_html( (string) $confirmed_pct ); ?></strong>
                            <span>Onay Oranı</span>
                        </div>
                    </div>

                    <div class="ls-adm-bars">
                        <div class="ls-adm-bar-group">
                            <span class="ls-adm-bar-group__title">Rezervasyon Türüne Göre (PT vs. Salon)</span>

                            <div class="ls-adm-bar-item">
                                <div class="ls-adm-bar-meta">
                                    <strong>PT Randevuları</strong>
                                    <span><?php echo esc_html( sprintf( '%d kayıt (%%%d)', $pt_count, $pt_pct ) ); ?></span>
                                </div>
                                <div class="ls-adm-bar-track">
                                    <div class="ls-adm-bar-fill ls-adm-bar-fill--violet" style="--ls-bar-w: <?php echo esc_attr( (string) $pt_pct ); ?>%;"></div>
                                </div>
                            </div>

                            <div class="ls-adm-bar-item">
                                <div class="ls-adm-bar-meta">
                                    <strong>Salon / Saha Kiralamaları</strong>
                                    <span><?php echo esc_html( sprintf( '%d kayıt (%%%d)', $salon_count, $salon_pct ) ); ?></span>
                                </div>
                                <div class="ls-adm-bar-track">
                                    <div class="ls-adm-bar-fill ls-adm-bar-fill--forest" style="--ls-bar-w: <?php echo esc_attr( (string) $salon_pct ); ?>%;"></div>
                                </div>
                            </div>
                        </div>

                        <div class="ls-adm-bar-group">
                            <span class="ls-adm-bar-group__title">Randevu Durumuna Göre (Onaylı vs. İptal)</span>

                            <div class="ls-adm-bar-item">
                                <div class="ls-adm-bar-meta">
                                    <strong>Onaylı Randevular</strong>
                                    <span><?php echo esc_html( sprintf( '%d kayıt (%%%d)', $confirmed_count, $confirmed_pct ) ); ?></span>
                                </div>
                                <div class="ls-adm-bar-track">
                                    <div class="ls-adm-bar-fill ls-adm-bar-fill--success" style="--ls-bar-w: <?php echo esc_attr( (string) $confirmed_pct ); ?>%;"></div>
                                </div>
                            </div>

                            <div class="ls-adm-bar-item">
                                <div class="ls-adm-bar-meta">
                                    <strong>İptal Edilen Randevular</strong>
                                    <span><?php echo esc_html( sprintf( '%d kayıt (%%%d)', $cancelled_count, $cancelled_pct ) ); ?></span>
                                </div>
                                <div class="ls-adm-bar-track">
                                    <div class="ls-adm-bar-fill ls-adm-bar-fill--danger" style="--ls-bar-w: <?php echo esc_attr( (string) $cancelled_pct ); ?>%;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Hızlı Sistem Araçları -->
            <section class="ls-adm-card">
                <div class="ls-adm-card__head">
                    <div>
                        <h2>Hızlı Sistem Araçları</h2>
                        <p>Tesis içerik kısayolları ve tek tıkla veritabanı bakım işlemleri.</p>
                    </div>
                </div>

                <div class="ls-adm-quick-grid">
                    <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=antrenor' ) ); ?>" class="ls-adm-quick-tile">
                        <strong>+ Yeni Antrenör Ekle</strong>
                        <span>Uzman kadroya yeni antrenör profili oluştur</span>
                    </a>
                    <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=salon' ) ); ?>" class="ls-adm-quick-tile">
                        <strong>+ Yeni Salon Ekle</strong>
                        <span>Açık saha veya kapalı salon/kort tanımla</span>
                    </a>
                    <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=pt_paket' ) ); ?>" class="ls-adm-quick-tile">
                        <strong>+ Yeni PT Paketi Ekle</strong>
                        <span>Bireysel veya grupsal özel ders paketi ekle</span>
                    </a>
                    <a href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener noreferrer" class="ls-adm-quick-tile ls-adm-quick-tile--dark">
                        <strong>Siteyi Görüntüle ↗</strong>
                        <span>Canlı ön yüz değişikliklerini anında incele</span>
                    </a>
                </div>

                <div class="ls-adm-tool-box">
                    <div class="ls-adm-tool-box__info">
                        <strong>Veritabanı Temizliği: İptal Kayıtları</strong>
                        <span>Mevcut <strong><?php echo esc_html( (string) $cancelled_count ); ?></strong> adet iptal edilmiş randevu kaydını kalıcı olarak temizler.</span>
                    </div>
                    <form method="post" onsubmit="return confirm('Tüm iptal edilmiş randevu kayıtları kalıcı olarak silinecek. Devam etmek istiyor musunuz?');">
                        <?php wp_nonce_field( 'ls_cleanup_cancelled_bookings', 'ls_cleanup_nonce' ); ?>
                        <button type="submit" name="ls_cleanup_cancelled_action" value="1" class="ls-adm-btn ls-adm-btn--danger">
                            İptal Edilen Randevuları Temizle
                        </button>
                    </form>
                </div>
            </section>
        </div>

        <!-- Recent Bookings Snapshot -->
        <section class="ls-adm-card">
            <div class="ls-adm-card__head">
                <div>
                    <h2>Son Rezervasyon Hareketleri</h2>
                    <p>Sisteme kaydedilen en güncel 5 PT ve saha kiralama işlemi.</p>
                </div>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=legendary-rezervasyonlar' ) ); ?>" class="ls-adm-btn ls-adm-btn--outline">
                    Tüm Rezervasyonları Yönet &rarr;
                </a>
            </div>

            <div class="ls-adm-table-wrap">
                <table class="ls-adm-table">
                    <thead>
                        <tr>
                            <th>#ID</th>
                            <th>Üye</th>
                            <th>Tür</th>
                            <th>Salon / PT Paketi</th>
                            <th>Tarih &amp; Saat</th>
                            <th>Durum</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( empty( $recent_bookings ) ) : ?>
                            <tr>
                                <td colspan="6" class="ls-adm-empty">Henüz kayıtlı rezervasyon bulunmuyor.</td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ( $recent_bookings as $b ) : ?>
                                <?php
                                $is_guest = ( 0 === (int) $b->user_id );
                                if ( $is_guest ) {
                                    $u_name = trim( (string) ( $b->guest_name ?? '' ) ) ?: 'Misafir Ziyaretçi';
                                } else {
                                    $u      = get_userdata( (int) $b->user_id );
                                    $u_name = $u instanceof WP_User ? $u->display_name : 'Üye #' . (int) $b->user_id;
                                }
                                $target = $b->target_id ? html_entity_decode( get_the_title( (int) $b->target_id ), ENT_QUOTES, 'UTF-8' ) : 'Genel PT Seansı';
                                $is_c   = ls_is_booking_cancelled( $b->status );
                                ?>
                                <tr>
                                    <td><strong>#<?php echo esc_html( (string) (int) $b->id ); ?></strong></td>
                                    <td>
                                        <?php echo esc_html( $u_name ); ?>
                                        <?php if ( $is_guest ) : ?>
                                            <span class="ls-adm-badge ls-adm-badge--muted">Misafir</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="ls-adm-badge <?php echo 'pt' === $b->booking_type ? 'ls-adm-badge--violet' : 'ls-adm-badge--forest'; ?>">
                                            <?php echo esc_html( 'pt' === $b->booking_type ? 'PT' : 'Salon' ); ?>
                                        </span>
                                    </td>
                                    <td><?php echo esc_html( $target ? $target : '-' ); ?></td>
                                    <td><?php echo esc_html( $b->booking_date . ' • ' . $b->time_slot ); ?></td>
                                    <td>
                                        <span class="ls-adm-badge <?php echo $is_c ? 'ls-adm-badge--danger' : 'ls-adm-badge--success'; ?>">
                                            <?php echo esc_html( $is_c ? 'İptal Edildi' : 'Onaylandı' ); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
    <?php
}

/* ==========================================================================
   6. PAGE 2: REZERVASYONLAR (`legendary-rezervasyonlar`)
   ========================================================================== */

function ls_render_admin_bookings_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    global $wpdb;
    $table      = $wpdb->prefix . 'ls_bookings';
    $has_table  = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table );
    $notice_msg = '';
    $notice_type = 'success';

    // 1. Handle Manual Booking Insertion.
    if ( isset( $_POST['ls_manual_booking_submit'] ) && $has_table ) {
        check_admin_referer( 'ls_admin_add_booking', 'ls_admin_booking_nonce' );

        $user_id      = isset( $_POST['booking_user_id'] ) ? absint( $_POST['booking_user_id'] ) : 0;
        $booking_type = isset( $_POST['booking_type'] ) ? sanitize_key( wp_unslash( $_POST['booking_type'] ) ) : 'salon';
        $target_id    = isset( $_POST['booking_target_id'] ) ? absint( $_POST['booking_target_id'] ) : 0;
        $trainer_id   = isset( $_POST['booking_trainer_id'] ) ? absint( $_POST['booking_trainer_id'] ) : 0;
        $booking_date = isset( $_POST['booking_date'] ) ? sanitize_text_field( wp_unslash( $_POST['booking_date'] ) ) : current_time( 'Y-m-d' );
        $time_slot    = isset( $_POST['booking_time_slot'] ) ? sanitize_text_field( wp_unslash( $_POST['booking_time_slot'] ) ) : '18:00 - 19:00';

        if ( ! in_array( $booking_type, array( 'pt', 'salon' ), true ) ) {
            $booking_type = 'salon';
        }

        if ( function_exists( 'ls_insert_booking' ) ) {
            $res = ls_insert_booking(
                array(
                    'user_id'      => $user_id,
                    'booking_type' => $booking_type,
                    'target_id'    => $target_id,
                    'trainer_id'   => $trainer_id,
                    'booking_date' => $booking_date,
                    'time_slot'    => $time_slot,
                    'status'       => 'onaylandi',
                )
            );
            if ( is_wp_error( $res ) ) {
                $notice_msg  = $res->get_error_message();
                $notice_type = 'error';
            } else {
                $notice_msg  = sprintf( 'Yeni manuel randevu (#%d) başarıyla oluşturuldu ve onaylandı.', (int) $res );
                $notice_type = 'success';
            }
        }
    }

    // 2. Handle Row Status Update / Delete.
    if ( isset( $_POST['ls_booking_row_action'] ) && $has_table ) {
        check_admin_referer( 'ls_admin_booking_row_action', 'ls_booking_row_nonce' );

        $booking_id = isset( $_POST['booking_id'] ) ? absint( $_POST['booking_id'] ) : 0;
        $action     = sanitize_key( wp_unslash( $_POST['ls_booking_row_action'] ) );

        if ( $booking_id > 0 ) {
            if ( 'confirm' === $action ) {
                $wpdb->update( $table, array( 'status' => 'onaylandi' ), array( 'id' => $booking_id ), array( '%s' ), array( '%d' ) );
                $notice_msg = sprintf( '#%d numaralı randevu onaylandı.', $booking_id );
            } elseif ( 'cancel' === $action ) {
                $wpdb->update( $table, array( 'status' => 'iptal_edildi' ), array( 'id' => $booking_id ), array( '%s' ), array( '%d' ) );
                $notice_msg = sprintf( '#%d numaralı randevu iptal edildi.', $booking_id );
            } elseif ( 'delete' === $action ) {
                $wpdb->delete( $table, array( 'id' => $booking_id ), array( '%d' ) );
                $notice_msg = sprintf( '#%d numaralı randevu kalıcı olarak silindi.', $booking_id );
            }
        }
    }

    $search_query  = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
    $filter_status = isset( $_GET['durum'] ) ? sanitize_key( wp_unslash( $_GET['durum'] ) ) : 'all';

    $all_bookings = $has_table ? $wpdb->get_results( "SELECT * FROM {$table} ORDER BY booking_date DESC, id DESC LIMIT 300" ) : array();
    if ( ! is_array( $all_bookings ) ) {
        $all_bookings = array();
    }

    // Prepare dropdown datasets for manual booking form.
    $users      = get_users( array( 'orderby' => 'display_name', 'order' => 'ASC', 'number' => 250 ) );
    $salons     = get_posts( array( 'post_type' => 'salon', 'posts_per_page' => -1, 'post_status' => 'publish', 'orderby' => 'title', 'order' => 'ASC' ) );
    $pt_pakets  = get_posts( array( 'post_type' => 'pt_paket', 'posts_per_page' => -1, 'post_status' => 'publish', 'orderby' => 'title', 'order' => 'ASC' ) );
    $trainers   = get_posts( array( 'post_type' => 'antrenor', 'posts_per_page' => -1, 'post_status' => 'publish', 'orderby' => 'title', 'order' => 'ASC' ) );
    $time_slots = function_exists( 'ls_get_daily_time_slots' ) ? ls_get_daily_time_slots() : array( '09:00 - 10:00', '18:00 - 19:00', '19:00 - 20:00' );

    $csv_url = wp_nonce_url(
        admin_url( 'admin.php?page=legendary-rezervasyonlar&ls_export_csv=bookings' ),
        'ls_export_bookings_csv'
    );

    $actions_html = sprintf(
        '<a href="%s" class="ls-adm-btn ls-adm-btn--violet">CSV (Excel) Olarak Dışa Aktar ↓</a>',
        esc_url( $csv_url )
    );
    ?>
    <div class="wrap ls-adm-wrap">
        <?php
        ls_render_admin_header(
            'Rezervasyonlar',
            'Tüm PT randevularını ve saatlik saha kiralamalarını yönetin, telefon/banko kayıtlarını ekleyin ve Excel uyumlu dışa aktarın.',
            'legendary-rezervasyonlar',
            $actions_html
        );
        ls_render_admin_notice( $notice_msg, $notice_type );
        ?>

        <!-- Collapsible Manual Booking Form -->
        <details class="ls-adm-collapsible"<?php echo ( 'error' === $notice_type ) ? ' open' : ''; ?>>
            <summary class="ls-adm-collapsible__summary">
                <span>+ Yeni Manuel Randevu Ekle (Telefon / Banko Kaydı)</span>
                <span class="ls-adm-collapsible__hint">Aç / Kapat</span>
            </summary>
            <form method="post" class="ls-adm-form-panel">
                <?php wp_nonce_field( 'ls_admin_add_booking', 'ls_admin_booking_nonce' ); ?>
                <div class="ls-adm-form-grid">
                    <div class="ls-adm-field">
                        <label for="ls_manual_user">Üye / Müşteri Seçin</label>
                        <select id="ls_manual_user" name="booking_user_id" required>
                            <?php foreach ( $users as $u ) : ?>
                                <option value="<?php echo esc_attr( (string) $u->ID ); ?>">
                                    <?php echo esc_html( $u->display_name . ' (' . $u->user_email . ')' ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="ls-adm-field">
                        <label for="ls_manual_type">Rezervasyon Türü</label>
                        <select id="ls_manual_type" name="booking_type">
                            <option value="salon">Salon / Saha Kiralama (salon)</option>
                            <option value="pt">Personal Training (pt)</option>
                        </select>
                    </div>

                    <div class="ls-adm-field">
                        <label for="ls_manual_target">Hedef Salon veya PT Paketi</label>
                        <select id="ls_manual_target" name="booking_target_id" required>
                            <optgroup label="Salonlar ve Sahalar">
                                <?php foreach ( $salons as $s ) : ?>
                                    <option value="<?php echo esc_attr( (string) $s->ID ); ?>">
                                        <?php echo esc_html( '[Salon] ' . html_entity_decode( (string) $s->post_title, ENT_QUOTES, 'UTF-8' ) ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                            <optgroup label="PT Paketleri">
                                <?php foreach ( $pt_pakets as $p ) : ?>
                                    <option value="<?php echo esc_attr( (string) $p->ID ); ?>">
                                        <?php echo esc_html( '[PT] ' . html_entity_decode( (string) $p->post_title, ENT_QUOTES, 'UTF-8' ) ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        </select>
                    </div>

                    <div class="ls-adm-field">
                        <label for="ls_manual_trainer">Görevli Antrenör</label>
                        <select id="ls_manual_trainer" name="booking_trainer_id">
                            <option value="0">Antrenör Yok (Bireysel Kiralama)</option>
                            <?php foreach ( $trainers as $tr ) : ?>
                                <option value="<?php echo esc_attr( (string) $tr->ID ); ?>">
                                    <?php echo esc_html( html_entity_decode( (string) $tr->post_title, ENT_QUOTES, 'UTF-8' ) ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="ls-adm-field">
                        <label for="ls_manual_date">Randevu Tarihi</label>
                        <input type="date" id="ls_manual_date" name="booking_date" value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" required>
                    </div>

                    <div class="ls-adm-field">
                        <label for="ls_manual_slot">Saat Dilimi</label>
                        <select id="ls_manual_slot" name="booking_time_slot" required>
                            <?php foreach ( $time_slots as $slot ) : ?>
                                <option value="<?php echo esc_attr( $slot ); ?>" <?php selected( $slot, '19:00 - 20:00' ); ?>>
                                    <?php echo esc_html( $slot ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="ls-adm-form-footer">
                    <span class="ls-adm-help">Çakışan saha veya antrenör saatleri otomatik olarak kontrol edilir.</span>
                    <button type="submit" name="ls_manual_booking_submit" value="1" class="ls-adm-btn ls-adm-btn--violet">
                        Manuel Randevuyu Kaydet
                    </button>
                </div>
            </form>
        </details>

        <!-- Search & Filter Bar -->
        <section class="ls-adm-card">
            <div class="ls-adm-toolbar">
                <form method="get" class="ls-adm-search-form">
                    <input type="hidden" name="page" value="legendary-rezervasyonlar">
                    <input
                        type="search"
                        name="s"
                        id="ls-bookings-live-search"
                        class="ls-adm-search-input js-ls-live-search"
                        data-target-table="#ls-bookings-table"
                        value="<?php echo esc_attr( $search_query ); ?>"
                        placeholder="Üye adı, e-posta, salon veya PT paketi ile canlı ara..."
                        aria-label="Rezervasyonlarda Ara"
                    >
                    <button type="submit" class="ls-adm-btn ls-adm-btn--forest">Ara</button>
                </form>

                <div class="ls-adm-filter-pills">
                    <?php
                    $pills = array(
                        'all'      => 'Tümü',
                        'onayli'   => 'Onaylı',
                        'iptal'    => 'İptal',
                        'pt'       => 'PT',
                        'salon'    => 'Salon',
                    );
                    foreach ( $pills as $p_key => $p_label ) :
                        $p_url = add_query_arg(
                            array(
                                'page'  => 'legendary-rezervasyonlar',
                                'durum' => $p_key,
                                's'     => $search_query,
                            ),
                            admin_url( 'admin.php' )
                        );
                        ?>
                        <a href="<?php echo esc_url( $p_url ); ?>" class="ls-adm-pill<?php echo ( $filter_status === $p_key ) ? ' is-active' : ''; ?>">
                            <?php echo esc_html( $p_label ); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="ls-adm-table-wrap">
                <table class="ls-adm-table" id="ls-bookings-table">
                    <thead>
                        <tr>
                            <th>#ID</th>
                            <th>Üye &amp; E-posta</th>
                            <th>Tür</th>
                            <th>Salon / PT Paketi</th>
                            <th>Antrenör</th>
                            <th>Tarih &amp; Saat</th>
                            <th>Durum</th>
                            <th>İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $rendered_rows = 0;
                        $search_lower  = function_exists( 'mb_strtolower' ) ? mb_strtolower( $search_query, 'UTF-8' ) : strtolower( $search_query );

                        foreach ( $all_bookings as $b ) :
                            $is_guest = ( 0 === (int) $b->user_id );
                            if ( $is_guest ) {
                                $u_name  = trim( (string) ( $b->guest_name ?? '' ) ) ?: 'Misafir Ziyaretçi';
                                $u_email = trim( (string) ( $b->guest_email ?? '' ) );
                                $u_phone = trim( (string) ( $b->guest_phone ?? '' ) );
                            } else {
                                $u       = get_userdata( (int) $b->user_id );
                                $u_name  = $u instanceof WP_User ? $u->display_name : 'Üye #' . (int) $b->user_id;
                                $u_email = $u instanceof WP_User ? $u->user_email : '';
                                $u_phone = '';
                            }
                            $target_title  = $b->target_id ? html_entity_decode( get_the_title( (int) $b->target_id ), ENT_QUOTES, 'UTF-8' ) : 'Genel PT Seansı';
                            $trainer_title = $b->trainer_id ? html_entity_decode( get_the_title( (int) $b->trainer_id ), ENT_QUOTES, 'UTF-8' ) : '—';
                            $is_cancelled  = ls_is_booking_cancelled( $b->status );

                            if ( 'onayli' === $filter_status && $is_cancelled ) {
                                continue;
                            }
                            if ( 'iptal' === $filter_status && ! $is_cancelled ) {
                                continue;
                            }
                            if ( 'pt' === $filter_status && 'pt' !== $b->booking_type ) {
                                continue;
                            }
                            if ( 'salon' === $filter_status && 'salon' !== $b->booking_type ) {
                                continue;
                            }

                            $haystack = $u_name . ' ' . $u_email . ' ' . $u_phone . ( $is_guest ? ' misafir' : '' ) . ' ' . $target_title . ' ' . $trainer_title . ' ' . $b->booking_date . ' ' . $b->time_slot;
                            $hay_low  = function_exists( 'mb_strtolower' ) ? mb_strtolower( $haystack, 'UTF-8' ) : strtolower( $haystack );

                            if ( '' !== $search_lower && false === strpos( $hay_low, $search_lower ) ) {
                                continue;
                            }

                            $rendered_rows++;
                            ?>
                            <tr data-search="<?php echo esc_attr( $hay_low ); ?>">
                                <td><strong>#<?php echo esc_html( (string) (int) $b->id ); ?></strong></td>
                                <td>
                                    <div class="ls-adm-cell-stack">
                                        <strong>
                                            <?php echo esc_html( $u_name ); ?>
                                            <?php if ( $is_guest ) : ?>
                                                <span class="ls-adm-badge ls-adm-badge--muted">Misafir</span>
                                            <?php endif; ?>
                                        </strong>
                                        <span>
                                            <?php
                                            echo esc_html( $u_email );
                                            if ( '' !== $u_phone ) {
                                                echo esc_html( ( '' !== $u_email ? ' • ' : '' ) . $u_phone );
                                            }
                                            ?>
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <span class="ls-adm-badge <?php echo 'pt' === $b->booking_type ? 'ls-adm-badge--violet' : 'ls-adm-badge--forest'; ?>">
                                        <?php echo esc_html( 'pt' === $b->booking_type ? 'PT Seansı' : 'Salon / Saha' ); ?>
                                    </span>
                                </td>
                                <td><strong><?php echo esc_html( $target_title ? $target_title : '-' ); ?></strong></td>
                                <td><?php echo esc_html( $trainer_title ? $trainer_title : '—' ); ?></td>
                                <td>
                                    <div class="ls-adm-cell-stack">
                                        <strong><?php echo esc_html( (string) $b->booking_date ); ?></strong>
                                        <span><?php echo esc_html( (string) $b->time_slot ); ?></span>
                                    </div>
                                </td>
                                <td>
                                    <span class="ls-adm-badge <?php echo $is_cancelled ? 'ls-adm-badge--danger' : 'ls-adm-badge--success'; ?>">
                                        <?php echo esc_html( $is_cancelled ? 'İptal Edildi' : 'Onaylandı' ); ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="post" class="ls-adm-row-actions">
                                        <?php wp_nonce_field( 'ls_admin_booking_row_action', 'ls_booking_row_nonce' ); ?>
                                        <input type="hidden" name="booking_id" value="<?php echo esc_attr( (string) (int) $b->id ); ?>">
                                        <?php if ( $is_cancelled ) : ?>
                                            <button type="submit" name="ls_booking_row_action" value="confirm" class="ls-adm-btn ls-adm-btn--sm ls-adm-btn--success">
                                                Onayla
                                            </button>
                                        <?php else : ?>
                                            <button type="submit" name="ls_booking_row_action" value="cancel" class="ls-adm-btn ls-adm-btn--sm ls-adm-btn--outline">
                                                İptal Et
                                            </button>
                                        <?php endif; ?>
                                        <button
                                            type="submit"
                                            name="ls_booking_row_action"
                                            value="delete"
                                            class="ls-adm-btn ls-adm-btn--sm ls-adm-btn--danger"
                                            onclick="return confirm('Bu rezervasyon kaydı kalıcı olarak silinecek. Emin misiniz?');"
                                        >
                                            Sil
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if ( 0 === $rendered_rows ) : ?>
                            <tr>
                                <td colspan="8" class="ls-adm-empty">Filtre veya arama kriterlerinize uygun rezervasyon bulunamadı.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
    <?php
}

/* ==========================================================================
   7. PAGE 3: ÜYELİKLER & ÜYELER (`legendary-uyelikler`)
   ========================================================================== */

function ls_render_admin_memberships_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    global $wpdb;
    $table       = $wpdb->prefix . 'ls_memberships';
    $has_table   = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table );
    $plans_cfg   = ls_get_membership_plans_config();
    $branches    = function_exists( 'ls_get_sport_branches' ) ? ls_get_sport_branches() : array();
    $notice_msg  = '';
    $notice_type = 'success';

    // 1. Handle Quick Plan Assignment (+ Üyeye Plan Ata).
    if ( isset( $_POST['ls_assign_plan_submit'] ) && $has_table ) {
        check_admin_referer( 'ls_admin_assign_membership', 'ls_assign_membership_nonce' );

        $user_id         = isset( $_POST['member_user_id'] ) ? absint( $_POST['member_user_id'] ) : 0;
        $sport_branch    = isset( $_POST['member_sport_branch'] ) ? sanitize_text_field( wp_unslash( $_POST['member_sport_branch'] ) ) : 'Tüm Spor Branşları (8 Branş VIP)';
        $plan_key        = isset( $_POST['member_plan_key'] ) ? sanitize_key( wp_unslash( $_POST['member_plan_key'] ) ) : 'pro';
        $duration_months = isset( $_POST['member_duration_months'] ) ? max( 1, absint( $_POST['member_duration_months'] ) ) : 1;
        $custom_price    = isset( $_POST['member_custom_price'] ) && '' !== trim( (string) wp_unslash( $_POST['member_custom_price'] ) )
            ? (float) wp_unslash( $_POST['member_custom_price'] )
            : 0.0;

        $selected_plan = $plans_cfg[ $plan_key ] ?? reset( $plans_cfg );
        $pricing       = ls_calculate_membership_plan_price( $selected_plan, $duration_months );
        $final_price   = $custom_price > 0 ? $custom_price : (float) $pricing['total'];
        $period_label  = 12 === $duration_months ? 'Yıllık' : ( 3 === $duration_months ? '3 Aylık' : ( 1 === $duration_months ? 'Aylık' : $duration_months . ' Aylık' ) );
        $plan_title    = $selected_plan['name'] . ' (' . $period_label . ')';

        if ( $user_id > 0 ) {
            // Deactivate any previously active membership for this user.
            $wpdb->update(
                $table,
                array( 'status' => 'pasif' ),
                array( 'user_id' => $user_id, 'status' => 'aktif' ),
                array( '%s' ),
                array( '%d', '%s' )
            );

            $start_date = current_time( 'Y-m-d' );
            $end_date   = gmdate( 'Y-m-d', strtotime( '+' . $duration_months . ' months', strtotime( $start_date ) ) );
            $qr_token   = ls_generate_admin_qr_token();

            $inserted = $wpdb->insert(
                $table,
                array(
                    'user_id'         => $user_id,
                    'sport_branch'    => $sport_branch,
                    'plan_name'       => $plan_title,
                    'duration_months' => $duration_months,
                    'price'           => $final_price,
                    'status'          => 'aktif',
                    'qr_code_token'   => $qr_token,
                    'start_date'      => $start_date,
                    'end_date'        => $end_date,
                ),
                array( '%d', '%s', '%s', '%d', '%f', '%s', '%s', '%s', '%s' )
            );

            if ( $inserted ) {
                $notice_msg = sprintf( 'Üyeye %s planı atandı ve Dijital QR Kodu (%s) oluşturuldu.', $plan_title, $qr_token );
            } else {
                $notice_msg  = 'Üyelik kaydı eklenirken bir veritabanı hatası oluştu.';
                $notice_type = 'error';
            }
        }
    }

    // 2. Handle Inline Plan Switch, Active/Passive Toggle, or Delete.
    if ( isset( $_POST['ls_membership_row_action'] ) && $has_table ) {
        check_admin_referer( 'ls_admin_membership_row', 'ls_membership_row_nonce' );

        $mem_id = isset( $_POST['membership_id'] ) ? absint( $_POST['membership_id'] ) : 0;
        $action = sanitize_key( wp_unslash( $_POST['ls_membership_row_action'] ) );

        if ( $mem_id > 0 ) {
            $existing = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d LIMIT 1", $mem_id ) );
            if ( $existing ) {
                if ( 'switch_plan' === $action ) {
                    $new_key  = isset( $_POST['new_plan_key'] ) ? sanitize_key( wp_unslash( $_POST['new_plan_key'] ) ) : 'pro';
                    $new_plan = $plans_cfg[ $new_key ] ?? reset( $plans_cfg );
                    $dur      = max( 1, (int) $existing->duration_months );
                    $calc     = ls_calculate_membership_plan_price( $new_plan, $dur );
                    $p_lbl    = 12 === $dur ? 'Yıllık' : ( 3 === $dur ? '3 Aylık' : ( 1 === $dur ? 'Aylık' : $dur . ' Aylık' ) );
                    $new_name = $new_plan['name'] . ' (' . $p_lbl . ')';

                    $wpdb->update(
                        $table,
                        array(
                            'plan_name' => $new_name,
                            'price'     => (float) $calc['total'],
                        ),
                        array( 'id' => $mem_id ),
                        array( '%s', '%f' ),
                        array( '%d' )
                    );
                    $notice_msg = sprintf( '#%d numaralı üyelik planı "%s" olarak güncellendi.', $mem_id, $new_name );
                } elseif ( 'toggle_status' === $action ) {
                    $new_status = ( 'aktif' === (string) $existing->status ) ? 'pasif' : 'aktif';
                    if ( 'aktif' === $new_status ) {
                        $wpdb->update(
                            $table,
                            array( 'status' => 'pasif' ),
                            array( 'user_id' => (int) $existing->user_id, 'status' => 'aktif' ),
                            array( '%s' ),
                            array( '%d', '%s' )
                        );
                    }
                    $wpdb->update(
                        $table,
                        array( 'status' => $new_status ),
                        array( 'id' => $mem_id ),
                        array( '%s' ),
                        array( '%d' )
                    );
                    $notice_msg = sprintf( '#%d numaralı üyelik durumu "%s" olarak değiştirildi.', $mem_id, 'aktif' === $new_status ? 'Aktif' : 'Pasif' );
                } elseif ( 'delete' === $action ) {
                    $wpdb->delete( $table, array( 'id' => $mem_id ), array( '%d' ) );
                    $notice_msg = sprintf( '#%d numaralı üyelik kaydı silindi.', $mem_id );
                }
            }
        }
    }

    $rows = $has_table ? $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id DESC LIMIT 300" ) : array();
    if ( ! is_array( $rows ) ) {
        $rows = array();
    }

    $users   = get_users( array( 'orderby' => 'display_name', 'order' => 'ASC', 'number' => 250 ) );
    $csv_url = wp_nonce_url(
        admin_url( 'admin.php?page=legendary-uyelikler&ls_export_csv=memberships' ),
        'ls_export_memberships_csv'
    );

    $actions_html = sprintf(
        '<a href="%s" class="ls-adm-btn ls-adm-btn--violet">Üyeleri CSV Dışa Aktar ↓</a>',
        esc_url( $csv_url )
    );
    ?>
    <div class="wrap ls-adm-wrap">
        <?php
        ls_render_admin_header(
            'Üyelikler & Üyeler',
            'Üyelere tek tıkla plan atayın, otomatik QR kod üretin, abonelik durumlarını değiştirin ve üye listesini Excel formatında indirin.',
            'legendary-uyelikler',
            $actions_html
        );
        ls_render_admin_notice( $notice_msg, $notice_type );
        ?>

        <!-- Collapsible Quick Plan Assignment Form -->
        <details class="ls-adm-collapsible">
            <summary class="ls-adm-collapsible__summary">
                <span>+ Üyeye Plan Ata (Otomatik LS-2026-XXXX QR Kodlu)</span>
                <span class="ls-adm-collapsible__hint">Aç / Kapat</span>
            </summary>
            <form method="post" class="ls-adm-form-panel">
                <?php wp_nonce_field( 'ls_admin_assign_membership', 'ls_assign_membership_nonce' ); ?>
                <div class="ls-adm-form-grid">
                    <div class="ls-adm-field">
                        <label for="ls_assign_user">WordPress Üyesi Seçin</label>
                        <select id="ls_assign_user" name="member_user_id" required>
                            <?php foreach ( $users as $u ) : ?>
                                <option value="<?php echo esc_attr( (string) $u->ID ); ?>">
                                    <?php echo esc_html( $u->display_name . ' (' . $u->user_email . ')' ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="ls-adm-field">
                        <label for="ls_assign_branch">Spor Branşı</label>
                        <select id="ls_assign_branch" name="member_sport_branch">
                            <option value="Tüm Spor Branşları (8 Branş VIP)">Tüm Spor Branşları (8 Branş VIP)</option>
                            <?php foreach ( $branches as $b_label ) : ?>
                                <option value="<?php echo esc_attr( $b_label . ' Branş Üyeliği' ); ?>">
                                    <?php echo esc_html( $b_label . ' Branş Üyeliği' ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="ls-adm-field">
                        <label for="ls_assign_plan">Üyelik Planı</label>
                        <select id="ls_assign_plan" name="member_plan_key">
                            <?php foreach ( $plans_cfg as $p_key => $p_data ) : ?>
                                <option value="<?php echo esc_attr( $p_key ); ?>">
                                    <?php echo esc_html( $p_data['name'] . ' — ' . number_format( (int) $p_data['monthly_price'], 0, ',', '.' ) . ' ₺/Ay' ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="ls-adm-field">
                        <label for="ls_assign_duration">Üyelik Süresi (Ay)</label>
                        <select id="ls_assign_duration" name="member_duration_months">
                            <option value="1">1 Ay (Aylık)</option>
                            <option value="3" selected>3 Ay (İndirimli)</option>
                            <option value="6">6 Ay</option>
                            <option value="12">12 Ay (Yıllık İndirimli)</option>
                        </select>
                    </div>

                    <div class="ls-adm-field">
                        <label for="ls_assign_price">Özel Tutar (₺ — Boş bırakılırsa otomatik hesaplanır)</label>
                        <input type="number" id="ls_assign_price" name="member_custom_price" min="0" step="50" placeholder="Otomatik tarife tutarı">
                    </div>
                </div>

                <div class="ls-adm-form-footer">
                    <span class="ls-adm-help">Kaydedildiğinde üyeye benzersiz <code>LS-<?php echo esc_html( current_time( 'Y' ) ); ?>-XXXX</code> QR geçiş kodu tanımlanır.</span>
                    <button type="submit" name="ls_assign_plan_submit" value="1" class="ls-adm-btn ls-adm-btn--violet">
                        Üyelik Planını Ata &amp; Aktifleştir
                    </button>
                </div>
            </form>
        </details>

        <!-- Memberships Table -->
        <section class="ls-adm-card">
            <div class="ls-adm-toolbar">
                <input
                    type="search"
                    class="ls-adm-search-input js-ls-live-search"
                    data-target-table="#ls-memberships-table"
                    placeholder="Üye adı, e-posta, plan, branş veya QR kodu ile canlı filtrele..."
                    aria-label="Üyeliklerde Ara"
                >
                <span class="ls-adm-badge ls-adm-badge--forest"><?php echo esc_html( count( $rows ) . ' Üyelik Kaydı' ); ?></span>
            </div>

            <div class="ls-adm-table-wrap">
                <table class="ls-adm-table" id="ls-memberships-table">
                    <thead>
                        <tr>
                            <th>#ID</th>
                            <th>Üye Bilgisi</th>
                            <th>Plan &amp; Branş</th>
                            <th>Süre / Tutar</th>
                            <th>Geçerlilik</th>
                            <th>QR Kod</th>
                            <th>Durum</th>
                            <th>Hızlı Plan Değiştir &amp; İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( empty( $rows ) ) : ?>
                            <tr>
                                <td colspan="8" class="ls-adm-empty">Henüz üyelik kaydı bulunmuyor. Yukarıdan hızlıca yeni plan atayabilirsiniz.</td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ( $rows as $row ) : ?>
                                <?php
                                $u         = get_userdata( (int) $row->user_id );
                                $u_name    = $u instanceof WP_User ? $u->display_name : 'Üye #' . (int) $row->user_id;
                                $u_email   = $u instanceof WP_User ? $u->user_email : '';
                                $is_active = ( 'aktif' === (string) $row->status );
                                $search_h  = $u_name . ' ' . $u_email . ' ' . $row->plan_name . ' ' . $row->sport_branch . ' ' . $row->qr_code_token;
                                $search_l  = function_exists( 'mb_strtolower' ) ? mb_strtolower( $search_h, 'UTF-8' ) : strtolower( $search_h );
                                ?>
                                <tr data-search="<?php echo esc_attr( $search_l ); ?>">
                                    <td><strong>#<?php echo esc_html( (string) (int) $row->id ); ?></strong></td>
                                    <td>
                                        <div class="ls-adm-cell-stack">
                                            <strong><?php echo esc_html( $u_name ); ?></strong>
                                            <span><?php echo esc_html( $u_email ); ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="ls-adm-cell-stack">
                                            <strong><?php echo esc_html( (string) $row->plan_name ); ?></strong>
                                            <span><?php echo esc_html( (string) $row->sport_branch ); ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="ls-adm-cell-stack">
                                            <strong><?php echo esc_html( number_format( (float) $row->price, 0, ',', '.' ) . ' ₺' ); ?></strong>
                                            <span><?php echo esc_html( (int) $row->duration_months . ' Ay' ); ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="ls-adm-cell-stack">
                                            <span><?php echo esc_html( (string) $row->start_date ); ?></span>
                                            <span>&rarr; <?php echo esc_html( (string) $row->end_date ); ?></span>
                                        </div>
                                    </td>
                                    <td><code class="ls-adm-code"><?php echo esc_html( (string) $row->qr_code_token ); ?></code></td>
                                    <td>
                                        <span class="ls-adm-badge <?php echo $is_active ? 'ls-adm-badge--success' : 'ls-adm-badge--muted'; ?>">
                                            <?php echo esc_html( $is_active ? 'Aktif' : 'Pasif' ); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="ls-adm-member-actions">
                                            <!-- Inline Plan Switcher -->
                                            <form method="post" class="ls-adm-inline-switcher">
                                                <?php wp_nonce_field( 'ls_admin_membership_row', 'ls_membership_row_nonce' ); ?>
                                                <input type="hidden" name="membership_id" value="<?php echo esc_attr( (string) (int) $row->id ); ?>">
                                                <select name="new_plan_key" aria-label="Yeni Plan Seç">
                                                    <?php foreach ( $plans_cfg as $p_key => $p_data ) : ?>
                                                        <option value="<?php echo esc_attr( $p_key ); ?>" <?php selected( false !== stripos( (string) $row->plan_name, $p_data['name'] ) ); ?>>
                                                            <?php echo esc_html( $p_data['name'] ); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" name="ls_membership_row_action" value="switch_plan" class="ls-adm-btn ls-adm-btn--sm ls-adm-btn--forest">
                                                    Değiştir
                                                </button>
                                            </form>

                                            <!-- Toggle Active/Passive + Delete -->
                                            <form method="post" class="ls-adm-row-actions">
                                                <?php wp_nonce_field( 'ls_admin_membership_row', 'ls_membership_row_nonce' ); ?>
                                                <input type="hidden" name="membership_id" value="<?php echo esc_attr( (string) (int) $row->id ); ?>">
                                                <button type="submit" name="ls_membership_row_action" value="toggle_status" class="ls-adm-btn ls-adm-btn--sm <?php echo $is_active ? 'ls-adm-btn--outline' : 'ls-adm-btn--success'; ?>">
                                                    <?php echo esc_html( $is_active ? 'Pasif Yap' : 'Aktif Yap' ); ?>
                                                </button>
                                                <button
                                                    type="submit"
                                                    name="ls_membership_row_action"
                                                    value="delete"
                                                    class="ls-adm-btn ls-adm-btn--sm ls-adm-btn--danger"
                                                    onclick="return confirm('Bu üyelik kaydı kalıcı olarak silinecek. Emin misiniz?');"
                                                >
                                                    Sil
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
    <?php
}

/* ==========================================================================
   8. PAGE 4: GÖRÜNÜM & ÖZELLİKLER (`legendary-gorunum`)
   ========================================================================== */

function ls_render_admin_appearance_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $notice_msg = '';

    if ( isset( $_POST['ls_save_appearance_submit'] ) ) {
        check_admin_referer( 'ls_save_appearance_settings', 'ls_appearance_nonce' );

        $occ_input = isset( $_POST['occ'] ) && is_array( $_POST['occ'] ) ? wp_unslash( $_POST['occ'] ) : array();
        $feat_post = isset( $_POST['features'] ) && is_array( $_POST['features'] ) ? wp_unslash( $_POST['features'] ) : array();

        $new_settings = array(
            'announcement_enabled' => ! empty( $_POST['announcement_enabled'] ),
            'announcement_text'    => sanitize_text_field( wp_unslash( $_POST['announcement_text'] ?? '' ) ),
            'announcement_url'     => esc_url_raw( wp_unslash( $_POST['announcement_url'] ?? '' ) ),
            'hero_title'           => sanitize_text_field( wp_unslash( $_POST['hero_title'] ?? '' ) ),
            'hero_subtitle'        => sanitize_textarea_field( wp_unslash( $_POST['hero_subtitle'] ?? '' ) ),
            'hero_cta_text'        => sanitize_text_field( wp_unslash( $_POST['hero_cta_text'] ?? '' ) ),
            'occupancy_mode'       => ( isset( $_POST['occupancy_mode'] ) && 'manual' === $_POST['occupancy_mode'] ) ? 'manual' : 'auto',
            'occupancy_values'     => array(
                'fitness'   => max( 0, min( 100, (int) ( $occ_input['fitness'] ?? 58 ) ) ),
                'yuzme'     => max( 0, min( 100, (int) ( $occ_input['yuzme'] ?? 34 ) ) ),
                'basketbol' => max( 0, min( 100, (int) ( $occ_input['basketbol'] ?? 62 ) ) ),
                'futbol'    => max( 0, min( 100, (int) ( $occ_input['futbol'] ?? 76 ) ) ),
                'kafe'      => max( 0, min( 100, (int) ( $occ_input['kafe'] ?? 28 ) ) ),
            ),
            'features'             => array(
                'facility_map_3d'  => ! empty( $feat_post['facility_map_3d'] ),
                'court_studio_3d'  => ! empty( $feat_post['court_studio_3d'] ),
                'health_lab'       => ! empty( $feat_post['health_lab'] ),
                'smart_matcher'    => ! empty( $feat_post['smart_matcher'] ),
                'spotlight_search' => ! empty( $feat_post['spotlight_search'] ),
                'voice_reader'     => ! empty( $feat_post['voice_reader'] ),
            ),
        );

        update_option( 'ls_appearance_settings', $new_settings );
        $notice_msg = 'Görünüm, duyuru bandı, canlı yoğunluk ve özellik anahtarları başarıyla güncellendi ve ön yüze yansıtıldı.';
    }

    $cfg = ls_get_appearance_settings();

    $occ_zones = array(
        'fitness'   => 'Fitness & Gym',
        'yuzme'     => 'Yüzme Havuzu',
        'basketbol' => 'Kapalı Basketbol',
        'futbol'    => 'Açık Futbol',
        'kafe'      => 'Kafe',
    );

    $feature_defs = array(
        'facility_map_3d'  => array(
            'label' => '3D İnteraktif Tesis Haritası',
            'desc'  => 'Ana sayfadaki 2D/3D mimari kampüs modelini ve canlı kat geçişini gösterir.',
        ),
        'court_studio_3d'  => array(
            'label' => '3D Saha Stüdyosu (Detaylı İncele)',
            'desc'  => 'Salonlar sayfasında ve harita çekmecesinde "3D İncele" modal deneyimini açar.',
        ),
        'health_lab'       => array(
            'label' => 'Akıllı Kalori & Sağlık Laboratuvarı',
            'desc'  => 'Ana sayfadaki Mifflin-St Jeor kalori/BMI aracını ve menü kısayolunu kontrol eder.',
        ),
        'smart_matcher'    => array(
            'label' => 'Akıllı Program Önerici (Smart Matcher)',
            'desc'  => '3 adımlı etkileşimli branş ve antrenör eşleştirme testini gösterir.',
        ),
        'spotlight_search' => array(
            'label' => 'Spotlight Hızlı Arama (Ctrl+K)',
            'desc'  => 'Üst menüdeki Ctrl+K arama butonunu ve küresel Spotlight penceresini yönetir.',
        ),
        'voice_reader'     => array(
            'label' => 'Sesli Okuyucu (Üzerine Gelince Oku)',
            'desc'  => 'Erişilebilirlik araç çubuğundaki Türkçe TTS sesli okuma asistanını kontrol eder.',
        ),
    );
    ?>
    <div class="wrap ls-adm-wrap">
        <?php
        ls_render_admin_header(
            'Görünüm & Özellikler',
            'Acil duyuru bandı, ana sayfa hero metinleri, canlı tesis yoğunluğu değerleri ve site geneli interaktif özellik anahtarlarını yönetin.',
            'legendary-gorunum'
        );
        ls_render_admin_notice( $notice_msg, 'success' );
        ?>

        <form method="post" class="ls-adm-stack">
            <?php wp_nonce_field( 'ls_save_appearance_settings', 'ls_appearance_nonce' ); ?>

            <div class="ls-adm-grid-2">
                <!-- 1. Acil Duyuru Bandı -->
                <section class="ls-adm-card">
                    <div class="ls-adm-card__head">
                        <div>
                            <h2>1. Acil Duyuru Bandı (Üst Bilgi Şeridi)</h2>
                            <p>Aktifleştirildiğinde navigasyon menüsünün hemen üzerinde kapatılabilir lüks duyuru bandı yayınlanır.</p>
                        </div>
                        <label class="ls-adm-switch">
                            <input type="checkbox" name="announcement_enabled" value="1" <?php checked( $cfg['announcement_enabled'] ); ?>>
                            <span class="ls-adm-switch__slider"></span>
                            <span class="ls-adm-switch__text"><?php echo $cfg['announcement_enabled'] ? 'Aktif' : 'Pasif'; ?></span>
                        </label>
                    </div>

                    <div class="ls-adm-field">
                        <label for="ls_announcement_text">Duyuru Metni</label>
                        <input
                            type="text"
                            id="ls_announcement_text"
                            name="announcement_text"
                            value="<?php echo esc_attr( $cfg['announcement_text'] ); ?>"
                            placeholder="Örn: Yeni üyelere ilk bireysel PT seansı ücretsiz!"
                        >
                    </div>

                    <div class="ls-adm-field">
                        <label for="ls_announcement_url">İsteğe Bağlı Yönlendirme (CTA) URL</label>
                        <input
                            type="url"
                            id="ls_announcement_url"
                            name="announcement_url"
                            value="<?php echo esc_attr( $cfg['announcement_url'] ); ?>"
                            placeholder="https://... (Boş bırakılabilir)"
                        >
                    </div>
                </section>

                <!-- 2. Hero Bölümü Metin Yönetimi -->
                <section class="ls-adm-card">
                    <div class="ls-adm-card__head">
                        <div>
                            <h2>2. Hero Bölümü Metin Yönetimi</h2>
                            <p>Ana sayfa girişindeki başlık, alt açıklama ve birincil aksiyon butonunu canlı düzenleyin.</p>
                        </div>
                    </div>

                    <div class="ls-adm-field">
                        <label for="ls_hero_title">Hero Ana Başlık</label>
                        <input
                            type="text"
                            id="ls_hero_title"
                            name="hero_title"
                            value="<?php echo esc_attr( $cfg['hero_title'] ); ?>"
                            required
                        >
                        <span class="ls-adm-help">Virgül (,) sonrası bölüm Elektrik Moru vurgusuyla öne çıkarılır.</span>
                    </div>

                    <div class="ls-adm-field">
                        <label for="ls_hero_subtitle">Hero Alt Açıklama</label>
                        <textarea id="ls_hero_subtitle" name="hero_subtitle" rows="3" required><?php echo esc_textarea( $cfg['hero_subtitle'] ); ?></textarea>
                    </div>

                    <div class="ls-adm-field">
                        <label for="ls_hero_cta_text">Ana Buton Metni</label>
                        <input
                            type="text"
                            id="ls_hero_cta_text"
                            name="hero_cta_text"
                            value="<?php echo esc_attr( $cfg['hero_cta_text'] ); ?>"
                            required
                        >
                    </div>
                </section>
            </div>

            <!-- 3. Canlı Tesis Yoğunluğu Yönetimi -->
            <section class="ls-adm-card">
                <div class="ls-adm-card__head">
                    <div>
                        <h2>3. Canlı Tesis Yoğunluğu Yönetimi</h2>
                        <p>Ana sayfadaki "Canlı Tesis Yoğunluğu" şeridini saat bazlı otomatik hesaplamadan çıkarıp manuel kontrol edin.</p>
                    </div>

                    <div class="ls-adm-radio-pills" role="radiogroup" aria-label="Yoğunluk Modu">
                        <label class="ls-adm-radio-pill">
                            <input type="radio" name="occupancy_mode" value="auto" class="js-ls-occ-mode" <?php checked( 'auto', $cfg['occupancy_mode'] ); ?>>
                            <span>Otomatik (Saat Bazlı)</span>
                        </label>
                        <label class="ls-adm-radio-pill">
                            <input type="radio" name="occupancy_mode" value="manual" class="js-ls-occ-mode" <?php checked( 'manual', $cfg['occupancy_mode'] ); ?>>
                            <span>Manuel Kontrol</span>
                        </label>
                    </div>
                </div>

                <div class="ls-adm-sliders-grid<?php echo ( 'auto' === $cfg['occupancy_mode'] ) ? ' is-auto-mode' : ''; ?>" id="ls-occ-sliders-wrap">
                    <?php foreach ( $occ_zones as $z_key => $z_label ) : ?>
                        <?php $z_val = (int) ( $cfg['occupancy_values'][ $z_key ] ?? 50 ); ?>
                        <div class="ls-adm-slider-card">
                            <div class="ls-adm-slider-card__head">
                                <label for="ls_occ_<?php echo esc_attr( $z_key ); ?>"><strong><?php echo esc_html( $z_label ); ?></strong></label>
                                <span class="ls-adm-badge ls-adm-badge--violet js-ls-range-output" data-range-for="ls_occ_<?php echo esc_attr( $z_key ); ?>">
                                    %<?php echo esc_html( (string) $z_val ); ?>
                                </span>
                            </div>
                            <div class="ls-adm-slider-controls">
                                <input
                                    type="range"
                                    id="ls_occ_<?php echo esc_attr( $z_key ); ?>"
                                    class="ls-adm-range js-ls-occ-range"
                                    min="0"
                                    max="100"
                                    value="<?php echo esc_attr( (string) $z_val ); ?>"
                                    data-num-input="ls_occ_num_<?php echo esc_attr( $z_key ); ?>"
                                >
                                <input
                                    type="number"
                                    id="ls_occ_num_<?php echo esc_attr( $z_key ); ?>"
                                    name="occ[<?php echo esc_attr( $z_key ); ?>]"
                                    class="ls-adm-range-num js-ls-occ-num"
                                    min="0"
                                    max="100"
                                    value="<?php echo esc_attr( (string) $z_val ); ?>"
                                    data-range-input="ls_occ_<?php echo esc_attr( $z_key ); ?>"
                                >
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- 4. İnteraktif Özellik Anahtarları -->
            <section class="ls-adm-card">
                <div class="ls-adm-card__head">
                    <div>
                        <h2>4. İnteraktif Özellik Anahtarları (Site Geneli)</h2>
                        <p>İstediğiniz modülleri tek dokunuşla site genelinde aktif veya pasif duruma getirin.</p>
                    </div>
                </div>

                <div class="ls-adm-toggles-grid">
                    <?php foreach ( $feature_defs as $f_key => $f_meta ) : ?>
                        <?php $is_on = ! empty( $cfg['features'][ $f_key ] ); ?>
                        <label class="ls-adm-toggle-card">
                            <div class="ls-adm-toggle-card__info">
                                <strong><?php echo esc_html( $f_meta['label'] ); ?></strong>
                                <span><?php echo esc_html( $f_meta['desc'] ); ?></span>
                            </div>
                            <span class="ls-adm-switch">
                                <input type="checkbox" name="features[<?php echo esc_attr( $f_key ); ?>]" value="1" <?php checked( $is_on ); ?>>
                                <span class="ls-adm-switch__slider"></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </section>

            <div class="ls-adm-sticky-bar">
                <span>Tüm değişiklikler kaydedildiği anda ana sayfa, üst menü, salonlar ve erişilebilirlik araçlarına anında uygulanır.</span>
                <button type="submit" name="ls_save_appearance_submit" value="1" class="ls-adm-btn ls-adm-btn--violet ls-adm-btn--lg">
                    Görünüm &amp; Özellik Ayarlarını Kaydet
                </button>
            </div>
        </form>
    </div>
    <?php
}

/* ==========================================================================
   9. PAGE 5: ÜYELİK FİYATLARI (`legendary-fiyatlar`)
   ========================================================================== */

function ls_render_admin_pricing_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $notice_msg = '';

    if ( isset( $_POST['ls_save_pricing_submit'] ) ) {
        check_admin_referer( 'ls_save_membership_pricing', 'ls_pricing_nonce' );

        $posted_plans = isset( $_POST['plans'] ) && is_array( $_POST['plans'] ) ? wp_unslash( $_POST['plans'] ) : array();
        $current_cfg  = ls_get_membership_plans_config();
        $updated_cfg  = array();

        foreach ( $current_cfg as $key => $existing ) {
            $in = ( isset( $posted_plans[ $key ] ) && is_array( $posted_plans[ $key ] ) ) ? $posted_plans[ $key ] : array();

            $raw_features   = (string) ( $in['features'] ?? '' );
            $lines          = preg_split( '/\r\n|\r|\n/', $raw_features );
            $clean_features = array();
            if ( is_array( $lines ) ) {
                foreach ( $lines as $line ) {
                    $trimmed = trim( sanitize_text_field( $line ) );
                    if ( '' !== $trimmed ) {
                        $clean_features[] = $trimmed;
                    }
                }
            }
            if ( empty( $clean_features ) ) {
                $clean_features = $existing['features'];
            }

            $updated_cfg[ $key ] = array(
                'key'           => $key,
                'name'          => sanitize_text_field( (string) ( $in['name'] ?? $existing['name'] ) ) ?: $existing['name'],
                'description'   => sanitize_textarea_field( (string) ( $in['description'] ?? $existing['description'] ) ) ?: $existing['description'],
                'monthly_price' => max( 100, (int) ( $in['monthly_price'] ?? $existing['monthly_price'] ) ),
                'discount_3m'   => max( 0, min( 80, (int) ( $in['discount_3m'] ?? $existing['discount_3m'] ) ) ),
                'discount_12m'  => max( 0, min( 80, (int) ( $in['discount_12m'] ?? $existing['discount_12m'] ) ) ),
                'badge'         => sanitize_text_field( (string) ( $in['badge'] ?? $existing['badge'] ) ),
                'featured'      => ! empty( $existing['featured'] ),
                'features'      => $clean_features,
            );
        }

        update_option( 'ls_membership_plans_config', $updated_cfg );
        $notice_msg = 'Üyelik plan fiyatları, indirim oranları, rozetler ve özellik maddeleri güncellendi! Üyelik Planları sayfası ve ödeme tutarları artık canlı olarak yeni tarifeyi kullanıyor.';
    }

    $plans = ls_get_membership_plans_config();

    $actions_html = sprintf(
        '<a href="%s" target="_blank" rel="noopener noreferrer" class="ls-adm-btn ls-adm-btn--sand">Üyelik Planlarını Canlı Gör ↗</a>',
        esc_url( ls_get_page_url( 'uyelik-planlari' ) )
    );
    ?>
    <div class="wrap ls-adm-wrap">
        <?php
        ls_render_admin_header(
            'Üyelik Fiyatları',
            'Standart Üyelik, Pro Performans ve Legendary VIP planlarının aylık tarifelerini, 3 aylık / yıllık indirim oranlarını ve paket özelliklerini yönetin.',
            'legendary-fiyatlar',
            $actions_html
        );
        ls_render_admin_notice( $notice_msg, 'success' );
        ?>

        <form method="post" class="ls-adm-stack">
            <?php wp_nonce_field( 'ls_save_membership_pricing', 'ls_pricing_nonce' ); ?>

            <div class="ls-adm-pricing-grid">
                <?php foreach ( $plans as $key => $plan ) : ?>
                    <?php
                    $calc_3m  = ls_calculate_membership_plan_price( $plan, 3 );
                    $calc_12m = ls_calculate_membership_plan_price( $plan, 12 );
                    ?>
                    <section class="ls-adm-card ls-adm-plan-card<?php echo ! empty( $plan['featured'] ) ? ' is-featured' : ''; ?>" data-plan-card="<?php echo esc_attr( $key ); ?>">
                        <div class="ls-adm-card__head">
                            <div>
                                <span class="ls-adm-badge <?php echo ! empty( $plan['featured'] ) ? 'ls-adm-badge--violet' : 'ls-adm-badge--forest'; ?>">
                                    <?php echo esc_html( $plan['badge'] ?: 'Üyelik Paketi' ); ?>
                                </span>
                                <h2><?php echo esc_html( $plan['name'] ); ?></h2>
                            </div>
                        </div>

                        <div class="ls-adm-field">
                            <label for="ls_plan_name_<?php echo esc_attr( $key ); ?>">Plan Başlığı</label>
                            <input
                                type="text"
                                id="ls_plan_name_<?php echo esc_attr( $key ); ?>"
                                name="plans[<?php echo esc_attr( $key ); ?>][name]"
                                value="<?php echo esc_attr( $plan['name'] ); ?>"
                                required
                            >
                        </div>

                        <div class="ls-adm-field">
                            <label for="ls_plan_badge_<?php echo esc_attr( $key ); ?>">Öne Çıkan Rozet Metni</label>
                            <input
                                type="text"
                                id="ls_plan_badge_<?php echo esc_attr( $key ); ?>"
                                name="plans[<?php echo esc_attr( $key ); ?>][badge]"
                                value="<?php echo esc_attr( $plan['badge'] ); ?>"
                                placeholder="Örn: En Popüler"
                            >
                        </div>

                        <div class="ls-adm-field">
                            <label for="ls_plan_price_<?php echo esc_attr( $key ); ?>">Aylık Fiyat (₺)</label>
                            <input
                                type="number"
                                id="ls_plan_price_<?php echo esc_attr( $key ); ?>"
                                name="plans[<?php echo esc_attr( $key ); ?>][monthly_price]"
                                class="js-ls-plan-monthly"
                                min="100"
                                step="50"
                                value="<?php echo esc_attr( (string) (int) $plan['monthly_price'] ); ?>"
                                required
                            >
                        </div>

                        <div class="ls-adm-grid-2-tight">
                            <div class="ls-adm-field">
                                <label for="ls_plan_d3_<?php echo esc_attr( $key ); ?>">3 Aylık İndirim (%)</label>
                                <input
                                    type="number"
                                    id="ls_plan_d3_<?php echo esc_attr( $key ); ?>"
                                    name="plans[<?php echo esc_attr( $key ); ?>][discount_3m]"
                                    class="js-ls-plan-d3"
                                    min="0"
                                    max="80"
                                    value="<?php echo esc_attr( (string) (int) $plan['discount_3m'] ); ?>"
                                >
                            </div>

                            <div class="ls-adm-field">
                                <label for="ls_plan_d12_<?php echo esc_attr( $key ); ?>">Yıllık İndirim (%)</label>
                                <input
                                    type="number"
                                    id="ls_plan_d12_<?php echo esc_attr( $key ); ?>"
                                    name="plans[<?php echo esc_attr( $key ); ?>][discount_12m]"
                                    class="js-ls-plan-d12"
                                    min="0"
                                    max="80"
                                    value="<?php echo esc_attr( (string) (int) $plan['discount_12m'] ); ?>"
                                >
                            </div>
                        </div>

                        <!-- Live Calculated Billing Preview -->
                        <div class="ls-adm-price-preview">
                            <div>
                                <span>3 Aylık Toplam</span>
                                <strong class="js-ls-preview-3m"><?php echo esc_html( number_format( $calc_3m['total'], 0, ',', '.' ) . ' ₺' ); ?></strong>
                            </div>
                            <div>
                                <span>Yıllık (12 Ay) Toplam</span>
                                <strong class="js-ls-preview-12m"><?php echo esc_html( number_format( $calc_12m['total'], 0, ',', '.' ) . ' ₺' ); ?></strong>
                            </div>
                        </div>

                        <div class="ls-adm-field">
                            <label for="ls_plan_desc_<?php echo esc_attr( $key ); ?>">Kısa Plan Açıklaması</label>
                            <textarea
                                id="ls_plan_desc_<?php echo esc_attr( $key ); ?>"
                                name="plans[<?php echo esc_attr( $key ); ?>][description]"
                                rows="2"
                            ><?php echo esc_textarea( $plan['description'] ); ?></textarea>
                        </div>

                        <div class="ls-adm-field">
                            <label for="ls_plan_feat_<?php echo esc_attr( $key ); ?>">Plan Özellikleri (Her satıra bir özellik)</label>
                            <textarea
                                id="ls_plan_feat_<?php echo esc_attr( $key ); ?>"
                                name="plans[<?php echo esc_attr( $key ); ?>][features]"
                                rows="6"
                            ><?php echo esc_textarea( implode( "\n", $plan['features'] ) ); ?></textarea>
                        </div>
                    </section>
                <?php endforeach; ?>
            </div>

            <div class="ls-adm-sticky-bar">
                <span>Fiyat veya özellik düzenlemeleri <code>page-uyelik-planlari.php</code> kartlarını ve AJAX abonelik tutarlarını anında günceller.</span>
                <button type="submit" name="ls_save_pricing_submit" value="1" class="ls-adm-btn ls-adm-btn--violet ls-adm-btn--lg">
                    Tüm Üyelik Fiyatlarını Kaydet
                </button>
            </div>
        </form>
    </div>
    <?php
}

/* ==========================================================================
   10. PAGE 6: TESİS AYARLARI (`legendary-ayarlar`)
   ========================================================================== */

function ls_render_admin_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $notice_msg = '';

    if ( isset( $_POST['ls_save_club_settings_submit'] ) ) {
        check_admin_referer( 'ls_save_club_settings', 'ls_club_settings_nonce' );

        $new_club = array(
            'phone'               => sanitize_text_field( wp_unslash( $_POST['club_phone'] ?? '' ) ),
            'email'               => sanitize_email( wp_unslash( $_POST['club_email'] ?? '' ) ),
            'address'             => sanitize_textarea_field( wp_unslash( $_POST['club_address'] ?? '' ) ),
            'working_hours'       => sanitize_text_field( wp_unslash( $_POST['club_working_hours'] ?? '' ) ),
            'member_counter_base' => max( 0, absint( $_POST['club_member_counter_base'] ?? 1480 ) ),
        );

        update_option( 'ls_club_settings', $new_club );
        $notice_msg = 'Tesis iletişim bilgileri, çalışma saatleri ve canlı üye sayacı başlangıç değeri başarıyla kaydedildi.';
    }

    $club        = ls_get_club_settings();
    $user_counts = count_users();
    $live_total  = (int) $club['member_counter_base'] + (int) ( $user_counts['total_users'] ?? 0 );
    ?>
    <div class="wrap ls-adm-wrap">
        <?php
        ls_render_admin_header(
            'Tesis Ayarları',
            'Alt bilgi (footer) iletişim kanallarını, tesis çalışma saatlerini ve ana sayfa canlı üye sayacı başlangıç değerini düzenleyin.',
            'legendary-ayarlar'
        );
        ls_render_admin_notice( $notice_msg, 'success' );
        ?>

        <form method="post" class="ls-adm-stack">
            <?php wp_nonce_field( 'ls_save_club_settings', 'ls_club_settings_nonce' ); ?>

            <div class="ls-adm-grid-2">
                <section class="ls-adm-card">
                    <div class="ls-adm-card__head">
                        <div>
                            <h2>İletişim &amp; Adres Bilgileri</h2>
                            <p>Bu bilgiler tüm sayfaların alt bilgi (Footer) iletişim bölümünde canlı olarak gösterilir.</p>
                        </div>
                    </div>

                    <div class="ls-adm-field">
                        <label for="ls_club_phone">Tesis Telefon</label>
                        <input
                            type="text"
                            id="ls_club_phone"
                            name="club_phone"
                            value="<?php echo esc_attr( $club['phone'] ); ?>"
                            placeholder="+90 (212) 480 90 10"
                            required
                        >
                    </div>

                    <div class="ls-adm-field">
                        <label for="ls_club_email">Tesis E-posta</label>
                        <input
                            type="email"
                            id="ls_club_email"
                            name="club_email"
                            value="<?php echo esc_attr( $club['email'] ); ?>"
                            placeholder="iletisim@legendarysports.com.tr"
                            required
                        >
                    </div>

                    <div class="ls-adm-field">
                        <label for="ls_club_address">Tesis Adresi</label>
                        <textarea id="ls_club_address" name="club_address" rows="3" required><?php echo esc_textarea( $club['address'] ); ?></textarea>
                    </div>
                </section>

                <section class="ls-adm-card">
                    <div class="ls-adm-card__head">
                        <div>
                            <h2>Çalışma Saatleri &amp; Canlı Sayaç</h2>
                            <p>Kampüs çalışma saatlerini ve ana sayfa istatistik sayacının temel değerini yapılandırın.</p>
                        </div>
                    </div>

                    <div class="ls-adm-field">
                        <label for="ls_club_hours">Çalışma Saatleri</label>
                        <input
                            type="text"
                            id="ls_club_hours"
                            name="club_working_hours"
                            value="<?php echo esc_attr( $club['working_hours'] ); ?>"
                            placeholder="Hafta İçi: 06:00 - 23:00 | Hafta Sonu: 08:00 - 22:00"
                            required
                        >
                    </div>

                    <div class="ls-adm-field">
                        <label for="ls_club_counter">Canlı Üye Sayacı Başlangıç Değeri</label>
                        <input
                            type="number"
                            id="ls_club_counter"
                            name="club_member_counter_base"
                            min="0"
                            step="10"
                            value="<?php echo esc_attr( (string) (int) $club['member_counter_base'] ); ?>"
                            required
                        >
                        <span class="ls-adm-help">
                            Ana sayfadaki "Aktif Üye Sayısı" sayacına kayıtlı WordPress kullanıcı sayısı eklenir. Şu an ön yüzde görünen toplam: <strong><?php echo esc_html( number_format( $live_total, 0, ',', '.' ) ); ?>+</strong>
                        </span>
                    </div>
                </section>
            </div>

            <div class="ls-adm-sticky-bar">
                <span>Kaydedilen tesis ayarları <code>footer.php</code> ve <code>front-page.php</code> üzerinde anında güncellenir.</span>
                <button type="submit" name="ls_save_club_settings_submit" value="1" class="ls-adm-btn ls-adm-btn--violet ls-adm-btn--lg">
                    Tesis Ayarlarını Kaydet
                </button>
            </div>
        </form>
    </div>
    <?php
}

/**
 * Display subtle developer GitHub credit in WP-Admin footer on Legendary Yönetim pages.
 *
 * @param string $text Existing footer text.
 * @return string
 */
function ls_admin_panel_footer_credit( $text ) {
    $current_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
    if ( in_array( $current_page, ls_get_admin_panel_slugs(), true ) ) {
        return sprintf(
            'Legendary Sports Kontrol Merkezi &bull; Geliştirici: <a href="%s" target="_blank" rel="noopener noreferrer" style="color:#8B5CF6;font-weight:600;text-decoration:none;">github.com/suheyp-dot</a>',
            esc_url( 'https://github.com/suheyp-dot' )
        );
    }
    return $text;
}
add_filter( 'admin_footer_text', 'ls_admin_panel_footer_credit', 20 );
