<?php
/**
 * Live AJAX Booking, Slot Availability & Subscription Handlers
 *
 * Secure wp_ajax endpoints for PT appointments, Court/Hall rentals,
 * live slot availability checks, and Membership Plan activation.
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;

/**
 * Return standard daily hourly time slots for PT and Court bookings.
 *
 * @return string[]
 */
function ls_get_daily_time_slots() {
    return array(
        '08:00 - 09:00',
        '09:00 - 10:00',
        '10:00 - 11:00',
        '11:00 - 12:00',
        '12:00 - 13:00',
        '13:00 - 14:00',
        '14:00 - 15:00',
        '15:00 - 16:00',
        '16:00 - 17:00',
        '17:00 - 18:00',
        '18:00 - 19:00',
        '19:00 - 20:00',
        '20:00 - 21:00',
        '21:00 - 22:00',
    );
}

/**
 * Fetch booked time slots for a specific date and target/trainer.
 */
function ls_ajax_get_booked_slots() {
    check_ajax_referer( 'ls_booking_nonce', 'nonce' );

    global $wpdb;

    $booking_type = isset( $_POST['booking_type'] ) ? sanitize_text_field( wp_unslash( $_POST['booking_type'] ) ) : 'salon';
    $target_id    = isset( $_POST['target_id'] ) ? absint( $_POST['target_id'] ) : 0;
    $trainer_id   = isset( $_POST['trainer_id'] ) ? absint( $_POST['trainer_id'] ) : 0;
    $booking_date = isset( $_POST['booking_date'] ) ? sanitize_text_field( wp_unslash( $_POST['booking_date'] ) ) : current_time( 'Y-m-d' );

    $table        = $wpdb->prefix . 'ls_bookings';
    $booked_slots = array();

    if ( 'salon' === $booking_type && $target_id > 0 ) {
        $rows = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT time_slot FROM {$table} WHERE booking_type = %s AND target_id = %d AND booking_date = %s AND status NOT IN (%s, %s)",
                'salon',
                $target_id,
                $booking_date,
                'iptal',
                'iptal_edildi'
            )
        );
        if ( is_array( $rows ) ) {
            $booked_slots = array_merge( $booked_slots, $rows );
        }
    }

    if ( $trainer_id > 0 ) {
        $trainer_rows = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT time_slot FROM {$table} WHERE trainer_id = %d AND booking_date = %s AND status NOT IN (%s, %s)",
                $trainer_id,
                $booking_date,
                'iptal',
                'iptal_edildi'
            )
        );
        if ( is_array( $trainer_rows ) ) {
            $booked_slots = array_merge( $booked_slots, $trainer_rows );
        }
    }

    wp_send_json_success(
        array(
            'booking_date' => $booking_date,
            'booked_slots' => array_values( array_unique( $booked_slots ) ),
        )
    );
}
add_action( 'wp_ajax_ls_get_booked_slots', 'ls_ajax_get_booked_slots' );
add_action( 'wp_ajax_nopriv_ls_get_booked_slots', 'ls_ajax_get_booked_slots' );

/**
 * Handle AJAX creation of a PT appointment or Court/Hall rental reservation.
 * Strictly requires an authenticated WordPress user (`wp_ajax_` only).
 */
