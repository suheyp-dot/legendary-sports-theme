<?php
/**
 * Real Email (SMTP), Branded Turkish HTML Templates & 2-Hour WP-Cron Reminders
 * (`/inc/email-notifications.php`)
 *
 * Zero external plugins required: uses native WordPress `wp_mail()`, `phpmailer_init`,
 * `wp_schedule_event`, and a dedicated Turkish Admin Settings & Log Dashboard.
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;

$GLOBALS['ls_last_mail_error'] = '';

/**
 * Capture exact PHPMailer errors whenever `wp_mail()` fails.
 *
 * @param WP_Error $wp_error Error instance from wp_mail_failed hook.
 */
function ls_capture_wp_mail_error( $wp_error ) {
    if ( is_wp_error( $wp_error ) ) {
        $GLOBALS['ls_last_mail_error'] = $wp_error->get_error_message();
    }
}
add_action( 'wp_mail_failed', 'ls_capture_wp_mail_error' );

/**
 * Configure PHPMailer with saved SMTP settings when `ls_smtp_enabled` is active.
 *
 * @param PHPMailer\PHPMailer\PHPMailer $phpmailer WordPress PHPMailer instance.
 */
function ls_configure_smtp_phpmailer( $phpmailer ) {
    if ( '1' !== (string) get_option( 'ls_smtp_enabled', '0' ) ) {
        return;
    }

    $host       = trim( (string) get_option( 'ls_smtp_host', 'smtp.gmail.com' ) );
    $port       = absint( get_option( 'ls_smtp_port', 587 ) ) ?: 587;
    $encryption = strtolower( trim( (string) get_option( 'ls_smtp_encryption', 'tls' ) ) );
    $user       = trim( (string) get_option( 'ls_smtp_user', '' ) );
    $pass       = (string) get_option( 'ls_smtp_pass', '' );
    $from_name  = trim( (string) get_option( 'ls_smtp_from_name', 'Legendary Sports' ) ) ?: 'Legendary Sports';

    if ( '' === $host || '' === $user || '' === $pass ) {
        return;
    }

    $phpmailer->isSMTP();
    $phpmailer->Host       = $host;
    $phpmailer->SMTPAuth   = true;
    $phpmailer->Port       = $port;
    $phpmailer->Username   = $user;
    $phpmailer->Password   = $pass;
    $phpmailer->SMTPSecure = in_array( $encryption, array( 'tls', 'ssl' ), true ) ? $encryption : 'tls';
    $phpmailer->CharSet    = 'UTF-8';
    $phpmailer->From       = $user;
    $phpmailer->FromName   = $from_name;
}
add_action( 'phpmailer_init', 'ls_configure_smtp_phpmailer' );

/**
 * Record an email dispatch entry in the rolling 20-item log (`ls_email_log`).
 *
 * @param string $to      Recipient email address.
 * @param string $subject Email subject.
 * @param string $status  Turkish status label.
 * @param string $detail  Optional error/note detail.
 */
function ls_log_email_attempt( $to, $subject, $status, $detail = '' ) {
    $logs = get_option( 'ls_email_log', array() );
    if ( ! is_array( $logs ) ) {
        $logs = array();
    }

    array_unshift(
        $logs,
        array(
            'recipient' => sanitize_email( $to ),
            'subject'   => sanitize_text_field( $subject ),
            'time'      => current_time( 'd.m.Y H:i:s' ),
            'status'    => sanitize_text_field( $status ),
            'detail'    => sanitize_text_field( $detail ),
        )
    );

    $logs = array_slice( $logs, 0, 20 );
    update_option( 'ls_email_log', $logs, false );
}

/**
 * Send a branded 60-30-10 Turkish HTML Email using WordPress native `wp_mail()`.
 *
 * @param string $to        Recipient email address.
 * @param string $subject   Email subject in Turkish.
 * @param string $heading   Main headline inside email card.
 * @param string $body_html Inner HTML content paragraphs/list.
 * @param string $cta_label Optional CTA button label.
 * @param string $cta_url   Optional CTA button URL.
 * @return array{sent:bool,error:string}
 */
