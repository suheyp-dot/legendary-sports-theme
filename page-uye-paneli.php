<?php
/**
 * Template Name: Üye Paneli
 *
 * Luxury Turkish Member Portal (`page-uye-paneli.php`):
 * - 3D-Tilt Digital Membership Card (Apple Wallet Style) with pure-JS scannable QR Code
 * - Active Membership Plan summary & quick upgrade CTA
 * - Rezervasyonlarım (My Bookings) list with live AJAX "İptal Et" button
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;

if ( ! is_user_logged_in() ) {
    wp_safe_redirect( ls_get_page_url( 'giris-yap' ) );
    exit;
}

$ls_user        = wp_get_current_user();
$ls_is_admin    = current_user_can( 'manage_options' );
$ls_membership  = function_exists( 'ls_get_user_active_membership' ) ? ls_get_user_active_membership( $ls_user->ID ) : null;
$ls_bookings    = function_exists( 'ls_get_user_bookings' ) ? ls_get_user_bookings( $ls_user->ID, 25 ) : array();
$ls_checkins    = function_exists( 'ls_get_user_checkins' ) ? ls_get_user_checkins( $ls_user->ID, 10 ) : array();
$ls_my_rank     = function_exists( 'ls_get_user_leaderboard_rank' ) ? ls_get_user_leaderboard_rank( $ls_user->ID ) : null;
$ls_phone       = get_user_meta( $ls_user->ID, 'ls_phone', true );
$ls_fav_sport  = get_user_meta( $ls_user->ID, 'ls_favorite_sport', true );
$ls_qr_token   = $ls_membership ? $ls_membership->qr_code_token : ( 'LS-UYE-' . $ls_user->ID . '-2026' );
$ls_week_key   = 'ls_streak_' . current_time( 'o_W' );
$ls_streak_days = get_user_meta( $ls_user->ID, $ls_week_key, true );
if ( ! is_array( $ls_streak_days ) ) {
    $ls_streak_days = array();
}
$ls_today_idx  = max( 0, min( 6, (int) current_time( 'N' ) - 1 ) );
$ls_day_labels = array( 'Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt', 'Paz' );

get_header();
?>

<section class="ls-section">
    <div class="ls-container ls-flex-col ls-gap-lg">
        <?php if ( $ls_is_admin ) : ?>
            <div class="ls-admin-role-banner" role="region" aria-label="Yönetici Hesap Bildirimi">
                <div class="ls-flex-col" style="gap: 0.25rem;">
                    <span class="ls-role-badge ls-role-badge--admin" style="width: fit-content;">YÖNETİCİ YETKİSİ</span>
                    <strong style="color: #FFFFFF; font-size: 1.05rem;">Yönetici hesabı ile görüntülüyorsunuz</strong>
                    <span style="font-size: 0.86rem; color: var(--ls-secondary);">
                        Üye deneyimini test edebilir veya tek tıkla tam yetkili tesis kontrol merkezine ve canlı QR turnike okuyucusuna geçebilirsiniz.
                    </span>
                </div>
                <div class="ls-flex-wrap" style="gap: 0.65rem;">
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=legendary-yonetim' ) ); ?>" class="ls-btn ls-btn--primary ls-btn--sm">
                        Legendary Yönetim &rarr;
                    </a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=legendary-turnike' ) ); ?>" class="ls-btn ls-btn--secondary ls-btn--sm">
                        QR Turnike Kontrol
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <?php if ( isset( $_GET['kayit'] ) && 'basarili' === $_GET['kayit'] ) : ?>
            <div class="ls-alert ls-alert--success" role="status">
                <span>Aramıza hoş geldiniz! Legendary Sports üyeliğiniz ve 3B Dijital QR Kartınız başarıyla oluşturuldu.</span>
            </div>
        <?php elseif ( isset( $_GET['abonelik'] ) && 'aktif' === $_GET['abonelik'] ) : ?>
            <div class="ls-alert ls-alert--success" role="status">
                <span>Yeni üyelik planınız ve turnike geçiş QR kodunuz başarıyla güncellendi!</span>
            </div>
        <?php elseif ( isset( $_GET['giris'] ) && 'basarili' === $_GET['giris'] ) : ?>
            <div class="ls-alert ls-alert--info" role="status">
                <span>Hoş geldiniz, <strong><?php echo esc_html( $ls_user->display_name ); ?></strong>. Üye panelinize başarıyla giriş yaptınız.</span>
            </div>
        <?php endif; ?>

        <!-- Dashboard Header -->
        <div class="ls-glass-panel ls-dashboard-header">
            <div class="ls-flex-col ls-gap-xs">
                <div class="ls-flex-wrap">
                    <span class="ls-badge ls-badge--accent">ÜYE KONTROL PANELİ</span>
                    <?php if ( $ls_membership ) : ?>
                        <span class="ls-badge ls-badge--success">Üyelik Durumu: Aktif</span>
                    <?php else : ?>
                        <span class="ls-badge">Standart Hesap</span>
                    <?php endif; ?>
                </div>
                <h1>Merhaba, <?php echo esc_html( $ls_user->display_name ); ?></h1>
                <p>
                    E-Posta: <strong><?php echo esc_html( $ls_user->user_email ); ?></strong>
                    <?php if ( $ls_phone ) : ?>
                        &nbsp;|&nbsp; Telefon: <strong><?php echo esc_html( $ls_phone ); ?></strong>
                    <?php endif; ?>
                    <?php if ( $ls_fav_sport && function_exists( 'ls_get_sport_label' ) ) : ?>
                        &nbsp;|&nbsp; Favori Branş: <strong><?php echo esc_html( ls_get_sport_label( $ls_fav_sport ) ); ?></strong>
                    <?php endif; ?>
                </p>
            </div>

            <div class="ls-flex-wrap">
                <a href="<?php echo esc_url( ls_get_page_url( 'pt-paketler' ) ); ?>" class="ls-btn ls-btn--primary">
                    Yeni PT Randevusu Al
                </a>
                <a href="<?php echo esc_url( ls_get_page_url( 'salonlar-ve-kiralama' ) ); ?>" class="ls-btn ls-btn--secondary">
                    Saha / Kort Kirala
                </a>
                <?php if ( ! function_exists( 'ls_is_feature_enabled' ) || ls_is_feature_enabled( 'health_lab' ) ) : ?>
                    <a href="<?php echo esc_url( home_url( '/#ls-health-lab-section' ) ); ?>" class="ls-btn ls-btn--outline">
                        Kalori &amp; Sağlık Lab
                    </a>
                <?php endif; ?>
                <button type="button" id="ls-test-reminder-btn" class="ls-btn ls-btn--outline" style="border-color: var(--ls-accent); color: #DDD6FE;">
                    2 Saat Öncesi Hatırlatıcıyı Test Et
                </button>
                <a href="<?php echo esc_url( ls_get_logout_url() ); ?>" class="ls-btn ls-btn--ghost">
                    Çıkış Yap
                </a>
            </div>
        </div>

        <!-- 3D-Tilt Digital Membership Card (Apple Wallet Style) & Active Plan Details -->
        <div class="ls-grid-2" style="align-items: start;">
            <div class="ls-flex-col ls-gap-md">
                <div class="ls-wallet-stage" style="perspective: 1200px;">
                    <div
                        class="ls-qr-card ls-wallet-card"
                        id="ls-digital-membership-card"
                        aria-label="3B Dijital QR Üyelik Kartı"
                        style="transform-style: preserve-3d; transition: transform 180ms var(--ease-out);"
                    >
                        <div class="ls-flex-between" style="flex-wrap: wrap;">
                            <div class="ls-flex-col">
                                <span style="font-size: 0.74rem; letter-spacing: 0.14em; text-transform: uppercase; color: var(--ls-secondary);">
                                    LEGENDARY SPORTS • APPLE WALLET PASS
                                </span>
                                <strong style="font-size: 1.35rem; color: var(--ls-text-light);">
                                    3B DİJİTAL ÜYELİK KARTI
                                </strong>
                            </div>
                            <span class="ls-badge <?php echo $ls_membership ? 'ls-badge--success' : 'ls-badge--accent'; ?>">
                                <?php echo esc_html( $ls_membership ? 'Aktif Üye' : 'Plan Seçilmedi' ); ?>
                            </span>
                        </div>

                        <div class="ls-flex-between" style="align-items: flex-end; flex-wrap: wrap; gap: 1.25rem;">
                            <div class="ls-flex-col ls-gap-xs">
                                <div>
                                    <span style="font-size: 0.72rem; letter-spacing: 0.08em; color: var(--ls-text-muted); display: block;">ÜYE ADI SOYADI</span>
                                    <strong style="font-size: 1.45rem; color: var(--ls-text-light);"><?php echo esc_html( $ls_user->display_name ); ?></strong>
                                </div>

                                <div>
                                    <span style="font-size: 0.72rem; letter-spacing: 0.08em; color: var(--ls-text-muted); display: block;">AKTİF PLAN &amp; BRANŞ</span>
                                    <strong style="font-size: 0.95rem; color: var(--ls-secondary);">
                                        <?php echo esc_html( $ls_membership ? $ls_membership->plan_name . ' • ' . $ls_membership->sport_branch : 'Henüz Aktif Abonelik Yok' ); ?>
                                    </strong>
                                </div>

                                <div class="ls-flex-wrap" style="gap: 1.25rem; margin-top: 0.25rem;">
                                    <div>
                                        <span style="font-size: 0.7rem; color: var(--ls-text-muted); display: block;">BAŞLANGIÇ</span>
                                        <strong style="font-size: 0.85rem; color: var(--ls-text-light);">
                                            <?php echo esc_html( $ls_membership ? $ls_membership->start_date : current_time( 'Y-m-d' ) ); ?>
                                        </strong>
                                    </div>
                                    <div>
                                        <span style="font-size: 0.7rem; color: var(--ls-text-muted); display: block;">BİTİŞ TARİHİ</span>
                                        <strong style="font-size: 0.85rem; color: var(--ls-text-light);">
                                            <?php echo esc_html( $ls_membership ? $ls_membership->end_date : '—' ); ?>
                                        </strong>
                                    </div>
                                </div>
                            </div>

                            <!-- Pure Client-Side Scannable SVG QR Code -->
                            <div class="ls-flex-col" style="align-items: center; gap: 0.45rem;">
                                <div
                                    id="ls-client-qr-mount"
                                    class="ls-qr-box"
                                    data-qr-token="<?php echo esc_attr( $ls_qr_token ); ?>"
                                    aria-label="Turnike Geçiş QR Kodu"
                                ></div>
                                <code style="font-size: 0.74rem; color: var(--ls-secondary); letter-spacing: 0.04em;">
                                    <?php echo esc_html( $ls_qr_token ); ?>
                                </code>
                                <button
                                    type="button"
                                    id="ls-copy-qr-btn"
                                    class="ls-btn ls-btn--secondary ls-btn--sm"
                                    data-qr-copy="<?php echo esc_attr( $ls_qr_token ); ?>"
                                    style="font-size: 0.74rem; padding: 0.35rem 0.85rem;"
                                >
                                    QR Kodunu Kopyala
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ( ! $ls_membership ) : ?>
                    <div class="ls-card" style="border-color: var(--ls-accent);">
                        <h3>Henüz Aktif Bir Üyelik Planınız Bulunmuyor</h3>
                        <p style="font-size: 0.9rem;">
                            Tüm açık ve kapalı tesis olanaklarımıza sınırsız erişmek ve QR kartınızı aktifleştirmek için hemen bir üyelik planı seçin.
                        </p>
                        <a href="<?php echo esc_url( ls_get_page_url( 'uyelik-planlari' ) ); ?>" class="ls-btn ls-btn--primary">
                            Üyelik Planlarını İncele &amp; Abone Ol
                        </a>
                    </div>
                <?php else : ?>
                    <div class="ls-card" style="padding: 1.35rem;">
                        <div class="ls-flex-between" style="flex-wrap: wrap;">
                            <div class="ls-flex-col" style="gap: 0.2rem;">
                                <span style="font-size: 0.78rem; color: var(--ls-text-muted);">AKTİF ABONELİK ÖZETİ</span>
                                <strong style="color: var(--ls-text-light);"><?php echo esc_html( $ls_membership->plan_name ); ?></strong>
                                <span style="font-size: 0.85rem; color: var(--ls-secondary);">
                                    Süre: <?php echo esc_html( $ls_membership->duration_months . ' Ay' ); ?> &nbsp;|&nbsp;
                                    Tutar: <?php echo esc_html( number_format( (float) $ls_membership->price, 0, ',', '.' ) . ' ₺' ); ?>
                                </span>
                            </div>
                            <a href="<?php echo esc_url( ls_get_page_url( 'uyelik-planlari' ) ); ?>" class="ls-btn ls-btn--outline ls-btn--sm">
                                Planı Değiştir / Uzat
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ( is_array( $ls_my_rank ) ) : ?>
                    <?php
                    $ls_r_num   = (int) $ls_my_rank['rank'];
                    $ls_r_class = $ls_r_num <= 3 ? ( 'ls-lb-rank--' . $ls_r_num ) : 'ls-lb-rank--other';
                    ?>
                    <!-- Compact Club Leaderboard Rank Card -->
                    <div class="ls-card ls-lb-my-card" id="ls-member-rank-card">
                        <div class="ls-flex-between" style="flex-wrap: wrap; gap: 0.75rem;">
                            <div class="ls-flex" style="align-items: center; gap: 0.85rem;">
                                <span class="ls-lb-rank <?php echo esc_attr( $ls_r_class ); ?>">
                                    #<?php echo esc_html( (string) $ls_r_num ); ?>
                                </span>
                                <div class="ls-flex-col" style="gap: 0.15rem;">
                                    <span style="font-size: 0.72rem; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: var(--ls-accent-hover);">
                                        KULÜP LİDERLİK SIRALAMAM
                                    </span>
                                    <strong style="font-size: 1.15rem; color: var(--ls-text-light);">
                                        <?php echo esc_html( number_format( (int) $ls_my_rank['points'], 0, ',', '.' ) . ' Toplam Puan' ); ?>
                                    </strong>
                                </div>
                            </div>
                            <a href="<?php echo esc_url( home_url( '/#ls-leaderboard-section' ) ); ?>" class="ls-btn ls-btn--outline ls-btn--sm">
                                İlk 5 Tablosu
                            </a>
                        </div>
                        <div class="ls-lb-pills">
                            <span class="ls-lb-pill"><?php echo esc_html( (int) $ls_my_rank['checkins'] . ' QR Giriş (+' . ( (int) $ls_my_rank['checkins'] * 10 ) . ')' ); ?></span>
                            <span class="ls-lb-pill"><?php echo esc_html( (int) $ls_my_rank['bookings'] . ' Rezervasyon (+' . ( (int) $ls_my_rank['bookings'] * 20 ) . ')' ); ?></span>
                            <span class="ls-lb-pill"><?php echo esc_html( (int) $ls_my_rank['matches'] . ' Maç (+' . ( (int) $ls_my_rank['matches'] * 15 ) . ')' ); ?></span>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Weekly Workout Streak & Digital Achievement Badges -->
                <div class="ls-card" id="ls-weekly-streak-card" data-today-idx="<?php echo esc_attr( (string) $ls_today_idx ); ?>">
                    <div class="ls-flex-between" style="flex-wrap: wrap;">
                        <div class="ls-flex-col" style="gap: 0.2rem;">
                            <span class="ls-badge ls-badge--accent">MOTİVASYON &amp; BAŞARIM</span>
                            <h3>Haftalık Antrenman Serisi</h3>
                        </div>
                        <span class="ls-badge ls-badge--success" id="ls-streak-counter-badge">
                            <?php echo esc_html( count( $ls_streak_days ) . ' / 7 Gün' ); ?>
                        </span>
                    </div>

                    <div class="ls-streak-days" role="group" aria-label="Haftalık Antrenman Günleri">
                        <?php foreach ( $ls_day_labels as $d_idx => $d_label ) : ?>
                            <?php
                            $is_done  = in_array( (string) $d_idx, $ls_streak_days, true );
                            $is_today = ( $d_idx === $ls_today_idx );
                            ?>
                            <button
                                type="button"
                                class="ls-streak-pill js-ls-streak-pill<?php echo $is_done ? ' is-done' : ''; ?><?php echo $is_today ? ' is-today' : ''; ?>"
                                data-day-index="<?php echo esc_attr( (string) $d_idx ); ?>"
                                aria-pressed="<?php echo $is_done ? 'true' : 'false'; ?>"
                            >
                                <span><?php echo esc_html( $d_label ); ?></span>
                                <small class="js-streak-mark"><?php echo $is_done ? '✓' : '•'; ?></small>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <button type="button" id="ls-complete-today-btn" class="ls-btn ls-btn--primary ls-btn--full">
                        Bugünkü Antrenmanı Tamamla
                    </button>

                    <!-- Unlockable Turkish Digital Badges -->
                    <div class="ls-flex-col" style="gap: 0.5rem;">
                        <span style="font-size: 0.76rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--ls-secondary);">
                            Dijital Başarım Rozetleri
                        </span>
                        <div class="ls-badges-row">
                            <span id="ls-ach-first" class="ls-ach-badge<?php echo count( $ls_streak_days ) >= 1 ? ' is-unlocked' : ''; ?>">
                                <span>★</span> İlk Adım
                            </span>
                            <span id="ls-ach-week" class="ls-ach-badge<?php echo count( $ls_streak_days ) >= 3 ? ' is-unlocked' : ''; ?>">
                                <span>🔥</span> Haftalık Seri
                            </span>
                            <span id="ls-ach-vip" class="ls-ach-badge<?php echo $ls_membership ? ' is-unlocked' : ''; ?>">
                                <span>◆</span> VIP Üye
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Bookings & Live QR Turnstile Check-in History -->
            <div class="ls-flex-col ls-gap-md">
                <!-- Rezervasyonlarım (My Bookings with AJAX Cancel) -->
                <div class="ls-card">
                <div class="ls-flex-between" style="flex-wrap: wrap;">
                    <div class="ls-flex-col" style="gap: 0.2rem;">
                        <span class="ls-badge ls-badge--accent">CANLI TAKVİM KAYITLARIM</span>
                        <h2>Rezervasyonlarım</h2>
                    </div>
                    <span class="ls-badge"><?php echo count( $ls_bookings ); ?> Kayıt</span>
                </div>

                <?php if ( ! empty( $ls_bookings ) ) : ?>
                    <div class="ls-flex-col ls-gap-sm">
                        <?php foreach ( $ls_bookings as $booking ) : ?>
                            <?php
                            $booking_id    = (int) $booking->id;
                            $raw_target    = $booking->target_id ? get_the_title( (int) $booking->target_id ) : 'Genel Tesis Rezervasyonu';
                            $raw_trainer   = $booking->trainer_id ? get_the_title( (int) $booking->trainer_id ) : 'Bireysel Kullanım';
                            $target_title  = html_entity_decode( (string) $raw_target, ENT_QUOTES, 'UTF-8' );
                            $trainer_title = html_entity_decode( (string) $raw_trainer, ENT_QUOTES, 'UTF-8' );
                            $type_label    = 'pt' === $booking->booking_type ? 'PT Özel Antrenman' : 'Saha / Salon Kiralama';
                            $is_cancelled  = in_array( (string) $booking->status, array( 'iptal', 'iptal_edildi' ), true );
                            $status_label  = $is_cancelled ? 'İptal Edildi' : 'Onaylandı';
                            $booking_price = 0;
                            if ( $booking->target_id ) {
                                $price_meta_key = ( 'pt' === $booking->booking_type ) ? 'fiyat' : 'saatlik_ucret';
                                $booking_price  = (int) get_post_meta( (int) $booking->target_id, $price_meta_key, true );
                            }
                            $price_formatted = $booking_price > 0 ? ( number_format( $booking_price, 0, ',', '.' ) . ' ₺' ) : 'Üyelik Dahilinde';
                            $receipt_no      = '#LS-REC-' . str_pad( (string) $booking_id, 4, '0', STR_PAD_LEFT );
                            $receipt_qr      = $ls_qr_token . '-REC' . $booking_id;
                            $receipt_payload = wp_json_encode(
                                array(
                                    'id'          => $booking_id,
                                    'receiptNo'   => $receipt_no,
                                    'memberName'  => $ls_user->display_name ?: $ls_user->user_login,
                                    'memberEmail' => $ls_user->user_email,
                                    'typeLabel'   => $type_label,
                                    'targetTitle' => $target_title,
                                    'trainer'     => $trainer_title,
                                    'date'        => (string) $booking->booking_date,
                                    'timeSlot'    => (string) $booking->time_slot,
                                    'status'      => $status_label,
                                    'isCancelled' => $is_cancelled,
                                    'price'       => $price_formatted,
                                    'qrToken'     => $receipt_qr,
                                    'issuedAt'    => ! empty( $booking->created_at ) ? substr( (string) $booking->created_at, 0, 16 ) : current_time( 'Y-m-d H:i' ),
                                )
                            );
                            ?>
                            <div
                                id="ls-booking-item-<?php echo esc_attr( (string) $booking_id ); ?>"
                                class="ls-glass-panel"
                                style="padding: 1.1rem 1.25rem; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem;"
                            >
                                <div class="ls-flex-col" style="gap: 0.3rem;">
                                    <div class="ls-flex-wrap" style="gap: 0.45rem;">
                                        <span class="ls-badge ls-badge--accent"><?php echo esc_html( $type_label ); ?></span>
                                        <span
                                            class="ls-badge <?php echo $is_cancelled ? '' : 'ls-badge--success'; ?> js-booking-status-badge"
                                            style="<?php echo $is_cancelled ? 'background: rgba(248, 113, 113, 0.16); color: #FCA5A5;' : ''; ?>"
                                        >
                                            <?php echo esc_html( $status_label ); ?>
                                        </span>
                                    </div>
                                    <strong style="color: var(--ls-text-light); font-size: 1rem;">
                                        <?php echo esc_html( $target_title ); ?>
                                    </strong>
                                    <span style="font-size: 0.84rem; color: var(--ls-text-muted);">
                                        Antrenör: <?php echo esc_html( $trainer_title ); ?> &nbsp;•&nbsp; <?php echo esc_html( $price_formatted ); ?>
                                    </span>
                                </div>

                                <div class="ls-flex-col" style="align-items: flex-end; gap: 0.5rem;">
                                    <div style="text-align: right;">
                                        <strong style="color: var(--ls-secondary); display: block;"><?php echo esc_html( $booking->booking_date ); ?></strong>
                                        <span style="font-size: 0.875rem; color: var(--ls-text-light);"><?php echo esc_html( $booking->time_slot ); ?></span>
                                    </div>

                                    <div class="ls-flex-wrap" style="gap: 0.45rem; justify-content: flex-end;">
                                        <button
                                            type="button"
                                            class="ls-btn ls-btn--secondary ls-btn--sm js-ls-open-receipt"
                                            data-booking-id="<?php echo esc_attr( (string) $booking_id ); ?>"
                                            data-receipt-json="<?php echo esc_attr( (string) $receipt_payload ); ?>"
                                        >
                                            Makbuz / PDF
                                        </button>

                                        <?php if ( ! $is_cancelled ) : ?>
                                            <button
                                                type="button"
                                                class="ls-btn ls-btn--outline ls-btn--sm js-ls-cancel-booking"
                                                data-booking-id="<?php echo esc_attr( (string) $booking_id ); ?>"
                                                style="border-color: rgba(248, 113, 113, 0.45); color: #FCA5A5;"
                                            >
                                                İptal Et
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else : ?>
                    <div class="ls-glass-panel" style="padding: 1.5rem;">
                        <p>Henüz aktif bir saha kiralama veya PT randevunuz bulunmuyor. Hemen ilk antrenmanınızı planlayabilirsiniz.</p>
                        <div class="ls-flex-wrap" style="margin-top: 1rem;">
                            <a href="<?php echo esc_url( ls_get_page_url( 'pt-paketler' ) ); ?>" class="ls-btn ls-btn--primary ls-btn--sm">
                                PT Randevusu Al
                            </a>
                            <a href="<?php echo esc_url( ls_get_page_url( 'salonlar-ve-kiralama' ) ); ?>" class="ls-btn ls-btn--secondary ls-btn--sm">
                                Saha Kirala
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

                <!-- Son Tesis Girişlerim (QR Geçmişi) -->
                <div class="ls-card" id="ls-checkin-history-card">
                    <div class="ls-flex-between" style="flex-wrap: wrap;">
                        <div class="ls-flex-col" style="gap: 0.2rem;">
                            <span class="ls-badge ls-badge--accent">TURNİKE DOĞRULAMA KANITI</span>
                            <h2>Son Tesis Girişlerim (QR Geçmişi)</h2>
                        </div>
                        <span class="ls-badge ls-badge--success"><?php echo esc_html( count( $ls_checkins ) . ' Geçiş' ); ?></span>
                    </div>

                    <?php if ( ! empty( $ls_checkins ) ) : ?>
                        <div class="ls-flex-col ls-gap-xs">
                            <?php foreach ( $ls_checkins as $chk ) : ?>
                                <?php $chk_ok = ( 'onaylandi' === (string) $chk->status ); ?>
                                <div class="ls-checkin-row">
                                    <div class="ls-flex-col" style="gap: 0.2rem;">
                                        <div class="ls-flex-wrap" style="gap: 0.45rem; align-items: center;">
                                            <span
                                                class="ls-badge <?php echo $chk_ok ? 'ls-badge--success' : ''; ?>"
                                                style="<?php echo $chk_ok ? '' : 'background: rgba(248, 113, 113, 0.16); color: #FCA5A5;'; ?>"
                                            >
                                                <?php echo esc_html( $chk_ok ? 'Giriş Onaylandı' : 'Reddedildi' ); ?>
                                            </span>
                                            <code style="font-size: 0.76rem; color: var(--ls-secondary);"><?php echo esc_html( (string) $chk->qr_token ); ?></code>
                                        </div>
                                        <span style="font-size: 0.82rem; color: var(--ls-text-muted);"><?php echo esc_html( (string) $chk->reason ); ?></span>
                                    </div>
                                    <strong style="font-size: 0.84rem; color: var(--ls-text-light); white-space: nowrap;">
                                        <?php echo esc_html( (string) $chk->checked_at ); ?>
                                    </strong>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else : ?>
                        <div class="ls-glass-panel" style="padding: 1.25rem;">
                            <p style="font-size: 0.88rem;">
                                Henüz turnikeden okutulmuş QR geçiş kaydınız bulunmuyor. Kartınızdaki <strong>"QR Kodunu Kopyala"</strong> butonuyla kodunuzu kopyalayıp turnikede okuttuğunuzda tüm giriş zamanlarınız burada anlık olarak listelenir.
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Official Printable / PDF Booking Receipt Modal -->
<div
    id="ls-receipt-modal"
    class="ls-modal-backdrop"
    role="dialog"
    aria-modal="true"
    aria-labelledby="ls-receipt-modal-title"
    aria-hidden="true"
>
    <div class="ls-modal-dialog ls-glass-panel ls-receipt-dialog">
        <div class="ls-flex-between ls-no-print" style="padding-bottom: 0.75rem; border-bottom: 1px solid var(--ls-border-subtle);">
            <span class="ls-badge ls-badge--accent">RESMİ REZERVASYON MAKBUZU</span>
            <button type="button" id="ls-receipt-close-btn" class="ls-modal-close" aria-label="Makbuzu Kapat">✕</button>
        </div>

        <!-- Printable Official Receipt Sheet -->
        <article id="ls-printable-receipt" class="ls-receipt-sheet">
            <header class="ls-receipt-header">
                <div class="ls-flex-col" style="gap: 0.2rem;">
                    <span class="ls-receipt-brand">LEGENDARY SPORTS</span>
                    <h2 id="ls-receipt-modal-title" class="ls-receipt-title">Resmi Rezervasyon Fişi</h2>
                </div>
                <div class="ls-flex-col" style="align-items: flex-end; gap: 0.3rem;">
                    <strong id="ls-rec-no" class="ls-receipt-no">#LS-REC-0000</strong>
                    <span id="ls-rec-status" class="ls-receipt-status is-confirmed">Onaylandı</span>
                </div>
            </header>

            <div class="ls-receipt-grid">
                <div class="ls-receipt-field">
                    <span class="ls-receipt-label">ÜYE ADI SOYADI</span>
                    <strong id="ls-rec-member-name" class="ls-receipt-value">—</strong>
                </div>
                <div class="ls-receipt-field">
                    <span class="ls-receipt-label">E-POSTA ADRESİ</span>
                    <strong id="ls-rec-member-email" class="ls-receipt-value">—</strong>
                </div>
                <div class="ls-receipt-field">
                    <span class="ls-receipt-label">REZERVASYON TÜRÜ</span>
                    <strong id="ls-rec-type" class="ls-receipt-value">—</strong>
                </div>
                <div class="ls-receipt-field">
                    <span class="ls-receipt-label">SAHA / SALON / PT PAKETİ</span>
                    <strong id="ls-rec-target" class="ls-receipt-value">—</strong>
                </div>
                <div class="ls-receipt-field">
                    <span class="ls-receipt-label">ANTRENÖR</span>
                    <strong id="ls-rec-trainer" class="ls-receipt-value">—</strong>
                </div>
                <div class="ls-receipt-field">
                    <span class="ls-receipt-label">TARİH &amp; SAAT DİLİMİ</span>
                    <strong id="ls-rec-datetime" class="ls-receipt-value">—</strong>
                </div>
            </div>

            <div class="ls-receipt-total-bar">
                <span class="ls-receipt-label" style="margin: 0;">TOPLAM TUTAR</span>
                <strong id="ls-rec-price" class="ls-receipt-price">—</strong>
            </div>

            <footer class="ls-receipt-qr-row">
                <div class="ls-flex-col" style="gap: 0.25rem;">
                    <span class="ls-receipt-label">QR DOĞRULAMA KODU</span>
                    <code id="ls-rec-qr-code" class="ls-receipt-code">LS-2026-DEMO</code>
                    <span class="ls-receipt-note">
                        Bu resmi rezervasyon fişini tesis girişindeki QR turnike okuyucusuna veya resepsiyon görevlisine gösterebilirsiniz.
                    </span>
                    <span class="ls-receipt-note" style="opacity: 0.8;">
                        Düzenlenme: <strong id="ls-rec-issued">—</strong>
                    </span>
                </div>
                <div id="ls-receipt-qr-mount" class="ls-receipt-qr-box" aria-label="Rezervasyon Doğrulama QR Kodu"></div>
            </footer>
        </article>

        <div class="ls-flex-between ls-no-print" style="flex-wrap: wrap; gap: 0.75rem;">
            <button type="button" id="ls-receipt-dismiss-btn" class="ls-btn ls-btn--outline">
                Kapat
            </button>
            <button type="button" id="ls-print-receipt-btn" class="ls-btn ls-btn--primary">
                Yazdır / PDF Olarak Kaydet
            </button>
        </div>
    </div>
</div>

<?php
get_footer();
