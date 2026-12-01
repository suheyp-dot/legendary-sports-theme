<?php
/**
 * Star Ratings & Reviews System (`Değerlendirme & Yorumlar`) — `/inc/reviews.php`
 *
 * - Creates `{$wpdb->prefix}ls_reviews` via dbDelta
 * - Seeds 6 realistic Turkish reviews across trainers (`antrenor`) and courts (`salon`)
 * - Exposes live aggregate helpers (`ls_get_rating_summary`, `ls_get_target_reviews`)
 * - Renders reusable Glassmorphism "Üye Değerlendirmeleri" section with interactive 1-5 stars
 * - Strictly requires authenticated login (`wp_ajax_ls_submit_review` only, HTTP 401 if logged out)
 * - Adds `Değerlendirmeler` moderation submenu under `Legendary Yönetim`
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;

define( 'LS_REVIEWS_DB_VERSION', '1.0.0' );

/**
 * Create `{$wpdb->prefix}ls_reviews` custom table via dbDelta.
 */
function ls_create_reviews_table() {
    global $wpdb;

    $table         = $wpdb->prefix . 'ls_reviews';
    $installed_ver = get_option( 'ls_reviews_db_version', '' );
    $table_exists  = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table );

    if ( LS_REVIEWS_DB_VERSION !== $installed_ver || ! $table_exists ) {
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL DEFAULT 0,
            target_type varchar(20) NOT NULL DEFAULT 'antrenor',
            target_id bigint(20) unsigned NOT NULL DEFAULT 0,
            rating tinyint(3) unsigned NOT NULL DEFAULT 5,
            comment text NOT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY target_lookup (target_type, target_id),
            KEY user_id (user_id),
            KEY created_at (created_at)
        ) {$charset_collate};";

        dbDelta( $sql );
        update_option( 'ls_reviews_db_version', LS_REVIEWS_DB_VERSION );
    }
}
add_action( 'after_switch_theme', 'ls_create_reviews_table' );
add_action( 'init', 'ls_create_reviews_table', 23 );

/**
 * Seed 6 realistic Turkish reviews across trainers & courts once on first load.
 */
