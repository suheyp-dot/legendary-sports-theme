<?php
/**
 * Live QR Turnstile & Check-In Verification System
 * (`/inc/qr-turnstile.php`)
 *
 * Manages `{$wpdb->prefix}ls_checkins` via dbDelta, registers the `QR Turnike Kontrol`
 * submenu under `Legendary Yönetim`, validates live QR tokens against `ls_memberships`,
 * persists every turnstile scan attempt, and exposes check-in history for Member Dashboard.
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;

define( 'LS_CHECKINS_DB_VERSION', '1.0.0' );

/**
 * Create `{$wpdb->prefix}ls_checkins` table via dbDelta.
 */
function ls_create_checkins_table() {
    global $wpdb;

    $table         = $wpdb->prefix . 'ls_checkins';
    $installed_ver = get_option( 'ls_checkins_db_version', '' );

    if ( LS_CHECKINS_DB_VERSION === $installed_ver && $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table ) {
        return;
    }

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        user_id bigint(20) unsigned NOT NULL DEFAULT 0,
        membership_id bigint(20) unsigned NOT NULL DEFAULT 0,
        qr_token varchar(64) NOT NULL,
        status varchar(20) NOT NULL DEFAULT 'reddedildi',
        reason varchar(255) NOT NULL DEFAULT '',
        checked_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY user_id (user_id),
        KEY qr_token (qr_token),
        KEY checked_at (checked_at)
    ) $charset_collate;";

    dbDelta( $sql );
    update_option( 'ls_checkins_db_version', LS_CHECKINS_DB_VERSION );
}
add_action( 'init', 'ls_create_checkins_table', 22 );

/**
 * Retrieve recent check-in logs across the facility (for Admin Turnstile log table).
 *
 * @param int $limit Max rows to return.
 * @return array<int, array<string, mixed>>
 */
function ls_get_recent_checkins( $limit = 15 ) {
    global $wpdb;

    $table = $wpdb->prefix . 'ls_checkins';
    if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
        return array();
    }

    $rows = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM {$table} ORDER BY id DESC LIMIT %d",
            max( 1, absint( $limit ) )
        )
    );

    if ( ! is_array( $rows ) ) {
        return array();
    }

    $formatted = array();
    foreach ( $rows as $row ) {
        $user        = (int) $row->user_id > 0 ? get_userdata( (int) $row->user_id ) : false;
        $member_name = $user instanceof WP_User ? $user->display_name : 'Tanımsız / Geçersiz Üye';
        $formatted[] = array(
            'id'          => (int) $row->id,
            'user_id'     => (int) $row->user_id,
            'member_name' => $member_name,
            'qr_token'    => (string) $row->qr_token,
            'status'      => (string) $row->status,
            'is_approved' => ( 'onaylandi' === (string) $row->status ),
            'reason'      => (string) $row->reason,
            'checked_at'  => (string) $row->checked_at,
        );
    }

    return $formatted;
}

/**
 * Retrieve real check-in history for a specific member (used in `page-uye-paneli.php`).
 *
 * @param int $user_id WordPress User ID.
 * @param int $limit   Max rows.
 * @return array<int, object>
 */
function ls_get_user_checkins( $user_id, $limit = 10 ) {
    global $wpdb;

    $user_id = absint( $user_id );
    if ( ! $user_id ) {
        return array();
    }

    $table = $wpdb->prefix . 'ls_checkins';
    if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
        return array();
    }

    $rows = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM {$table} WHERE user_id = %d ORDER BY id DESC LIMIT %d",
            $user_id,
            max( 1, absint( $limit ) )
        )
    );

    return is_array( $rows ) ? $rows : array();
}

/**
 * Register the `QR Turnike Kontrol` submenu under `Legendary Yönetim`.
 */
function ls_register_turnstile_submenu() {
    if ( function_exists( 'ls_register_admin_menus' ) ) {
        add_submenu_page(
            'legendary-yonetim',
            'QR Turnike Kontrol — Legendary Yönetim',
            'QR Turnike Kontrol',
            'manage_options',
            'legendary-turnike',
            'ls_render_admin_turnstile_page'
        );
    }
}
add_action( 'admin_menu', 'ls_register_turnstile_submenu', 15 );

/**
 * Enqueue turnstile verification script strictly on `legendary-turnike`.
 */
