<?php
/**
 * Smart Booking Reminder, Notification Center & Member Weekly Streak Endpoints
 * (`/inc/notifications.php`)
 *
 * - Exposes `wp_ajax_ls_get_upcoming_bookings` for the 2-hour pre-booking reminder engine
 * - Exposes `wp_ajax_ls_toggle_streak_day` for Member Weekly Streak persistence in user meta
 * - Exposes Spotlight Quick Search index data helper (`ls_get_spotlight_index`)
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;

/**
 * Retrieve upcoming active bookings for a given user with computed start timestamps.
 *
 * @param int $user_id WordPress User ID.
 * @return array
 */
function ls_get_upcoming_booking_reminders( $user_id ) {
    global $wpdb;

    $user_id = absint( $user_id );
    if ( ! $user_id ) {
        return array();
    }

    $table = $wpdb->prefix . 'ls_bookings';
    if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
        return array();
    }

    $today = current_time( 'Y-m-d' );
    $rows  = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM {$table} WHERE user_id = %d AND status NOT IN (%s, %s) AND booking_date >= %s ORDER BY booking_date ASC, time_slot ASC LIMIT 12",
            $user_id,
            'iptal',
            'iptal_edildi',
            $today
        )
    );

    if ( ! is_array( $rows ) ) {
        return array();
    }

    $now_ts    = current_time( 'timestamp' );
    $reminders = array();

    foreach ( $rows as $row ) {
        $slot_parts = explode( '-', (string) $row->time_slot );
        $start_hhmm = trim( $slot_parts[0] ?? '18:00' );
        $start_str  = $row->booking_date . ' ' . $start_hhmm . ':00';
        $start_ts   = strtotime( $start_str );
        $mins_until = $start_ts ? (int) round( ( $start_ts - $now_ts ) / 60 ) : 9999;

        $target_title  = $row->target_id ? html_entity_decode( get_the_title( (int) $row->target_id ), ENT_QUOTES, 'UTF-8' ) : 'Özel PT Seansı';
        $trainer_title = $row->trainer_id ? html_entity_decode( get_the_title( (int) $row->trainer_id ), ENT_QUOTES, 'UTF-8' ) : '';

        $reminders[] = array(
            'id'            => (int) $row->id,
            'booking_type'  => $row->booking_type,
            'type_label'    => 'pt' === $row->booking_type ? 'PT Seansı' : 'Saha Kiralama',
            'title'         => $target_title,
            'trainer'       => $trainer_title,
            'booking_date'  => $row->booking_date,
            'time_slot'     => $row->time_slot,
            'start_iso'     => $row->booking_date . 'T' . $start_hhmm . ':00',
            'minutes_until' => $mins_until,
        );
    }

    return $reminders;
}

/**
 * AJAX endpoint returning logged-in user's upcoming bookings for 2-hour reminder polling.
 */
function ls_ajax_get_upcoming_bookings() {
    check_ajax_referer( 'ls_booking_nonce', 'nonce' );

    if ( ! is_user_logged_in() ) {
        wp_send_json_error( array( 'message' => 'Oturum açık değil.' ), 401 );
    }

    $reminders = ls_get_upcoming_booking_reminders( get_current_user_id() );
    wp_send_json_success(
        array(
            'reminders' => $reminders,
            'serverNow' => current_time( 'Y-m-d H:i:s' ),
        )
    );
}
add_action( 'wp_ajax_ls_get_upcoming_bookings', 'ls_ajax_get_upcoming_bookings' );

/**
 * AJAX endpoint to record/toggle a completed workout day for Member Weekly Streak.
 */