function ls_seed_demo_reviews() {
    if ( get_option( 'ls_reviews_seeded_v1' ) ) {
        return;
    }

    global $wpdb;
    $table = $wpdb->prefix . 'ls_reviews';
    if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
        return;
    }

    $trainers = get_posts(
        array(
            'post_type'      => 'antrenor',
            'posts_per_page' => 4,
            'post_status'    => 'publish',
            'orderby'        => 'ID',
            'order'          => 'ASC',
            'fields'         => 'ids',
        )
    );
    $salons   = get_posts(
        array(
            'post_type'      => 'salon',
            'posts_per_page' => 4,
            'post_status'    => 'publish',
            'orderby'        => 'ID',
            'order'          => 'ASC',
            'fields'         => 'ids',
        )
    );

    if ( empty( $trainers ) && empty( $salons ) ) {
        return;
    }

    update_option( 'ls_reviews_seeded_v1', '1' );

    if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ) > 0 ) {
        return;
    }

    $lara   = get_user_by( 'login', 'uye_demo' );
    $emir   = get_user_by( 'login', 'legendary_uye' );
    $selin  = get_user_by( 'login', 'selin_kaya' );
    $kaan   = get_user_by( 'login', 'kaan_arslan' );

    $uid_lara  = ( $lara instanceof WP_User ) ? (int) $lara->ID : 1;
    $uid_emir  = ( $emir instanceof WP_User ) ? (int) $emir->ID : $uid_lara;
    $uid_selin = ( $selin instanceof WP_User ) ? (int) $selin->ID : $uid_lara;
    $uid_kaan  = ( $kaan instanceof WP_User ) ? (int) $kaan->ID : $uid_emir;

    $seed_rows = array();

    if ( ! empty( $trainers[0] ) ) {
        $seed_rows[] = array(
            'user_id'     => $uid_lara,
            'target_type' => 'antrenor',
            'target_id'   => (int) $trainers[0],
            'rating'      => 5,
            'comment'     => 'Teknik analizleri ve antrenman disiplini olağanüstü. İlk ayda kondisyonumda ciddi artış hissettim.',
            'days_ago'    => 6,
        );
        $seed_rows[] = array(
            'user_id'     => $uid_emir,
            'target_type' => 'antrenor',
            'target_id'   => (int) $trainers[0],
            'rating'      => 5,
            'comment'     => 'Her seansı kişiye özel planlıyor, sakatlık önleme ısınmaları çok bilinçli.',
            'days_ago'    => 3,
        );
    }

    if ( ! empty( $trainers[1] ) ) {
        $seed_rows[] = array(
            'user_id'     => $uid_selin,
            'target_type' => 'antrenor',
            'target_id'   => (int) $trainers[1],
            'rating'      => 5,
            'comment'     => 'Şut mekaniği ve birebir teknik drillerde harika bir koç. Kesinlikle tavsiye ederim.',
            'days_ago'    => 5,
        );
    }

    if ( ! empty( $trainers[2] ) ) {
        $seed_rows[] = array(
            'user_id'     => $uid_kaan,
            'target_type' => 'antrenor',
            'target_id'   => (int) $trainers[2],
            'rating'      => 4,
            'comment'     => 'Oldukça motive edici ve güler yüzlü bir antrenör. Grup dersleri de çok keyifli geçiyor.',
            'days_ago'    => 4,
        );
    }

    if ( ! empty( $salons[0] ) ) {
        $seed_rows[] = array(
            'user_id'     => $uid_emir,
            'target_type' => 'salon',
            'target_id'   => (int) $salons[0],
            'rating'      => 5,
            'comment'     => 'Hibrit çim kalitesi ve akşam LED aydınlatması gerçekten stadyum seviyesinde. Soyunma odaları tertemiz.',
            'days_ago'    => 7,
        );
        $seed_rows[] = array(
            'user_id'     => $uid_lara,
            'target_type' => 'salon',
            'target_id'   => (int) $salons[0],
            'rating'      => 5,
            'comment'     => 'Rezervasyon ve QR turnike geçişi saniyeler sürdü. Saha zemini ve ekipmanlar kusursuz.',
            'days_ago'    => 2,
        );
    }

    if ( ! empty( $salons[1] ) ) {
        $seed_rows[] = array(
            'user_id'     => $uid_selin,
            'target_type' => 'salon',
            'target_id'   => (int) $salons[1],
            'rating'      => 5,
            'comment'     => 'Kort zemini eklemleri hiç yormuyor, rüzgar panelleri ve aydınlatma kalitesi üst düzey.',
            'days_ago'    => 4,
        );
    }

    foreach ( $seed_rows as $r ) {
        $wpdb->insert(
            $table,
            array(
                'user_id'     => $r['user_id'],
                'target_type' => $r['target_type'],
                'target_id'   => $r['target_id'],
                'rating'      => $r['rating'],
                'comment'     => $r['comment'],
                'created_at'  => gmdate( 'Y-m-d H:i:s', strtotime( '-' . $r['days_ago'] . ' days', current_time( 'timestamp' ) ) ),
            ),
            array( '%d', '%s', '%d', '%d', '%s', '%s' )
        );
    }
}
add_action( 'init', 'ls_seed_demo_reviews', 28 );

/**
 * Fetch live rating average & count for a trainer or court (cached in a single grouped query).
 *
 * @param string $target_type 'antrenor' or 'salon'.
 * @param int    $target_id   Post ID.
 * @return array{avg:float,count:int,formatted:string}
 */
function ls_get_rating_summary( $target_type, $target_id ) {
    static $aggregates = null;

    if ( null === $aggregates ) {
        global $wpdb;
        $aggregates = array();
        $table      = $wpdb->prefix . 'ls_reviews';
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table ) {
            $rows = $wpdb->get_results(
                "SELECT target_type, target_id, AVG(rating) AS avg_rating, COUNT(*) AS cnt FROM {$table} GROUP BY target_type, target_id"
            );
            if ( is_array( $rows ) ) {
                foreach ( $rows as $row ) {
                    $key                = $row->target_type . ':' . (int) $row->target_id;
                    $avg                = round( (float) $row->avg_rating, 1 );
                    $cnt                = (int) $row->cnt;
                    $aggregates[ $key ] = array(
                        'avg'       => $avg,
                        'count'     => $cnt,
                        'formatted' => number_format( $avg, 1, '.', '' ),
                    );
                }
            }
        }
    }

    $lookup = sanitize_key( $target_type ) . ':' . absint( $target_id );
    if ( isset( $aggregates[ $lookup ] ) ) {
        return $aggregates[ $lookup ];
    }

    return array(
        'avg'       => 0.0,
        'count'     => 0,
        'formatted' => '0.0',
    );
}