function ls_ajax_create_booking() {
    check_ajax_referer( 'ls_booking_nonce', 'nonce' );

    if ( ! is_user_logged_in() ) {
        wp_send_json_error(
            array(
                'message'      => 'Bu işlem için üye girişi yapmanız gerekmektedir.',
                'requireLogin' => true,
                'login_url'    => ls_get_page_url( 'giris-yap' ),
                'register_url' => ls_get_page_url( 'kayit-ol' ),
            ),
            401
        );
    }

    $user_id      = get_current_user_id();
    $booking_type = isset( $_POST['booking_type'] ) ? sanitize_text_field( wp_unslash( $_POST['booking_type'] ) ) : 'salon';
    $target_id    = isset( $_POST['target_id'] ) ? absint( $_POST['target_id'] ) : 0;
    $trainer_id   = isset( $_POST['trainer_id'] ) ? absint( $_POST['trainer_id'] ) : 0;
    $booking_date = isset( $_POST['booking_date'] ) ? sanitize_text_field( wp_unslash( $_POST['booking_date'] ) ) : '';
    $time_slot    = isset( $_POST['time_slot'] ) ? sanitize_text_field( wp_unslash( $_POST['time_slot'] ) ) : '';

    if ( '' === $booking_date || '' === $time_slot ) {
        wp_send_json_error(
            array(
                'message' => 'Lütfen geçerli bir rezervasyon tarihi ve saat dilimi seçin.',
            )
        );
    }

    if ( strtotime( $booking_date ) < strtotime( current_time( 'Y-m-d' ) ) ) {
        wp_send_json_error(
            array(
                'message' => 'Geçmiş bir tarih için rezervasyon oluşturulamaz. Lütfen bugün veya ileri bir tarih seçin.',
            )
        );
    }

    $result = ls_insert_booking(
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

    if ( is_wp_error( $result ) ) {
        wp_send_json_error(
            array(
                'message' => $result->get_error_message(),
            )
        );
    }

    $target_title  = $target_id > 0 ? html_entity_decode( get_the_title( $target_id ), ENT_QUOTES, 'UTF-8' ) : 'Özel PT Seansı';
    $trainer_title = $trainer_id > 0 ? html_entity_decode( get_the_title( $trainer_id ), ENT_QUOTES, 'UTF-8' ) : '';

    // Send real branded Turkish Booking Confirmation Email.
    if ( function_exists( 'ls_send_branded_email' ) ) {
        $current_user = wp_get_current_user();
        if ( $current_user instanceof WP_User && is_email( $current_user->user_email ) ) {
            $type_text  = 'pt' === $booking_type ? 'Personal Training (PT) Randevusu' : 'Saha / Salon Kiralama';
            $email_body = sprintf(
                '<p>Merhaba <strong>%s</strong>,</p>
                <p>Yeni rezervasyonunuz başarıyla onaylandı ve takviminize işlendi.</p>
                <div style="background:#14291D;border:1px solid rgba(232,220,196,0.2);border-radius:12px;padding:16px;margin:16px 0;">
                    <p style="margin:0 0 8px;"><strong>İşlem Türü:</strong> %s</p>
                    <p style="margin:0 0 8px;"><strong>Saha / Paket:</strong> %s</p>
                    <p style="margin:0 0 8px;"><strong>Tarih &amp; Saat:</strong> %s • %s</p>
                    <p style="margin:0;"><strong>Antrenör:</strong> %s</p>
                </div>
                <p>Randevunuzdan 2 saat önce otomatik hatırlatma bildirimi alacaksınız.</p>',
                esc_html( $current_user->display_name ),
                esc_html( $type_text ),
                esc_html( $target_title ),
                esc_html( $booking_date ),
                esc_html( $time_slot ),
                esc_html( $trainer_title ? $trainer_title : 'Bireysel Kullanım' )
            );
            ls_send_branded_email(
                $current_user->user_email,
                'Rezervasyonunuz Onaylandı! — ' . $target_title,
                'Rezervasyon Onaylandı',
                $email_body,
                'Randevularımı Görüntüle',
                ls_get_page_url( 'uye-paneli' )
            );
        }
    }

    $summary_msg = sprintf(
        'Rezervasyonunuz onaylandı! (%s — %s, Saat: %s%s)',
        $target_title,
        $booking_date,
        $time_slot,
        $trainer_title ? ', Antrenör: ' . $trainer_title : ''
    );

    wp_send_json_success(
        array(
            'booking_id'   => $result,
            'message'      => $summary_msg,
            'dashboardUrl' => ls_get_page_url( 'uye-paneli' ),
        )
    );
}
add_action( 'wp_ajax_ls_create_booking', 'ls_ajax_create_booking' );

/**
 * Handle AJAX Membership Plan Subscription Activation.
 */
function ls_ajax_activate_membership() {
    check_ajax_referer( 'ls_booking_nonce', 'nonce' );

    if ( ! is_user_logged_in() ) {
        wp_send_json_error(
            array(
                'message'      => 'Bu işlem için üye girişi yapmanız gerekmektedir.',
                'requireLogin' => true,
                'login_url'    => ls_get_page_url( 'giris-yap' ),
                'register_url' => ls_get_page_url( 'kayit-ol' ),
            ),
            401
        );
    }

    $plan_id         = isset( $_POST['plan_id'] ) ? sanitize_text_field( wp_unslash( $_POST['plan_id'] ) ) : 'standart';
    $sport_branch    = isset( $_POST['sport_branch'] ) ? sanitize_text_field( wp_unslash( $_POST['sport_branch'] ) ) : 'Tüm Spor Branşları';
    $duration_months = isset( $_POST['duration_months'] ) ? max( 1, absint( $_POST['duration_months'] ) ) : 1;
    $plan_name       = isset( $_POST['plan_name'] ) ? sanitize_text_field( wp_unslash( $_POST['plan_name'] ) ) : 'Standart Üyelik';
    $price           = isset( $_POST['price'] ) ? (float) $_POST['price'] : 3250;

    // Authoritative server-side pricing wired directly to `ls_membership_plans_config`.
    if ( function_exists( 'ls_get_membership_plans_config' ) && function_exists( 'ls_calculate_membership_plan_price' ) ) {
        $plans_config = ls_get_membership_plans_config();
        $legacy_map   = array(
            'aylik_standart'       => array( 'key' => 'standart', 'duration' => 1 ),
            'uc_aylik_pro'         => array( 'key' => 'pro', 'duration' => 3 ),
            'yillik_legendary_vip' => array( 'key' => 'vip', 'duration' => 12 ),
        );

        $resolved_key = $plan_id;
        if ( isset( $legacy_map[ $plan_id ] ) ) {
            $resolved_key = $legacy_map[ $plan_id ]['key'];
            if ( empty( $_POST['duration_months'] ) ) {
                $duration_months = $legacy_map[ $plan_id ]['duration'];
            }
        }

        if ( ! in_array( $duration_months, array( 1, 3, 6, 12 ), true ) ) {
            $duration_months = 1;
        }

        if ( isset( $plans_config[ $resolved_key ] ) ) {
            $matched_plan = $plans_config[ $resolved_key ];
            $pricing      = ls_calculate_membership_plan_price( $matched_plan, $duration_months );
            $period_label = 12 === $duration_months ? 'Yıllık' : ( 3 === $duration_months ? '3 Aylık' : ( 1 === $duration_months ? 'Aylık' : $duration_months . ' Aylık' ) );
            $plan_name    = $matched_plan['name'] . ' (' . $period_label . ')';
            $price        = (float) $pricing['total'];
        }
    } elseif ( function_exists( 'ls_get_membership_plans_catalog' ) ) {
        $catalog = ls_get_membership_plans_catalog();
        foreach ( $catalog as $item ) {
            if ( $item['id'] === $plan_id ) {
                $plan_name       = $item['plan_name'];
                $duration_months = (int) $item['duration_months'];
                $price           = (float) $item['price'];
                break;
            }
        }
    }

    $membership_id = ls_create_user_membership(
        get_current_user_id(),
        $sport_branch,
        $plan_name,
        $duration_months,
        $price
    );

    if ( ! $membership_id ) {
        wp_send_json_error(
            array(
                'message' => 'Üyelik kaydı oluşturulurken bir hata oluştu. Lütfen tekrar deneyin.',
            )
        );
    }

    // Send real branded Turkish Membership Activation Email with QR token details.
    if ( function_exists( 'ls_send_branded_email' ) ) {
        $current_user = wp_get_current_user();
        $active_mem   = function_exists( 'ls_get_user_active_membership' ) ? ls_get_user_active_membership( $current_user->ID ) : null;
        if ( $current_user instanceof WP_User && is_email( $current_user->user_email ) ) {
            $qr_code    = $active_mem ? $active_mem->qr_code_token : ( 'LS-UYE-' . $current_user->ID );
            $valid_str  = $active_mem ? ( $active_mem->start_date . ' — ' . $active_mem->end_date ) : current_time( 'Y-m-d' );
            $email_body = sprintf(
                '<p>Merhaba <strong>%s</strong>,</p>
                <p>Yeni <strong>Legendary Sports</strong> üyelik planınız aktif edildi!</p>
                <div style="background:#14291D;border:1px solid rgba(139,92,246,0.45);border-radius:12px;padding:16px;margin:16px 0;">
                    <p style="margin:0 0 8px;"><strong>Aktif Plan:</strong> %s</p>
                    <p style="margin:0 0 8px;"><strong>Spor Branşı:</strong> %s</p>
                    <p style="margin:0 0 8px;"><strong>Geçerlilik Tarihleri:</strong> %s</p>
                    <p style="margin:0;"><strong>Dijital QR Kart Kodu:</strong> <code>%s</code></p>
                </div>
                <p>Üye Panelinizden 3B Dijital QR Kartınızı hemen görüntüleyebilirsiniz.</p>',
                esc_html( $current_user->display_name ),
                esc_html( $plan_name ),
                esc_html( $sport_branch ),
                esc_html( $valid_str ),
                esc_html( $qr_code )
            );
            ls_send_branded_email(
                $current_user->user_email,
                'Üyelik Planınız Aktif Edildi! — Legendary Sports',
                'Hoş Geldiniz: Üyeliğiniz Aktif!',
                $email_body,
                '3B Dijital QR Kartımı Gör',
                ls_get_page_url( 'uye-paneli' )
            );
        }
    }

    wp_send_json_success(
        array(
            'membership_id' => $membership_id,
            'message'       => sprintf( '%s (%s) planınız ve 3B Dijital QR Kartınız başarıyla aktifleştirildi!', $plan_name, $sport_branch ),
            'redirectUrl'   => add_query_arg( 'abonelik', 'aktif', ls_get_page_url( 'uye-paneli' ) ),
        )
    );
}
add_action( 'wp_ajax_ls_activate_membership', 'ls_ajax_activate_membership' );

/**
 * Handle AJAX cancellation of a user's own booking (strict ownership + nonce check).
 */
function ls_ajax_cancel_booking() {
    check_ajax_referer( 'ls_booking_nonce', 'nonce' );

    if ( ! is_user_logged_in() ) {
        wp_send_json_error(
            array(
                'message'      => 'Bu işlem için üye girişi yapmanız gerekmektedir.',
                'login_url'    => ls_get_page_url( 'giris-yap' ),
                'register_url' => ls_get_page_url( 'kayit-ol' ),
            ),
            401
        );
    }

    global $wpdb;

    $booking_id = isset( $_POST['booking_id'] ) ? absint( $_POST['booking_id'] ) : 0;
    $user_id    = get_current_user_id();

    if ( ! $booking_id ) {
        wp_send_json_error(
            array(
                'message' => 'Geçersiz rezervasyon numarası.',
            )
        );
    }

    $table = $wpdb->prefix . 'ls_bookings';

    // Verify strict ownership.
    $booking = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT * FROM {$table} WHERE id = %d AND user_id = %d LIMIT 1",
            $booking_id,
            $user_id
        )
    );

    if ( ! $booking ) {
        wp_send_json_error(
            array(
                'message' => 'Bu rezervasyon bulunamadı veya iptal etme yetkiniz yok.',
            )
        );
    }

    if ( in_array( (string) $booking->status, array( 'iptal', 'iptal_edildi' ), true ) ) {
        wp_send_json_error(
            array(
                'message' => 'Bu rezervasyon zaten iptal edilmiş.',
            )
        );
    }

    $updated = $wpdb->update(
        $table,
        array( 'status' => 'iptal_edildi' ),
        array(
            'id'      => $booking_id,
            'user_id' => $user_id,
        ),
        array( '%s' ),
        array( '%d', '%d' )
    );

    if ( false === $updated ) {
        wp_send_json_error(
            array(
                'message' => 'Rezervasyon iptal edilirken bir veritabanı hatası oluştu.',
            )
        );
    }

    // Send real branded Turkish Cancellation Confirmation Email.
    if ( function_exists( 'ls_send_branded_email' ) ) {
        $current_user = wp_get_current_user();
        if ( $current_user instanceof WP_User && is_email( $current_user->user_email ) ) {
            $cancelled_title = $booking->target_id ? html_entity_decode( get_the_title( (int) $booking->target_id ), ENT_QUOTES, 'UTF-8' ) : 'Özel PT Seansı';
            $email_body      = sprintf(
                '<p>Merhaba <strong>%s</strong>,</p>
                <p>Aşağıdaki rezervasyonunuz talebiniz doğrultusunda iptal edilmiş ve ilgili saat dilimi yeniden kullanıma açılmıştır:</p>
                <div style="background:#14291D;border:1px solid rgba(232,220,196,0.2);border-radius:12px;padding:16px;margin:16px 0;">
                    <p style="margin:0 0 8px;"><strong>Saha / Program:</strong> %s</p>
                    <p style="margin:0;"><strong>İptal Edilen Tarih &amp; Saat:</strong> %s • %s</p>
                </div>',
                esc_html( $current_user->display_name ),
                esc_html( $cancelled_title ),
                esc_html( $booking->booking_date ),
                esc_html( $booking->time_slot )
            );
            ls_send_branded_email(
                $current_user->user_email,
                'Rezervasyon İptal Onayı — ' . $cancelled_title,
                'Rezervasyonunuz İptal Edildi',
                $email_body,
                'Yeni Rezervasyon Oluştur',
                ls_get_page_url( 'salonlar-ve-kiralama' )
            );
        }
    }

    wp_send_json_success(
        array(
            'booking_id' => $booking_id,
            'status'     => 'iptal_edildi',
            'message'    => 'Rezervasyonunuz başarıyla iptal edildi ve ilgili saat dilimi tekrar kullanıma açıldı.',
        )
    );
}
add_action( 'wp_ajax_ls_cancel_booking', 'ls_ajax_cancel_booking' );