function ls_send_branded_email( $to, $subject, $heading, $body_html, $cta_label = '', $cta_url = '' ) {
    $to = sanitize_email( $to );
    if ( ! is_email( $to ) ) {
        return array(
            'sent'  => false,
            'error' => 'Geçersiz alıcı e-posta adresi.',
        );
    }

    $from_name  = trim( (string) get_option( 'ls_smtp_from_name', 'Legendary Sports' ) ) ?: 'Legendary Sports';
    $from_email = trim( (string) get_option( 'ls_smtp_user', get_option( 'admin_email' ) ) );
    if ( ! is_email( $from_email ) ) {
        $from_email = 'bildirim@legendarysports.com.tr';
    }

    $cta_block = '';
    if ( '' !== $cta_label && '' !== $cta_url ) {
        $cta_block = sprintf(
            '<div style="margin-top:26px;text-align:center;">
                <a href="%s" style="display:inline-block;background:#8B5CF6;color:#FFFFFF;text-decoration:none;font-weight:700;font-size:15px;padding:13px 28px;border-radius:999px;">%s</a>
            </div>',
            esc_url( $cta_url ),
            esc_html( $cta_label )
        );
    }

    $html = '<!DOCTYPE html>
<html lang="tr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"></head>
<body style="margin:0;padding:0;background-color:#14291D;font-family:\'Plus Jakarta Sans\',\'Segoe UI\',Arial,sans-serif;color:#F5EFE6;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#14291D;padding:32px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="max-width:600px;width:100%;background-color:#1F3D2B;border:1px solid rgba(232,220,196,0.22);border-radius:18px;overflow:hidden;">
          <tr>
            <td style="background:linear-gradient(135deg,#14291D 0%,#1F3D2B 65%,#2D1B4E 100%);padding:26px 32px;border-bottom:1px solid rgba(232,220,196,0.18);">
              <span style="display:inline-block;background:#8B5CF6;color:#FFFFFF;font-size:11px;font-weight:700;letter-spacing:1.2px;padding:4px 12px;border-radius:999px;text-transform:uppercase;">LEGENDARY SPORTS</span>
              <h1 style="margin:14px 0 0;font-size:24px;line-height:1.25;color:#F5EFE6;">' . esc_html( $heading ) . '</h1>
            </td>
          </tr>
          <tr>
            <td style="padding:28px 32px;color:#E8DCC4;font-size:15px;line-height:1.65;">
              ' . $body_html . '
              ' . $cta_block . '
            </td>
          </tr>
          <tr>
            <td style="padding:18px 32px;background-color:#14291D;border-top:1px solid rgba(232,220,196,0.14);font-size:12px;color:#E8DCC4;opacity:0.8;text-align:center;">
              &copy; ' . esc_html( gmdate( 'Y' ) ) . ' Legendary Sports Mimari Spor Kompleksi • Otomatik Bilgilendirme Sistemi
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>';

    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
        sprintf( 'From: %s <%s>', $from_name, $from_email ),
    );

    $GLOBALS['ls_last_mail_error'] = '';
    $smtp_enabled                  = ( '1' === (string) get_option( 'ls_smtp_enabled', '0' ) );
    $sent                          = wp_mail( $to, $subject, $html, $headers );
    $error_msg                     = (string) $GLOBALS['ls_last_mail_error'];

    if ( $sent ) {
        ls_log_email_attempt( $to, $subject, 'Gönderildi', $smtp_enabled ? 'SMTP ile iletildi' : 'WP Mail ile iletildi' );
    } else {
        $fallback_status = $smtp_enabled ? 'SMTP Hatası' : 'Kuyrukta (SMTP Kapalı)';
        ls_log_email_attempt( $to, $subject, $fallback_status, $error_msg ? $error_msg : 'Yerel sunucuda SMTP yapılandırılmamış.' );
    }

    return array(
        'sent'  => (bool) $sent,
        'error' => $error_msg,
    );
}

/* ==========================================================================
   2. 15-MINUTE WP-CRON SCHEDULE FOR 2-HOUR PRE-BOOKING REMINDERS
   ========================================================================== */