/**
 * Retrieve live reviews for a specific trainer or court.
 *
 * @param string $target_type 'antrenor' or 'salon'.
 * @param int    $target_id   Post ID.
 * @param int    $limit       Max rows.
 * @return array<int, array<string, mixed>>
 */
function ls_get_target_reviews( $target_type, $target_id, $limit = 30 ) {
    global $wpdb;

    $table = $wpdb->prefix . 'ls_reviews';
    if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
        return array();
    }

    $rows = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM {$table} WHERE target_type = %s AND target_id = %d ORDER BY id DESC LIMIT %d",
            sanitize_key( $target_type ),
            absint( $target_id ),
            max( 1, absint( $limit ) )
        )
    );

    if ( ! is_array( $rows ) ) {
        return array();
    }

    $result = array();
    foreach ( $rows as $row ) {
        $user        = get_userdata( (int) $row->user_id );
        $author_name = ( $user instanceof WP_User ) ? ( $user->display_name ?: $user->user_login ) : 'Legendary Üyesi';
        $result[]    = array(
            'id'          => (int) $row->id,
            'author_name' => $author_name,
            'rating'      => max( 1, min( 5, (int) $row->rating ) ),
            'comment'     => (string) $row->comment,
            'created_at'  => (string) $row->created_at,
        );
    }

    return $result;
}

/**
 * Render a single review card HTML (used by SSR & AJAX append).
 *
 * @param array<string, mixed> $rev Review entry.
 * @return string
 */
function ls_render_single_review_html( $rev ) {
    $stars = str_repeat( '★', (int) $rev['rating'] ) . str_repeat( '☆', max( 0, 5 - (int) $rev['rating'] ) );
    $date  = substr( (string) ( $rev['created_at'] ?? '' ), 0, 10 );

    ob_start();
    ?>
    <article class="ls-review-item">
        <div class="ls-flex-between" style="flex-wrap: wrap; gap: 0.5rem;">
            <div class="ls-flex" style="align-items: center; gap: 0.65rem;">
                <span class="ls-review-avatar" aria-hidden="true">
                    <?php echo esc_html( mb_strtoupper( mb_substr( (string) $rev['author_name'], 0, 1, 'UTF-8' ), 'UTF-8' ) ); ?>
                </span>
                <div class="ls-flex-col" style="gap: 0.1rem;">
                    <strong style="color: var(--ls-text-light); font-size: 0.94rem;"><?php echo esc_html( (string) $rev['author_name'] ); ?></strong>
                    <span style="font-size: 0.76rem; color: var(--ls-text-muted);"><?php echo esc_html( $date ); ?></span>
                </div>
            </div>
            <span class="ls-star-pill" aria-label="<?php echo esc_attr( (int) $rev['rating'] . ' üzerinden 5 yıldız' ); ?>">
                <?php echo esc_html( $stars ); ?>
            </span>
        </div>
        <p style="font-size: 0.92rem; color: var(--ls-secondary);"><?php echo esc_html( (string) $rev['comment'] ); ?></p>
    </article>
    <?php
    return (string) ob_get_clean();
}

/**
 * Render the reusable Glassmorphism "Üye Değerlendirmeleri" section on single trainer & court pages.
 *
 * @param string $target_type 'antrenor' or 'salon'.
 * @param int    $target_id   Post ID.
 */