function ls_enqueue_turnstile_admin_script() {
    $current_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
    if ( 'legendary-turnike' !== $current_page ) {
        return;
    }

    global $wpdb;
    $mem_table    = $wpdb->prefix . 'ls_memberships';
    $sample_token = '';
    if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $mem_table ) ) === $mem_table ) {
        $today        = current_time( 'Y-m-d' );
        $sample_token = (string) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT qr_code_token FROM {$mem_table} WHERE status = %s AND end_date >= %s ORDER BY id DESC LIMIT 1",
                'aktif',
                $today
            )
        );
        if ( '' === $sample_token ) {
            $sample_token = (string) $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT qr_code_token FROM {$mem_table} WHERE status = %s ORDER BY id DESC LIMIT 1",
                    'aktif'
                )
            );
        }
    }

    if ( file_exists( LS_THEME_DIR . '/assets/js/qr-turnstile.js' ) ) {
        wp_enqueue_script(
            'ls-qr-turnstile',
            LS_THEME_URI . '/assets/js/qr-turnstile.js',
            array(),
            (string) filemtime( LS_THEME_DIR . '/assets/js/qr-turnstile.js' ),
            true
        );

        wp_localize_script(
            'ls-qr-turnstile',
            'lsTurnstileData',
            array(
                'ajaxUrl'           => admin_url( 'admin-ajax.php' ),
                'nonce'             => wp_create_nonce( 'ls_turnstile_nonce' ),
                'sampleActiveToken' => $sample_token,
            )
        );
    }
}
add_action( 'admin_enqueue_scripts', 'ls_enqueue_turnstile_admin_script', 20 );

/**
 * AJAX: Verify QR token against `ls_memberships`, persist attempt to `ls_checkins`,
 * and return real-time green/red gate decision + refreshed 15-row log.
 */
function ls_ajax_verify_qr_turnstile() {
    check_ajax_referer( 'ls_turnstile_nonce', 'nonce' );

    if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'message' => 'Turnike kontrol yetkiniz bulunmamaktadır.' ), 403 );
    }

    global $wpdb;
    ls_create_checkins_table();

    $mem_table     = $wpdb->prefix . 'ls_memberships';
    $checkin_table = $wpdb->prefix . 'ls_checkins';
    $raw_token     = isset( $_POST['qr_token'] ) ? sanitize_text_field( wp_unslash( $_POST['qr_token'] ) ) : '';
    $qr_token      = strtoupper( trim( $raw_token ) );
    $today         = current_time( 'Y-m-d' );
    $now_mysql     = current_time( 'mysql' );

    $is_valid       = false;
    $status         = 'reddedildi';
    $reason         = '';
    $user_id        = 0;
    $membership_id  = 0;
    $member_name    = 'Tanımsız Üye';
    $plan_name      = '—';
    $sport_branch   = '—';
    $end_date       = '—';
    $remaining_days = 0;

    if ( '' === $qr_token ) {
        $reason = 'QR kod alanı boş bırakılamaz. Lütfen geçerli bir üye kodu okutun.';
    } else {
        $membership = null;
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $mem_table ) ) === $mem_table ) {
            $membership = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT * FROM {$mem_table} WHERE UPPER(qr_code_token) = %s ORDER BY id DESC LIMIT 1",
                    $qr_token
                )
            );
        }

        if ( ! $membership ) {
            $reason = 'Sistemde bu QR koda ait kayıtlı bir üyelik bulunamadı.';
        } else {
            $user_id       = (int) $membership->user_id;
            $membership_id = (int) $membership->id;
            $plan_name     = (string) $membership->plan_name;
            $sport_branch  = (string) $membership->sport_branch;
            $end_date      = (string) $membership->end_date;

            $user_obj    = get_userdata( $user_id );
            $member_name = $user_obj instanceof WP_User ? $user_obj->display_name : 'Üye #' . $user_id;

            if ( 'aktif' !== (string) $membership->status ) {
                $status_labels = array(
                    'pasif'        => 'Pasif',
                    'suresi_doldu' => 'Süresi Doldu',
                );
                $st_lbl = $status_labels[ (string) $membership->status ] ?? (string) $membership->status;
                $reason = sprintf( 'Üyelik durumu aktif değil (%s). Turnike geçişi kapalı.', $st_lbl );
            } elseif ( '' !== $end_date && strtotime( $end_date ) < strtotime( $today ) ) {
                $reason = sprintf( 'Üyelik süresi %s tarihinde dolmuş. Plan yenilemesi gerekiyor.', $end_date );
            } else {
                $is_valid       = true;
                $status         = 'onaylandi';
                $diff_seconds   = max( 0, strtotime( $end_date ) - strtotime( $today ) );
                $remaining_days = (int) ceil( $diff_seconds / DAY_IN_SECONDS );
                $reason         = 'Aktif üyelik doğrulandı — Turnike açıldı.';
            }
        }
    }

    // Persist EVERY verification attempt into `ls_checkins`.
    $wpdb->insert(
        $checkin_table,
        array(
            'user_id'       => $user_id,
            'membership_id' => $membership_id,
            'qr_token'      => '' !== $qr_token ? $qr_token : '(BOŞ KOD)',
            'status'        => $status,
            'reason'        => $reason,
            'checked_at'    => $now_mysql,
        ),
        array( '%d', '%d', '%s', '%s', '%s', '%s' )
    );

    wp_send_json_success(
        array(
            'valid'          => $is_valid,
            'status'         => $status,
            'reason'         => $reason,
            'member_name'    => $member_name,
            'plan_name'      => $plan_name,
            'sport_branch'   => $sport_branch,
            'end_date'       => $end_date,
            'remaining_days' => $remaining_days,
            'qr_token'       => $qr_token,
            'checked_at'     => $now_mysql,
            'logs'           => ls_get_recent_checkins( 15 ),
        )
    );
}
add_action( 'wp_ajax_ls_verify_qr_turnstile', 'ls_ajax_verify_qr_turnstile' );