function ls_ajax_toggle_streak_day() {
    check_ajax_referer( 'ls_booking_nonce', 'nonce' );

    if ( ! is_user_logged_in() ) {
        wp_send_json_error( array( 'message' => 'Lütfen üye girişi yapın.' ), 401 );
    }

    $user_id   = get_current_user_id();
    $day_index = isset( $_POST['day_index'] ) ? absint( $_POST['day_index'] ) : ( (int) current_time( 'N' ) - 1 );
    if ( $day_index > 6 ) {
        $day_index = 0;
    }

    $week_key = 'ls_streak_' . current_time( 'o_W' );
    $days     = get_user_meta( $user_id, $week_key, true );
    if ( ! is_array( $days ) ) {
        $days = array();
    }

    $day_key = (string) $day_index;
    if ( in_array( $day_key, $days, true ) ) {
        // Keep completed or allow toggle if requested
        if ( ! empty( $_POST['allow_untoggle'] ) ) {
            $days = array_values( array_diff( $days, array( $day_key ) ) );
        }
    } else {
        $days[] = $day_key;
    }

    $days = array_values( array_unique( $days ) );
    update_user_meta( $user_id, $week_key, $days );

    wp_send_json_success(
        array(
            'completed_days' => $days,
            'streak_count'   => count( $days ),
            'message'        => 'Harika! Bugünkü antrenmanınız haftalık serinize eklendi.',
        )
    );
}
add_action( 'wp_ajax_ls_toggle_streak_day', 'ls_ajax_toggle_streak_day' );

/**
 * Build global Turkish Spotlight Quick Search (`Ctrl + K`) index across Courts, Trainers, PT Packages & Tools.
 *
 * @return array
 */