function ls_render_reviews_section( $target_type, $target_id ) {
    $target_type = in_array( $target_type, array( 'antrenor', 'salon' ), true ) ? $target_type : 'antrenor';
    $target_id   = absint( $target_id );
    $summary     = ls_get_rating_summary( $target_type, $target_id );
    $reviews     = ls_get_target_reviews( $target_type, $target_id, 30 );
    $is_logged   = is_user_logged_in();
    ?>
    <section class="ls-glass-panel ls-reviews-shell" id="ls-reviews-section" aria-label="Üye Değerlendirmeleri">
        <div class="ls-flex-between" style="flex-wrap: wrap;">
            <div class="ls-flex-col ls-gap-xs">
                <span class="ls-badge ls-badge--accent">GERÇEK ÜYE DENEYİMLERİ</span>
                <h2>Üye Değerlendirmeleri</h2>
            </div>
            <div class="ls-review-avg-box" id="ls-review-avg-box">
                <span class="ls-review-avg-box__star" aria-hidden="true">★</span>
                <strong id="ls-review-avg-val"><?php echo esc_html( $summary['count'] > 0 ? $summary['formatted'] : 'Yeni' ); ?></strong>
                <span id="ls-review-count-val" style="font-size: 0.82rem; color: var(--ls-secondary);">
                    (<?php echo esc_html( (string) $summary['count'] ); ?> Değerlendirme)
                </span>
            </div>
        </div>

        <div class="ls-grid-2" style="align-items: start;">
            <!-- Interactive 1-5 Star Rating & Comment Form -->
            <div class="ls-card">
                <h3 style="font-size: 1.15rem;">Değerlendirme Yaz</h3>
                <form
                    class="ls-form js-ls-review-form"
                    method="post"
                    data-target-type="<?php echo esc_attr( $target_type ); ?>"
                    data-target-id="<?php echo esc_attr( (string) $target_id ); ?>"
                >
                    <input type="hidden" name="rating" value="5" class="js-review-rating-input">

                    <div class="ls-field">
                        <span class="ls-label">Puanınız (1 – 5 Yıldız) *</span>
                        <div class="ls-star-picker" role="radiogroup" aria-label="Yıldız Puanı Seçimi">
                            <?php for ( $s = 1; $s <= 5; $s++ ) : ?>
                                <button
                                    type="button"
                                    class="ls-star-btn js-ls-star-btn is-active"
                                    data-star-val="<?php echo esc_attr( (string) $s ); ?>"
                                    aria-label="<?php echo esc_attr( $s . ' Yıldız' ); ?>"
                                    aria-checked="<?php echo 5 === $s ? 'true' : 'false'; ?>"
                                    role="radio"
                                >★</button>
                            <?php endfor; ?>
                            <span class="js-ls-star-label" style="font-size: 0.84rem; color: var(--ls-secondary); font-weight: 700;">5 / 5 Mükemmel</span>
                        </div>
                    </div>

                    <div class="ls-field">
                        <label for="ls_review_comment_<?php echo esc_attr( (string) $target_id ); ?>" class="ls-label">Yorumunuz *</label>
                        <textarea
                            id="ls_review_comment_<?php echo esc_attr( (string) $target_id ); ?>"
                            name="comment"
                            rows="3"
                            class="ls-input"
                            placeholder="Antrenman kalitesi, ekipman veya iletişim deneyiminizi paylaşın..."
                            required
                        ></textarea>
                    </div>

                    <button type="submit" class="ls-btn ls-btn--primary ls-btn--full">
                        <?php echo esc_html( $is_logged ? 'Değerlendirmeyi Yayınla' : 'Değerlendirme Yap (Üye Girişi Gerekli)' ); ?>
                    </button>
                </form>
            </div>

            <!-- Live Reviews Feed -->
            <div class="ls-flex-col ls-gap-sm" id="ls-reviews-list">
                <?php if ( ! empty( $reviews ) ) : ?>
                    <?php foreach ( $reviews as $rev ) : ?>
                        <?php echo ls_render_single_review_html( $rev ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    <?php endforeach; ?>
                <?php else : ?>
                    <div class="ls-glass-panel" id="ls-reviews-empty" style="padding: 1.5rem;">
                        <p style="font-size: 0.9rem;">Henüz değerlendirme yapılmamış. İlk yorumu siz paylaşabilirsiniz!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php
}

/**
 * AJAX Handler: Submit a 1-5 Star Review (`wp_ajax_` ONLY — strict mandatory login).
 */
function ls_ajax_submit_review() {
    check_ajax_referer( 'ls_review_nonce', 'nonce' );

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
    ls_create_reviews_table();

    $target_type = isset( $_POST['target_type'] ) ? sanitize_key( wp_unslash( $_POST['target_type'] ) ) : 'antrenor';
    $target_id   = isset( $_POST['target_id'] ) ? absint( $_POST['target_id'] ) : 0;
    $rating      = isset( $_POST['rating'] ) ? max( 1, min( 5, absint( $_POST['rating'] ) ) ) : 5;
    $comment     = isset( $_POST['comment'] ) ? sanitize_textarea_field( wp_unslash( $_POST['comment'] ) ) : '';

    if ( ! in_array( $target_type, array( 'antrenor', 'salon' ), true ) || $target_id <= 0 ) {
        wp_send_json_error( array( 'message' => 'Geçersiz değerlendirme hedefi.' ) );
    }

    $post_obj = get_post( $target_id );
    if ( ! ( $post_obj instanceof WP_Post ) || $post_obj->post_type !== $target_type ) {
        wp_send_json_error( array( 'message' => 'Değerlendirmek istediğiniz kayıt bulunamadı.' ) );
    }

    if ( mb_strlen( trim( $comment ), 'UTF-8' ) < 4 ) {
        wp_send_json_error( array( 'message' => 'Lütfen en az 4 karakterlik bir değerlendirme yorumu yazın.' ) );
    }

    $user       = wp_get_current_user();
    $table      = $wpdb->prefix . 'ls_reviews';
    $now_mysql  = current_time( 'mysql' );

    $inserted = $wpdb->insert(
        $table,
        array(
            'user_id'     => (int) $user->ID,
            'target_type' => $target_type,
            'target_id'   => $target_id,
            'rating'      => $rating,
            'comment'     => $comment,
            'created_at'  => $now_mysql,
        ),
        array( '%d', '%s', '%d', '%d', '%s', '%s' )
    );

    if ( ! $inserted ) {
        wp_send_json_error( array( 'message' => 'Değerlendirmeniz kaydedilirken bir hata oluştu.' ) );
    }

    // Recompute fresh live average for this target.
    $stats = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT AVG(rating) AS avg_rating, COUNT(*) AS cnt FROM {$table} WHERE target_type = %s AND target_id = %d",
            $target_type,
            $target_id
        )
    );
    $avg   = $stats ? round( (float) $stats->avg_rating, 1 ) : (float) $rating;
    $cnt   = $stats ? (int) $stats->cnt : 1;

    $review_html = ls_render_single_review_html(
        array(
            'id'          => (int) $wpdb->insert_id,
            'author_name' => $user->display_name ?: $user->user_login,
            'rating'      => $rating,
            'comment'     => $comment,
            'created_at'  => $now_mysql,
        )
    );

    wp_send_json_success(
        array(
            'message'    => 'Değerlendirmeniz başarıyla yayınlandı! Teşekkür ederiz.',
            'reviewHtml' => $review_html,
            'avg'        => number_format( $avg, 1, '.', '' ),
            'count'      => $cnt,
        )
    );
}
add_action( 'wp_ajax_ls_submit_review', 'ls_ajax_submit_review' );