/**
 * Render the WP-Admin `QR Turnike Kontrol` Live Verification Terminal page.
 */
function ls_render_admin_turnstile_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $recent_logs = ls_get_recent_checkins( 15 );
    $actions     = sprintf(
        '<a href="%s" class="ls-adm-btn ls-adm-btn--sand">Üye QR Listesine Git &rarr;</a>',
        esc_url( admin_url( 'admin.php?page=legendary-uyelikler' ) )
    );
    ?>
    <div class="wrap ls-adm-wrap">
        <?php
        if ( function_exists( 'ls_render_admin_header' ) ) {
            ls_render_admin_header(
                'QR Turnike Kontrol',
                'Üyelerin 3B Dijital QR kartlarını anlık doğrulayın, turnikeyi açın ve tüm giriş denemelerini gerçek zamanlı veritabanına kaydedin.',
                'legendary-turnike',
                $actions
            );
        }
        ?>

        <div class="ls-adm-grid-2">
            <!-- Left: Live Scanner Terminal -->
            <section class="ls-adm-card">
                <div class="ls-adm-card__head">
                    <div>
                        <h2>Canlı Turnike Okuyucu Terminali</h2>
                        <p>Üye QR kodunu yapıştırın, el tipi barkod okuyucu ile okutun veya tarayıcı kamerasını kullanın.</p>
                    </div>
                    <span class="ls-adm-badge ls-adm-badge--violet">Gerçek Zamanlı DB Kontrolü</span>
                </div>

                <form id="ls-turnstile-form" class="ls-adm-stack">
                    <div class="ls-adm-field">
                        <label for="ls-turnstile-token-input">Üye QR Kodu (Örn: LS-2026-XXXX)</label>
                        <input
                            type="text"
                            id="ls-turnstile-token-input"
                            name="qr_token"
                            placeholder="LS-2026-XXXX veya LS-..."
                            autocomplete="off"
                            style="font-size: 16px; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase;"
                        >
                    </div>

                    <div class="ls-adm-row-actions">
                        <button type="submit" id="ls-turnstile-verify-btn" class="ls-adm-btn ls-adm-btn--violet ls-adm-btn--lg">
                            QR Doğrula &amp; Turnikeyi Aç
                        </button>
                        <button type="button" id="ls-turnstile-camera-btn" class="ls-adm-btn ls-adm-btn--forest">
                            Kamerayla Tara
                        </button>
                    </div>

                    <!-- Live Camera Viewport (Hidden until activated) -->
                    <div id="ls-turnstile-camera-box" class="ls-turnstile-camera" style="display: none;">
                        <video id="ls-turnstile-video" autoplay playsinline muted></video>
                        <div class="ls-turnstile-camera__bar">
                            <span id="ls-turnstile-camera-status">Kamera hazırlanıyor...</span>
                            <button type="button" id="ls-turnstile-camera-stop" class="ls-adm-btn ls-adm-btn--sm ls-adm-btn--danger">
                                Kamerayı Durdur
                            </button>
                        </div>
                    </div>
                    <div id="ls-turnstile-camera-msg" class="ls-adm-help" style="display: none;"></div>

                    <!-- Live Grading Demo Quick-Test Controls -->
                    <div class="ls-adm-tool-box" style="background: #FAF8F4; border-color: #E8DCC4;">
                        <div class="ls-adm-tool-box__info">
                            <strong>Hızlı Sunum / Test Kısayolları</strong>
                            <span>Veritabanındaki gerçek aktif bir üye kodunu veya geçersiz bir kodu tek tıkla deneyin:</span>
                        </div>
                        <div class="ls-adm-row-actions">
                            <button type="button" id="ls-fill-valid-qr-btn" class="ls-adm-btn ls-adm-btn--sm ls-adm-btn--success">
                                Örnek Aktif Üye Kodu Doldur
                            </button>
                            <button type="button" id="ls-fill-invalid-qr-btn" class="ls-adm-btn ls-adm-btn--sm ls-adm-btn--danger">
                                Geçersiz Kod Test Et
                            </button>
                        </div>
                    </div>
                </form>
            </section>

            <!-- Right: Animated Turnstile Decision Screen -->
            <section class="ls-adm-card">
                <div class="ls-adm-card__head">
                    <div>
                        <h2>Turnike Geçiş Ekranı</h2>
                        <p>Doğrulama sonucu, sesli sinyal ve üyelik kalan gün bilgisi burada anında görünür.</p>
                    </div>
                </div>

                <div id="ls-turnstile-result" class="ls-turnstile-result is-idle" aria-live="polite">
                    <div class="ls-turnstile-result__icon">◎</div>
                    <strong class="ls-turnstile-result__title">TARAMA BEKLENİYOR</strong>
                    <p class="ls-turnstile-result__sub">Soldaki alana bir QR kodu girin veya kamerayı açıp taratın.</p>
                </div>
            </section>
        </div>

        <!-- Live Check-In Log Table (Last 15 Attempts) -->
        <section class="ls-adm-card">
            <div class="ls-adm-card__head">
                <div>
                    <h2>Canlı Turnike Geçiş Günlüğü (Son 15 Deneme)</h2>
                    <p>Her tarama denemesi onaylı veya reddedilmiş olarak <code>ls_checkins</code> tablosuna anında işlenir.</p>
                </div>
                <span class="ls-adm-badge ls-adm-badge--forest" id="ls-checkin-log-count">
                    <?php echo esc_html( count( $recent_logs ) . ' Kayıt' ); ?>
                </span>
            </div>

            <div class="ls-adm-table-wrap">
                <table class="ls-adm-table" id="ls-turnstile-logs-table">
                    <thead>
                        <tr>
                            <th>Zaman</th>
                            <th>Üye</th>
                            <th>Okutulan QR Kod</th>
                            <th>Sonuç</th>
                            <th>Detay / Açıklama</th>
                        </tr>
                    </thead>
                    <tbody id="ls-turnstile-logs-body">
                        <?php if ( empty( $recent_logs ) ) : ?>
                            <tr>
                                <td colspan="5" class="ls-adm-empty">Henüz kaydedilmiş bir turnike geçiş denemesi bulunmuyor.</td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ( $recent_logs as $log ) : ?>
                                <tr>
                                    <td><strong><?php echo esc_html( (string) $log['checked_at'] ); ?></strong></td>
                                    <td><?php echo esc_html( (string) $log['member_name'] ); ?></td>
                                    <td><code class="ls-adm-code"><?php echo esc_html( (string) $log['qr_token'] ); ?></code></td>
                                    <td>
                                        <span class="ls-adm-badge <?php echo ! empty( $log['is_approved'] ) ? 'ls-adm-badge--success' : 'ls-adm-badge--danger'; ?>">
                                            <?php echo esc_html( ! empty( $log['is_approved'] ) ? 'Onaylandı' : 'Reddedildi' ); ?>
                                        </span>
                                    </td>
                                    <td><?php echo esc_html( (string) $log['reason'] ); ?></td>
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