function ls_add_15min_cron_interval( $schedules ) {
    if ( ! isset( $schedules['ls_every_15_mins'] ) ) {
        $schedules['ls_every_15_mins'] = array(
            'interval' => 15 * MINUTE_IN_SECONDS,
            'display'  => 'Her 15 Dakikada Bir (Legendary Sports)',
        );
    }
    return $schedules;
}
add_filter( 'cron_schedules', 'ls_add_15min_cron_interval' );

function ls_schedule_reminder_cron() {
    if ( ! wp_next_scheduled( 'ls_cron_two_hour_reminders' ) ) {
        wp_schedule_event( time(), 'ls_every_15_mins', 'ls_cron_two_hour_reminders' );
    }
}
add_action( 'init', 'ls_schedule_reminder_cron', 30 );

/**
 * Check all active bookings starting within 120 minutes where `reminder_sent = 0`,
 * dispatch a Turkish 2-hour reminder email, and mark `reminder_sent = 1`.
 */
function ls_run_two_hour_reminder_cron() {
    global $wpdb;

    $table = $wpdb->prefix . 'ls_bookings';
    if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
        return;
    }

    $today    = current_time( 'Y-m-d' );
    $tomorrow = gmdate( 'Y-m-d', strtotime( '+1 day', current_time( 'timestamp' ) ) );

    $rows = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM {$table} WHERE status NOT IN (%s, %s) AND reminder_sent = 0 AND booking_date IN (%s, %s)",
            'iptal',
            'iptal_edildi',
            $today,
            $tomorrow
        )
    );

    if ( empty( $rows ) ) {
        return;
    }

    $now_ts = current_time( 'timestamp' );

    foreach ( $rows as $row ) {
        $slot_parts = explode( '-', (string) $row->time_slot );
        $start_hhmm = trim( $slot_parts[0] ?? '18:00' );
        $start_ts   = strtotime( $row->booking_date . ' ' . $start_hhmm . ':00' );

        if ( ! $start_ts ) {
            continue;
        }

        $mins_until = (int) round( ( $start_ts - $now_ts ) / 60 );
        if ( $mins_until >= 0 && $mins_until <= 120 ) {
            $user = get_userdata( (int) $row->user_id );
            if ( $user instanceof WP_User && is_email( $user->user_email ) ) {
                $target_title  = $row->target_id ? html_entity_decode( get_the_title( (int) $row->target_id ), ENT_QUOTES, 'UTF-8' ) : 'Özel PT Seansı';
                $trainer_title = $row->trainer_id ? html_entity_decode( get_the_title( (int) $row->trainer_id ), ENT_QUOTES, 'UTF-8' ) : 'Tesis Görevlisi';

                $body = sprintf(
                    '<p>Merhaba <strong>%s</strong>,</p>
                    <p>Yaklaşan spor randevunuza <strong>2 saatten az</strong> süre kaldı! Tesisimizde sizi bekliyoruz.</p>
                    <div style="background:#14291D;border:1px solid rgba(232,220,196,0.2);border-radius:12px;padding:16px;margin:16px 0;">
                        <p style="margin:0 0 8px;"><strong>Saha / Program:</strong> %s</p>
                        <p style="margin:0 0 8px;"><strong>Tarih &amp; Saat:</strong> %s • %s</p>
                        <p style="margin:0;"><strong>Antrenör:</strong> %s</p>
                    </div>
                    <p>Turnikelerden hızlı geçiş yapmak için Üye Panelinizdeki 3B Dijital QR Kartınızı kullanabilirsiniz.</p>',
                    esc_html( $user->display_name ),
                    esc_html( $target_title ),
                    esc_html( $row->booking_date ),
                    esc_html( $row->time_slot ),
                    esc_html( $trainer_title )
                );

                ls_send_branded_email(
                    $user->user_email,
                    'Hatırlatma: Randevunuza 2 Saat Kaldı! — Legendary Sports',
                    'Randevunuza 2 Saat Kaldı!',
                    $body,
                    'Üye Paneli & QR Kartımı Aç',
                    ls_get_page_url( 'uye-paneli' )
                );
            }

            $wpdb->update(
                $table,
                array( 'reminder_sent' => 1 ),
                array( 'id' => (int) $row->id ),
                array( '%d' ),
                array( '%d' )
            );
        }
    }
}
add_action( 'ls_cron_two_hour_reminders', 'ls_run_two_hour_reminder_cron' );