function ls_get_spotlight_index() {
    $items = array();

    if ( ! function_exists( 'ls_is_feature_enabled' ) || ls_is_feature_enabled( 'facility_map_3d' ) ) {
        $items[] = array(
            'category' => 'Akıllı Araçlar',
            'title'    => 'İnteraktif 3D Tesis Haritası',
            'subtitle' => '2D plandan 3D kampüse geçiş, kat kaldırma ve canlı saha seçimi',
            'url'      => home_url( '/#ls-3d-map-section' ),
        );
    }

    if ( ! function_exists( 'ls_is_feature_enabled' ) || ls_is_feature_enabled( 'health_lab' ) ) {
        $items[] = array(
            'category' => 'Akıllı Araçlar',
            'title'    => 'Akıllı Kalori & Sağlık Laboratuvarı',
            'subtitle' => 'Mifflin-St Jeor günlük kalori, BMI, su ve makro hesaplayıcı',
            'url'      => home_url( '/#ls-health-lab-section' ),
        );
    }

    $items[] = array(
        'category' => 'Akıllı Araçlar',
        'title'    => 'Canlı Tesis Yoğunluğu Monitörü',
        'subtitle' => 'Fitness, Havuz, Basketbol, Futbol ve Kafe anlık doluluk oranları',
        'url'      => home_url( '/#ls-occupancy-strip' ),
    );

    if ( ! function_exists( 'ls_is_feature_enabled' ) || ls_is_feature_enabled( 'smart_matcher' ) ) {
        $items[] = array(
            'category' => 'Akıllı Araçlar',
            'title'    => 'Akıllı Program Önerici (Test)',
            'subtitle' => '3 adımda hedefinize uygun spor, PT paketi ve antrenör eşleşmesi',
            'url'      => home_url( '/#akilli-program-onerici' ),
        );
    }

    $items[] = array(
        'category' => 'Üyelik & Panel',
        'title'    => 'Maç Bul (Rakip & Takım Bul)',
        'subtitle' => 'Açık maçlara katılın ve saha ücretini kişi başı otomatik paylaşın',
        'url'      => ls_get_page_url( 'mac-bul' ),
    );
    $items[] = array(
        'category' => 'Üyelik & Panel',
        'title'    => 'Üye Paneli & 3B Dijital QR Kart',
        'subtitle' => 'Aktif abonelik, haftalık antrenman serisi ve rezervasyon yönetimi',
        'url'      => ls_get_page_url( 'uye-paneli' ),
    );
    $items[] = array(
        'category' => 'Üyelik & Panel',
        'title'    => 'Üyelik Planları (Aylık / 3 Aylık / Yıllık)',
        'subtitle' => 'Branş abonelikleri ve VIP tüm tesis paketleri',
        'url'      => ls_get_page_url( 'uyelik-planlari' ),
    );

    $courts = get_posts(
        array(
            'post_type'      => 'salon',
            'posts_per_page' => 25,
            'post_status'    => 'publish',
        )
    );
    foreach ( $courts as $c ) {
        $konum   = html_entity_decode( function_exists( 'ls_get_location_label' ) ? ls_get_location_label( get_post_meta( $c->ID, 'konum_tipi', true ) ) : '', ENT_QUOTES, 'UTF-8' );
        $ucret   = (int) get_post_meta( $c->ID, 'saatlik_ucret', true );
        $items[] = array(
            'category' => 'Salon & Sahalar',
            'title'    => html_entity_decode( get_the_title( $c->ID ), ENT_QUOTES, 'UTF-8' ),
            'subtitle' => $konum . ( $ucret ? ' • ' . number_format( $ucret, 0, ',', '.' ) . ' ₺/Saat' : '' ),
            'url'      => get_permalink( $c->ID ),
        );
    }

    $trainers = get_posts(
        array(
            'post_type'      => 'antrenor',
            'posts_per_page' => 20,
            'post_status'    => 'publish',
        )
    );
    foreach ( $trainers as $t ) {
        $spor    = html_entity_decode( function_exists( 'ls_get_sport_label' ) ? ls_get_sport_label( get_post_meta( $t->ID, 'spor_dali', true ) ) : '', ENT_QUOTES, 'UTF-8' );
        $uzm     = html_entity_decode( (string) get_post_meta( $t->ID, 'uzmanlik', true ), ENT_QUOTES, 'UTF-8' );
        $items[] = array(
            'category' => 'Uzman Antrenörler',
            'title'    => html_entity_decode( get_the_title( $t->ID ), ENT_QUOTES, 'UTF-8' ),
            'subtitle' => $spor . ' • ' . wp_trim_words( $uzm, 8 ),
            'url'      => get_permalink( $t->ID ),
        );
    }

    $packages = get_posts(
        array(
            'post_type'      => 'pt_paket',
            'posts_per_page' => 15,
            'post_status'    => 'publish',
        )
    );
    foreach ( $packages as $p ) {
        $fiyat   = (int) get_post_meta( $p->ID, 'fiyat', true );
        $tip     = 'grupsal' === get_post_meta( $p->ID, 'antrenman_tipi', true ) ? 'Grupsal PT' : 'Bireysel PT';
        $items[] = array(
            'category' => 'PT Paketleri',
            'title'    => html_entity_decode( get_the_title( $p->ID ), ENT_QUOTES, 'UTF-8' ),
            'subtitle' => $tip . ( $fiyat ? ' • ' . number_format( $fiyat, 0, ',', '.' ) . ' ₺' : '' ),
            'url'      => ls_get_page_url( 'pt-paketler' ) . '#ls-booking-section',
        );
    }

    return $items;
}

/**
 * Public Read-Only AJAX Endpoint (`wp_ajax_` + `wp_ajax_nopriv_`) for Spotlight Search data.
 */
function ls_ajax_get_spotlight_data() {
    check_ajax_referer( 'ls_booking_nonce', 'nonce' );

    if ( function_exists( 'ls_is_feature_enabled' ) && ! ls_is_feature_enabled( 'spotlight_search' ) ) {
        wp_send_json_success( array( 'items' => array() ) );
    }

    wp_send_json_success( array( 'items' => ls_get_spotlight_index() ) );
}
add_action( 'wp_ajax_ls_get_spotlight_data', 'ls_ajax_get_spotlight_data' );
add_action( 'wp_ajax_nopriv_ls_get_spotlight_data', 'ls_ajax_get_spotlight_data' );