/* ==========================================================================
   WP-ADMIN MODERATION SUBMENU: "Değerlendirmeler" UNDER `Legendary Yönetim`
   ========================================================================== */

function ls_register_reviews_admin_submenu() {
    if ( function_exists( 'ls_register_admin_menus' ) ) {
        add_submenu_page(
            'legendary-yonetim',
            'Değerlendirmeler — Legendary Yönetim',
            'Değerlendirmeler',
            'manage_options',
            'legendary-degerlendirmeler',
            'ls_render_admin_reviews_page'
        );
    }
}
add_action( 'admin_menu', 'ls_register_reviews_admin_submenu', 16 );

/**
 * Render the WP-Admin Reviews Moderation page with nonce-protected Delete button.
 */
function ls_render_admin_reviews_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    global $wpdb;
    $table       = $wpdb->prefix . 'ls_reviews';
    $has_table   = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table );
    $notice_msg  = '';
    $notice_type = 'success';

    if ( isset( $_POST['ls_delete_review_action'] ) && $has_table ) {
        check_admin_referer( 'ls_admin_delete_review', 'ls_delete_review_nonce' );
        $rev_id = isset( $_POST['review_id'] ) ? absint( $_POST['review_id'] ) : 0;
        if ( $rev_id > 0 ) {
            $wpdb->delete( $table, array( 'id' => $rev_id ), array( '%d' ) );
            $notice_msg = sprintf( '#%d numaralı üye değerlendirmesi başarıyla silindi.', $rev_id );
        }
    }

    $rows = $has_table ? $wpdb->get_results( "SELECT * FROM {$table} ORDER BY id DESC LIMIT 200" ) : array();
    if ( ! is_array( $rows ) ) {
        $rows = array();
    }
    ?>
    <div class="wrap ls-adm-wrap">
        <?php
        if ( function_exists( 'ls_render_admin_header' ) ) {
            ls_render_admin_header(
                'Değerlendirmeler & Yıldız Puanları',
                'Antrenörler ve spor salonları için üyeler tarafından yazılan tüm yıldız değerlendirmelerini inceleyin ve yönetin.',
                'legendary-degerlendirmeler'
            );
        }
        if ( function_exists( 'ls_render_admin_notice' ) ) {
            ls_render_admin_notice( $notice_msg, $notice_type );
        }
        ?>

        <section class="ls-adm-card">
            <div class="ls-adm-card__head">
                <div>
                    <h2>Tüm Üye Değerlendirmeleri</h2>
                    <p>Onaylı üyeler tarafından gönderilen güncel puan ve yorum kayıtları.</p>
                </div>
                <span class="ls-adm-badge ls-adm-badge--violet"><?php echo esc_html( count( $rows ) . ' Yorum' ); ?></span>
            </div>

            <div class="ls-adm-table-wrap">
                <table class="ls-adm-table">
                    <thead>
                        <tr>
                            <th>#ID</th>
                            <th>Üye</th>
                            <th>Tür</th>
                            <th>Antrenör / Salon</th>
                            <th>Puan</th>
                            <th>Yorum</th>
                            <th>Tarih</th>
                            <th>İşlem</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( empty( $rows ) ) : ?>
                            <tr>
                                <td colspan="8" class="ls-adm-empty">Henüz kayıtlı bir değerlendirme bulunmuyor.</td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ( $rows as $r ) : ?>
                                <?php
                                $u      = get_userdata( (int) $r->user_id );
                                $u_name = ( $u instanceof WP_User ) ? ( $u->display_name ?: $u->user_login ) : 'Üye #' . (int) $r->user_id;
                                $t_name = $r->target_id ? html_entity_decode( get_the_title( (int) $r->target_id ), ENT_QUOTES, 'UTF-8' ) : '—';
                                $is_tr  = ( 'antrenor' === (string) $r->target_type );
                                $stars  = str_repeat( '★', max( 1, min( 5, (int) $r->rating ) ) );
                                ?>
                                <tr>
                                    <td><strong>#<?php echo esc_html( (string) (int) $r->id ); ?></strong></td>
                                    <td><strong><?php echo esc_html( $u_name ); ?></strong></td>
                                    <td>
                                        <span class="ls-adm-badge <?php echo $is_tr ? 'ls-adm-badge--violet' : 'ls-adm-badge--forest'; ?>">
                                            <?php echo esc_html( $is_tr ? 'Antrenör' : 'Salon' ); ?>
                                        </span>
                                    </td>
                                    <td><?php echo esc_html( $t_name ); ?></td>
                                    <td><strong style="color: #D97706;"><?php echo esc_html( $stars . ' (' . (int) $r->rating . '/5)' ); ?></strong></td>
                                    <td style="max-width: 340px;"><?php echo esc_html( (string) $r->comment ); ?></td>
                                    <td><?php echo esc_html( substr( (string) $r->created_at, 0, 16 ) ); ?></td>
                                    <td>
                                        <form method="post" onsubmit="return confirm('Bu değerlendirmeyi kalıcı olarak silmek istiyor musunuz?');">
                                            <?php wp_nonce_field( 'ls_admin_delete_review', 'ls_delete_review_nonce' ); ?>
                                            <input type="hidden" name="review_id" value="<?php echo esc_attr( (string) (int) $r->id ); ?>">
                                            <button type="submit" name="ls_delete_review_action" value="1" class="ls-adm-btn ls-adm-btn--sm ls-adm-btn--danger">
                                                Sil
                                            </button>
                                        </form>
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
