<?php
/**
 * Custom Database Tables & Secure Query Helpers
 *
 * Manages {$wpdb->prefix}ls_bookings and {$wpdb->prefix}ls_memberships tables via dbDelta.
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;

define( 'LS_DB_VERSION', '1.2.0' );

/**
 * Create or upgrade custom database tables for bookings and memberships.
 */
function ls_create_custom_tables() {
    global $wpdb;

    $bookings_table    = $wpdb->prefix . 'ls_bookings';
    $memberships_table = $wpdb->prefix . 'ls_memberships';
    $installed_ver     = get_option( 'ls_db_version' );

    if ( LS_DB_VERSION !== $installed_ver ) {
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset_collate = $wpdb->get_charset_collate();

        $sql_bookings = "CREATE TABLE $bookings_table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL DEFAULT 0,
            guest_name varchar(120) NOT NULL DEFAULT '',
            guest_email varchar(160) NOT NULL DEFAULT '',
            guest_phone varchar(40) NOT NULL DEFAULT '',
            booking_type varchar(20) NOT NULL DEFAULT 'salon',
            target_id bigint(20) unsigned NOT NULL DEFAULT 0,
            trainer_id bigint(20) unsigned NOT NULL DEFAULT 0,
            booking_date date NOT NULL,
            time_slot varchar(30) NOT NULL,
            status varchar(20) NOT NULL DEFAULT 'onaylandi',
            reminder_sent tinyint(1) NOT NULL DEFAULT 0,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY booking_lookup (booking_type, target_id, booking_date, time_slot),
            KEY trainer_lookup (trainer_id, booking_date, time_slot),
            KEY reminder_lookup (status, reminder_sent, booking_date)
        ) $charset_collate;";

        $sql_memberships = "CREATE TABLE $memberships_table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            sport_branch varchar(60) NOT NULL DEFAULT 'Tüm Branşlar',
            plan_name varchar(100) NOT NULL,
            duration_months int(11) NOT NULL DEFAULT 1,
            price decimal(10,2) NOT NULL DEFAULT 0.00,
            status varchar(20) NOT NULL DEFAULT 'aktif',
            qr_code_token varchar(64) NOT NULL,
            start_date date NOT NULL,
            end_date date NOT NULL,
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY qr_code_token (qr_code_token),
            KEY status (status)
        ) $charset_collate;";

        dbDelta( $sql_bookings );
        dbDelta( $sql_memberships );

        // Safe explicit column checks in case table pre-existed before v1.2.0.
        $has_col = $wpdb->get_var( $wpdb->prepare( "SHOW COLUMNS FROM {$bookings_table} LIKE %s", 'reminder_sent' ) );
        if ( ! $has_col ) {
            $wpdb->query( "ALTER TABLE {$bookings_table} ADD COLUMN reminder_sent tinyint(1) NOT NULL DEFAULT 0 AFTER status" );
        }
        $guest_cols = array(
            'guest_name'  => "ADD COLUMN guest_name varchar(120) NOT NULL DEFAULT '' AFTER user_id",
            'guest_email' => "ADD COLUMN guest_email varchar(160) NOT NULL DEFAULT '' AFTER guest_name",
            'guest_phone' => "ADD COLUMN guest_phone varchar(40) NOT NULL DEFAULT '' AFTER guest_email",
        );
        foreach ( $guest_cols as $col_name => $alter_sql ) {
            if ( ! $wpdb->get_var( $wpdb->prepare( "SHOW COLUMNS FROM {$bookings_table} LIKE %s", $col_name ) ) ) {
                $wpdb->query( "ALTER TABLE {$bookings_table} {$alter_sql}" );
            }
        }

        update_option( 'ls_db_version', LS_DB_VERSION );
    }
}

/**
 * Retrieve the active membership record for a given user ID.
 *
 * @param int $user_id WordPress User ID.
 * @return object|null Membership row object or null.
 */
function ls_get_user_active_membership( $user_id ) {
    global $wpdb;

    $user_id = absint( $user_id );
    if ( ! $user_id ) {
        return null;
    }

    $table = $wpdb->prefix . 'ls_memberships';

    $query = $wpdb->prepare(
        "SELECT * FROM {$table} WHERE user_id = %d AND status = %s ORDER BY id DESC LIMIT 1",
        $user_id,
        'aktif'
    );

    return $wpdb->get_row( $query );
}

/**
 * Create a new membership record for a user (and mark old active ones as completed).
 *
 * @param int    $user_id         WordPress User ID.
 * @param string $sport_branch    Sport branch in Turkish.
 * @param string $plan_name       Membership tier name in Turkish.
 * @param int    $duration_months Duration in months (1, 3, 12).
 * @param float  $price           Price in TL.
 * @return int|false Inserted row ID or false on failure.
 */