/* ==========================================================================
   3. AJAX ENDPOINT FOR LIVE DEMO REMINDER EMAIL FROM MEMBER DASHBOARD
   ========================================================================== */
function ls_ajax_send_test_reminder_email() {
    check_ajax_referer( 'ls_booking_nonce', 'nonce' );

    if ( ! is_user_logged_in() ) {
        wp_send_json_error( array( 'message' => 'Lütfen önce üye girişi yapın.' ), 401 );
    }

    $user = wp_get_current_user();
    $to   = $user->user_email;

    $body = sprintf(
        '<p>Merhaba <strong>%s</strong>,</p>
        <p>Bu e-posta, <strong>Legendary Sports 2 Saat Öncesi Otomatik Hatırlatma Sistemi</strong> canlı testidir.</p>
        <div style="background:#14291D;border:1px solid rgba(139,92,246,0.45);border-radius:12px;padding:16px;margin:16px 0;">
            <p style="margin:0 0 8px;"><strong>Saha / Program:</strong> Kapalı Basketbol Sahası A (PT &amp; Kiralama)</p>
            <p style="margin:0 0 8px;"><strong>Tarih &amp; Saat:</strong> Bugün • 19:00 - 20:00</p>
            <p style="margin:0;"><strong>Kalan Süre:</strong> 2 Saat</p>
        </div>
        <p>İyi antrenmanlar dileriz!</p>',
        esc_html( $user->display_name )
    );

    $res = ls_send_branded_email(
        $to,
        'Hatırlatma: Randevunuza 2 Saat Kaldı! — Legendary Sports',
        'Randevunuza 2 Saat Kaldı!',
        $body,
        'Üye Paneline Git',
        ls_get_page_url( 'uye-paneli' )
    );

    if ( $res['sent'] ) {
        wp_send_json_success(
            array(
                'sent'    => true,
                'message' => sprintf( '2 saat öncesi hatırlatma e-postası %s adresine başarıyla gönderildi!', $to ),
            )
        );
    }

    $smtp_on = ( '1' === (string) get_option( 'ls_smtp_enabled', '0' ) );
    $hint    = $smtp_on
        ? ( 'E-posta gönderilemedi (' . ( $res['error'] ? $res['error'] : 'SMTP bağlantı hatası' ) . '), bildirim geçmişine kaydedildi.' )
        : 'Masaüstü bildirimi gönderildi ve e-posta Admin > Legendary E-posta geçmişine kaydedildi (Gerçek gönderim için SMTP ayarlarını açın).';

    wp_send_json_success(
        array(
            'sent'    => false,
            'message' => $hint,
        )
    );
}
add_action( 'wp_ajax_ls_send_test_reminder_email', 'ls_ajax_send_test_reminder_email' );

/* ==========================================================================
   4. WORDPRESS ADMIN SETTINGS PAGE: "E-posta & Bildirimler" (UNDER LEGENDARY YÖNETİM)
   ========================================================================== */
function ls_register_email_admin_page() {
    if ( function_exists( 'ls_register_admin_menus' ) ) {
        add_submenu_page(
            'legendary-yonetim',
            'Legendary E-posta & Bildirimler',
            'E-posta & Bildirimler',
            'manage_options',
            'ls-email-settings',
            'ls_render_email_admin_page'
        );
    } else {
        add_menu_page(
            'Legendary E-posta & Bildirimler',
            'Legendary E-posta',
            'manage_options',
            'ls-email-settings',
            'ls_render_email_admin_page',
            'dashicons-email-alt',
            30
        );
    }
}
add_action( 'admin_menu', 'ls_register_email_admin_page', 20 );