function ls_create_user_membership( $user_id, $sport_branch, $plan_name, $duration_months, $price ) {
    global $wpdb;

    $user_id         = absint( $user_id );
    $duration_months = max( 1, absint( $duration_months ) );
    $price           = (float) $price;

    if ( ! $user_id ) {
        return false;
    }

    $table = $wpdb->prefix . 'ls_memberships';

    // Deactivate previous active memberships for this user.
    $wpdb->update(
        $table,
        array( 'status' => 'suresi_doldu' ),
        array(
            'user_id' => $user_id,
            'status'  => 'aktif',
        ),
        array( '%s' ),
        array( '%d', '%s' )
    );

    $start_date = current_time( 'Y-m-d' );
    $end_date   = gmdate( 'Y-m-d', strtotime( "+{$duration_months} months", strtotime( $start_date ) ) );
    $qr_token   = 'LS-' . strtoupper( wp_generate_password( 10, false, false ) ) . '-' . $user_id;

    $inserted = $wpdb->insert(
        $table,
        array(
            'user_id'         => $user_id,
            'sport_branch'    => sanitize_text_field( $sport_branch ),
            'plan_name'       => sanitize_text_field( $plan_name ),
            'duration_months' => $duration_months,
            'price'           => $price,
            'status'          => 'aktif',
            'qr_code_token'   => $qr_token,
            'start_date'      => $start_date,
            'end_date'        => $end_date,
        ),
        array( '%d', '%s', '%s', '%d', '%f', '%s', '%s', '%s', '%s' )
    );

    return $inserted ? (int) $wpdb->insert_id : false;
}

/**
 * Retrieve bookings for a given user ID.
 *
 * @param int $user_id WordPress User ID.
 * @param int $limit   Max rows to fetch.
 * @return array List of booking objects.
 */
function ls_get_user_bookings( $user_id, $limit = 20 ) {
    global $wpdb;

    $user_id = absint( $user_id );
    $limit   = max( 1, absint( $limit ) );
    if ( ! $user_id ) {
        return array();
    }

    $table = $wpdb->prefix . 'ls_bookings';

    $query = $wpdb->prepare(
        "SELECT * FROM {$table} WHERE user_id = %d ORDER BY booking_date DESC, time_slot ASC LIMIT %d",
        $user_id,
        $limit
    );

    $results = $wpdb->get_results( $query );
    return is_array( $results ) ? $results : array();
}

/**
 * Insert a new booking safely if the slot is not already booked.
 *
 * @param array $args Booking arguments.
 * @return int|WP_Error Booking ID or WP_Error in Turkish.
 */
function ls_insert_booking( $args ) {
    global $wpdb;

    $defaults = array(
        'user_id'      => get_current_user_id(),
        'guest_name'   => '',
        'guest_email'  => '',
        'guest_phone'  => '',
        'booking_type' => 'salon',
        'target_id'    => 0,
        'trainer_id'   => 0,
        'booking_date' => current_time( 'Y-m-d' ),
        'time_slot'    => '18:00 - 19:00',
        'status'       => 'onaylandi',
    );

    $data         = wp_parse_args( $args, $defaults );
    $user_id      = absint( $data['user_id'] );
    $guest_name   = sanitize_text_field( (string) ( $data['guest_name'] ?? '' ) );
    $guest_email  = sanitize_email( (string) ( $data['guest_email'] ?? '' ) );
    $guest_phone  = sanitize_text_field( (string) ( $data['guest_phone'] ?? '' ) );
    $booking_type = in_array( $data['booking_type'], array( 'pt', 'salon' ), true ) ? $data['booking_type'] : 'salon';
    $target_id    = absint( $data['target_id'] );
    $trainer_id   = absint( $data['trainer_id'] );
    $booking_date = sanitize_text_field( $data['booking_date'] );
    $time_slot    = sanitize_text_field( $data['time_slot'] );
    $status       = sanitize_text_field( $data['status'] );

    if ( ! $user_id ) {
        return new WP_Error( 'yetkisiz_islem', 'Bu işlem için üye girişi yapmanız gerekmektedir.' );
    }

    $table = $wpdb->prefix . 'ls_bookings';

    // Check slot conflict.
    if ( 'salon' === $booking_type && $target_id > 0 ) {
        $conflict = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE booking_type = %s AND target_id = %d AND booking_date = %s AND time_slot = %s AND status NOT IN (%s, %s)",
                'salon',
                $target_id,
                $booking_date,
                $time_slot,
                'iptal',
                'iptal_edildi'
            )
        );
        if ( (int) $conflict > 0 ) {
            return new WP_Error( 'dolu_seans', 'Seçtiğiniz saha ve saat dilimi için başka bir rezervasyon bulunmaktadır.' );
        }
    }

    if ( $trainer_id > 0 ) {
        $trainer_conflict = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$table} WHERE trainer_id = %d AND booking_date = %s AND time_slot = %s AND status NOT IN (%s, %s)",
                $trainer_id,
                $booking_date,
                $time_slot,
                'iptal',
                'iptal_edildi'
            )
        );
        if ( (int) $trainer_conflict > 0 ) {
            return new WP_Error( 'antrenor_dolu', 'Seçtiğiniz antrenör bu tarih ve saat diliminde başka bir seansta görevlidir.' );
        }
    }

    $inserted = $wpdb->insert(
        $table,
        array(
            'user_id'      => $user_id,
            'guest_name'   => $guest_name,
            'guest_email'  => $guest_email,
            'guest_phone'  => $guest_phone,
            'booking_type' => $booking_type,
            'target_id'    => $target_id,
            'trainer_id'   => $trainer_id,
            'booking_date' => $booking_date,
            'time_slot'    => $time_slot,
            'status'       => $status,
            'created_at'   => current_time( 'mysql' ),
        ),
        array( '%d', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%s' )
    );

    if ( ! $inserted ) {
        return new WP_Error( 'kayit_hatasi', 'Rezervasyon kaydedilirken bir veritabanı hatası oluştu.' );
    }

    return (int) $wpdb->insert_id;
}