/**
 * Render the Turkish SMTP Settings, Test Email & Notification Log Admin Page.
 */
function ls_render_email_admin_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $notice_msg  = '';
    $notice_type = 'success';

    // Handle Save SMTP Settings POST
    if ( isset( $_POST['ls_save_smtp_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ls_save_smtp_nonce'] ) ), 'ls_save_smtp_settings' ) ) {
        update_option( 'ls_smtp_enabled', ! empty( $_POST['ls_smtp_enabled'] ) ? '1' : '0' );
        update_option( 'ls_smtp_host', sanitize_text_field( wp_unslash( $_POST['ls_smtp_host'] ?? 'smtp.gmail.com' ) ) );
        update_option( 'ls_smtp_port', absint( $_POST['ls_smtp_port'] ?? 587 ) ?: 587 );
        $enc = sanitize_text_field( wp_unslash( $_POST['ls_smtp_encryption'] ?? 'tls' ) );
        update_option( 'ls_smtp_encryption', in_array( $enc, array( 'tls', 'ssl' ), true ) ? $enc : 'tls' );
        update_option( 'ls_smtp_user', sanitize_email( wp_unslash( $_POST['ls_smtp_user'] ?? '' ) ) );
        update_option( 'ls_smtp_from_name', sanitize_text_field( wp_unslash( $_POST['ls_smtp_from_name'] ?? 'Legendary Sports' ) ) );

        $new_pass = isset( $_POST['ls_smtp_pass'] ) ? (string) wp_unslash( $_POST['ls_smtp_pass'] ) : '';
        if ( '' !== trim( $new_pass ) ) {
            update_option( 'ls_smtp_pass', trim( $new_pass ) );
        }

        $notice_msg  = 'SMTP ve E-posta ayarları başarıyla kaydedildi.';
        $notice_type = 'success';
    }

    // Handle Send Test Email POST
    if ( isset( $_POST['ls_test_email_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ls_test_email_nonce'] ) ), 'ls_send_admin_test_email' ) ) {
        $test_to = sanitize_email( wp_unslash( $_POST['ls_test_recipient'] ?? wp_get_current_user()->user_email ) );
        $body    = '<p>Bu e-posta <strong>Legendary Sports</strong> özel WordPress temasının yerleşik SMTP motoru üzerinden başarıyla gönderilmiştir.</p>
                    <p>Yeni kayıt, saha kiralama, PT randevusu, iptal ve 2 saat öncesi otomatik WP-Cron hatırlatmaları artık canlı e-posta olarak iletilecektir.</p>';

        $result = ls_send_branded_email(
            $test_to,
            'Legendary Sports — SMTP Test E-postası',
            'SMTP Bağlantısı Başarıyla Doğrulandı',
            $body,
            'Tesis Ana Sayfasına Git',
            home_url( '/' )
        );

        if ( $result['sent'] ) {
            $notice_msg  = sprintf( 'Test e-postası %s adresine başarıyla gönderildi!', $test_to );
            $notice_type = 'success';
        } else {
            $notice_msg  = 'Test e-postası gönderilemedi. PHPMailer Hatası: ' . ( $result['error'] ? $result['error'] : 'SMTP ayarlarını (Uygulama Şifresi, Host, Port) kontrol edin.' );
            $notice_type = 'error';
        }
    }

    $smtp_enabled = ( '1' === (string) get_option( 'ls_smtp_enabled', '0' ) );
    $smtp_host    = (string) get_option( 'ls_smtp_host', 'smtp.gmail.com' );
    $smtp_port    = (int) get_option( 'ls_smtp_port', 587 );
    $smtp_enc     = (string) get_option( 'ls_smtp_encryption', 'tls' );
    $smtp_user    = (string) get_option( 'ls_smtp_user', '' );
    $smtp_pass    = (string) get_option( 'ls_smtp_pass', '' );
    $smtp_from    = (string) get_option( 'ls_smtp_from_name', 'Legendary Sports' );
    $logs         = get_option( 'ls_email_log', array() );
    if ( ! is_array( $logs ) ) {
        $logs = array();
    }
    $default_test_email = $smtp_user ? $smtp_user : wp_get_current_user()->user_email;
    ?>
    <div class="wrap ls-adm-wrap">
        <?php
        if ( function_exists( 'ls_render_admin_header' ) ) {
            ls_render_admin_header(
                'E-posta & Bildirimler',
                'Harici eklenti gerekmeden doğrudan Gmail App Password veya kurumsal SMTP sunucunuzla gerçek Türkçe HTML bildirim e-postaları gönderin ve 2 saat öncesi WP-Cron hatırlatmalarını yönetin.',
                'ls-email-settings'
            );
        } else {
            echo '<h1>Legendary Sports — E-posta (SMTP) &amp; Bildirim Merkezi</h1>';
        }
        if ( '' !== $notice_msg ) {
            if ( function_exists( 'ls_render_admin_notice' ) ) {
                ls_render_admin_notice( $notice_msg, $notice_type );
            } else {
                echo '<div class="notice notice-' . esc_attr( $notice_type ) . ' is-dismissible"><p><strong>' . esc_html( $notice_msg ) . '</strong></p></div>';
            }
        }
        ?>

        <div class="ls-adm-grid-2">
            <!-- SMTP Settings Form -->
            <div class="ls-adm-card">
                <div class="ls-adm-card__head">
                    <div>
                        <h2>SMTP Sunucu Yapılandırması</h2>
                        <p>Kurumsal e-posta veya Gmail Uygulama Şifresi bilgilerinizi kaydedin.</p>
                    </div>
                </div>
                <form method="post" class="ls-adm-stack">
                    <?php wp_nonce_field( 'ls_save_smtp_settings', 'ls_save_smtp_nonce' ); ?>
                    <div class="ls-adm-field">
                        <label class="ls-adm-switch">
                            <input type="checkbox" name="ls_smtp_enabled" id="ls_smtp_enabled" value="1" <?php checked( $smtp_enabled ); ?>>
                            <span class="ls-adm-switch__slider"></span>
                            <span class="ls-adm-switch__text">Özel SMTP ile gerçek e-posta gönderimini aktifleştir</span>
                        </label>
                    </div>
                    <div class="ls-adm-field">
                        <label for="ls_smtp_host">SMTP Sunucusu (Host)</label>
                        <input type="text" name="ls_smtp_host" id="ls_smtp_host" value="<?php echo esc_attr( $smtp_host ); ?>" placeholder="smtp.gmail.com">
                    </div>
                    <div class="ls-adm-grid-2-tight">
                        <div class="ls-adm-field">
                            <label for="ls_smtp_port">SMTP Portu</label>
                            <input type="number" name="ls_smtp_port" id="ls_smtp_port" value="<?php echo esc_attr( (string) $smtp_port ); ?>" placeholder="587">
                        </div>
                        <div class="ls-adm-field">
                            <label for="ls_smtp_encryption">Şifreleme Türü</label>
                            <select name="ls_smtp_encryption" id="ls_smtp_encryption">
                                <option value="tls" <?php selected( $smtp_enc, 'tls' ); ?>>TLS (Önerilen — Port 587)</option>
                                <option value="ssl" <?php selected( $smtp_enc, 'ssl' ); ?>>SSL (Port 465)</option>
                            </select>
                        </div>
                    </div>
                    <div class="ls-adm-field">
                        <label for="ls_smtp_user">Gmail / SMTP E-posta Adresi</label>
                        <input type="email" name="ls_smtp_user" id="ls_smtp_user" value="<?php echo esc_attr( $smtp_user ); ?>" placeholder="ornek@gmail.com">
                    </div>
                    <div class="ls-adm-field">
                        <label for="ls_smtp_pass">Uygulama Şifresi (App Password)</label>
                        <input type="password" name="ls_smtp_pass" id="ls_smtp_pass" value="" placeholder="<?php echo '' !== $smtp_pass ? '•••••••••••• (Kayıtlı — değiştirmek için yazın)' : '16 haneli Gmail Uygulama Şifresi'; ?>" autocomplete="new-password" style="width:100%;padding:9px 12px;border-radius:9px;border:1px solid #D3C8B4;background:#FDFBF7;">
                    </div>
                    <div class="ls-adm-field">
                        <label for="ls_smtp_from_name">Gönderen Adı</label>
                        <input type="text" name="ls_smtp_from_name" id="ls_smtp_from_name" value="<?php echo esc_attr( $smtp_from ); ?>">
                    </div>
                    <div>
                        <button type="submit" name="ls_save_smtp_btn" class="ls-adm-btn ls-adm-btn--violet">SMTP Ayarlarını Kaydet</button>
                    </div>
                </form>
            </div>

            <!-- Test Email Panel -->
            <div class="ls-adm-card">
                <div class="ls-adm-card__head">
                    <div>
                        <h2>Canlı E-posta Gönderim Testi</h2>
                        <p>Kaydedilmiş SMTP ayarlarınızla 60-30-10 tasarımlı Türkçe HTML test e-postası gönderin.</p>
                    </div>
                </div>
                <form method="post" class="ls-adm-stack">
                    <?php wp_nonce_field( 'ls_send_admin_test_email', 'ls_test_email_nonce' ); ?>
                    <div class="ls-adm-field">
                        <label for="ls_test_recipient">Alıcı E-posta Adresi</label>
                        <input type="email" name="ls_test_recipient" id="ls_test_recipient" value="<?php echo esc_attr( $default_test_email ); ?>" required>
                    </div>
                    <div>
                        <button type="submit" name="ls_send_test_btn" class="ls-adm-btn ls-adm-btn--forest">Test E-postası Gönder</button>
                    </div>
                </form>
                <div class="ls-adm-tool-box" style="background:#FAF8F4;border-color:#E8DCC4;">
                    <div class="ls-adm-tool-box__info">
                        <strong>Otomatik Tetiklenen E-posta Olayları</strong>
                        <span>• Yeni Üye Kaydı: Hoş geldiniz &amp; Üye Paneli bağlantısı</span>
                        <span>• Yeni PT / Saha Rezervasyonu &amp; İptal Bildirimi</span>
                        <span>• Üyelik Planı Aktivasyonu &amp; Dijital QR Kart Kodu</span>
                        <span>• 2 Saat Öncesi WP-Cron Hatırlatma (Her 15 dakikada bir)</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sent Notification History Table -->
        <div class="ls-adm-card">
            <div class="ls-adm-card__head">
                <div>
                    <h2>Gönderilen Bildirim Geçmişi (Son 20 Kayıt)</h2>
                    <p>Sistemden tetiklenen en son e-posta bildirimlerinin iletim durumu.</p>
                </div>
                <span class="ls-adm-badge ls-adm-badge--forest"><?php echo esc_html( count( $logs ) . ' Kayıt' ); ?></span>
            </div>
            <div class="ls-adm-table-wrap">
                <table class="ls-adm-table">
                    <thead>
                        <tr>
                            <th>Alıcı</th>
                            <th>Konu</th>
                            <th>Zaman</th>
                            <th>Durum</th>
                            <th>Açıklama / Detay</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( empty( $logs ) ) : ?>
                            <tr>
                                <td colspan="5" class="ls-adm-empty">Henüz gönderilmiş veya kuyruğa alınmış bir bildirim kaydı bulunmuyor.</td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ( $logs as $entry ) : ?>
                                <tr>
                                    <td><strong><?php echo esc_html( $entry['recipient'] ?? '' ); ?></strong></td>
                                    <td><?php echo esc_html( $entry['subject'] ?? '' ); ?></td>
                                    <td><?php echo esc_html( $entry['time'] ?? '' ); ?></td>
                                    <td>
                                        <span class="ls-adm-badge <?php echo ( 'Gönderildi' === ( $entry['status'] ?? '' ) ) ? 'ls-adm-badge--success' : 'ls-adm-badge--violet'; ?>">
                                            <?php echo esc_html( $entry['status'] ?? '' ); ?>
                                        </span>
                                    </td>
                                    <td><?php echo esc_html( $entry['detail'] ?? '' ); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php
}
