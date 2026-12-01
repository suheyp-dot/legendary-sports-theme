<?php
/**
 * "Rakip & Takım Bul" Matchmaking & Automatic Price Splitting Module
 * (`/inc/matchmaking.php`)
 *
 * Manages `{$wpdb->prefix}ls_matches` via dbDelta, auto-seeds the `mac-bul` page
 * and 3 lively Turkish open matches on first run, and exposes secure AJAX endpoints
 * for creating matches, joining/leaving with live slot status, and admin moderation.
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;

define( 'LS_MATCHES_DB_VERSION', '1.0.0' );

/**
 * Create `{$wpdb->prefix}ls_matches` table via dbDelta.
 */
function ls_create_matches_table() {
    global $wpdb;

    $table         = $wpdb->prefix . 'ls_matches';
    $installed_ver = get_option( 'ls_matches_db_version', '' );

    if ( LS_MATCHES_DB_VERSION === $installed_ver && $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table ) {
        return;
    }

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        creator_id bigint(20) unsigned NOT NULL DEFAULT 0,
        salon_id bigint(20) unsigned NOT NULL DEFAULT 0,
        sport_branch varchar(60) NOT NULL DEFAULT 'futbol',
        title varchar(160) NOT NULL,
        match_date date NOT NULL,
        match_time varchar(30) NOT NULL,
        max_players int(11) NOT NULL DEFAULT 10,
        current_players longtext NOT NULL,
        total_price decimal(10,2) NOT NULL DEFAULT 0.00,
        skill_level varchar(30) NOT NULL DEFAULT 'Orta',
        notes text NOT NULL,
        status varchar(20) NOT NULL DEFAULT 'acik',
        created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY sport_branch (sport_branch),
        KEY status (status),
        KEY match_date (match_date)
    ) $charset_collate;";

    dbDelta( $sql );
    update_option( 'ls_matches_db_version', LS_MATCHES_DB_VERSION );
}

/**
 * Auto-create the `mac-bul` page and seed 3 realistic Turkish open matches once.
 */
function ls_init_matchmaking_system() {
    ls_create_matches_table();

    // Ensure `mac-bul` page exists and uses `page-mac-bul.php`.
    $existing_page = get_page_by_path( 'mac-bul' );
    if ( ! ( $existing_page instanceof WP_Post ) ) {
        $page_id = wp_insert_post(
            array(
                'post_title'   => 'Maç Bul',
                'post_name'    => 'mac-bul',
                'post_content' => 'Rakip & takım bul, saha ücretini kişi başı otomatik paylaş.',
                'post_status'  => 'publish',
                'post_type'    => 'page',
            )
        );
        if ( $page_id && ! is_wp_error( $page_id ) ) {
            update_post_meta( $page_id, '_wp_page_template', 'page-mac-bul.php' );
            flush_rewrite_rules( false );
        }
    } else {
        if ( 'page-mac-bul.php' !== get_post_meta( $existing_page->ID, '_wp_page_template', true ) ) {
            update_post_meta( $existing_page->ID, '_wp_page_template', 'page-mac-bul.php' );
        }
    }

    // Seed 3 realistic Turkish open matches once.
    if ( get_option( 'ls_matchmaking_seeded' ) ) {
        return;
    }

    global $wpdb;
    $table = $wpdb->prefix . 'ls_matches';
    if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
        return;
    }

    $existing_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" );
    if ( $existing_count > 0 ) {
        update_option( 'ls_matchmaking_seeded', '1' );
        return;
    }

    // Resolve seeded salon IDs by sport branch.
    $salons      = get_posts(
        array(
            'post_type'      => 'salon',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
        )
    );
    $salon_by_sp = array();
    foreach ( $salons as $s ) {
        $sp = (string) get_post_meta( $s->ID, 'spor_dali', true );
        if ( '' !== $sp && ! isset( $salon_by_sp[ $sp ] ) ) {
            $salon_by_sp[ $sp ] = array(
                'id'    => (int) $s->ID,
                'price' => (float) ( get_post_meta( $s->ID, 'saatlik_ucret', true ) ?: 1200 ),
            );
        }
    }

    $demo_matches = array(
        array(
            'sport_branch'    => 'futbol',
            'title'           => 'Akşam 7v7 Halı Saha Dostluk Maçı',
            'match_date'      => gmdate( 'Y-m-d', strtotime( '+1 day' ) ),
            'match_time'      => '20:00 - 21:00',
            'max_players'     => 14,
            'current_players' => array( 9001, 9002, 9003, 9004, 9005, 9006, 9007, 9008, 9009, 9010, 9011 ),
            'fallback_price'  => 2800,
            'skill_level'     => 'Orta',
            'notes'           => 'Yelekler ve top tesis tarafından sağlanıyor. 15 dakika önce sahada buluşalım, kaleci hazır!',
        ),
        array(
            'sport_branch'    => 'basketbol',
            'title'           => 'FIBA Parkede Tam Saha 5v5 Basketbol',
            'match_date'      => gmdate( 'Y-m-d', strtotime( '+2 days' ) ),
            'match_time'      => '19:00 - 20:00',
            'max_players'     => 10,
            'current_players' => array( 9012, 9013, 9014, 9015, 9016, 9017, 9018, 9019 ),
            'fallback_price'  => 2400,
            'skill_level'     => 'İleri',
            'notes'           => 'Yüksek tempolu tam saha maç. Parke uyumlu salon ayakkabısı zorunludur.',
        ),
        array(
            'sport_branch'    => 'tenis',
            'title'           => 'Hafta Sonu Çiftler (Doubles) Tenis Buluşması',
            'match_date'      => gmdate( 'Y-m-d', strtotime( '+3 days' ) ),
            'match_time'      => '11:00 - 12:00',
            'max_players'     => 4,
            'current_players' => array( 9020, 9021, 9022 ),
            'fallback_price'  => 1150,
            'skill_level'     => 'Başlangıç',
            'notes'           => 'Son 1 oyuncu arıyoruz! Keyifli çiftler maçı, yeni başlayan ve orta seviye oyunculara açık.',
        ),
    );

    foreach ( $demo_matches as $m ) {
        $sp         = $m['sport_branch'];
        $salon_id   = isset( $salon_by_sp[ $sp ]['id'] ) ? (int) $salon_by_sp[ $sp ]['id'] : 0;
        $total_cost = isset( $salon_by_sp[ $sp ]['price'] ) ? (float) $salon_by_sp[ $sp ]['price'] : (float) $m['fallback_price'];

        $wpdb->insert(
            $table,
            array(
                'creator_id'      => 1,
                'salon_id'        => $salon_id,
                'sport_branch'    => $sp,
                'title'           => $m['title'],
                'match_date'      => $m['match_date'],
                'match_time'      => $m['match_time'],
                'max_players'     => (int) $m['max_players'],
                'current_players' => wp_json_encode( $m['current_players'] ),
                'total_price'     => $total_cost,
                'skill_level'     => $m['skill_level'],
                'notes'           => $m['notes'],
                'status'          => 'acik',
                'created_at'      => current_time( 'mysql' ),
            ),
            array( '%d', '%d', '%s', '%s', '%s', '%s', '%d', '%s', '%f', '%s', '%s', '%s', '%s' )
        );
    }

    update_option( 'ls_matchmaking_seeded', '1' );
}
add_action( 'init', 'ls_init_matchmaking_system', 22 );

/**
 * Decode JSON player ID array safely.
 *
 * @param string $json Raw JSON string.
 * @return int[]
 */
function ls_decode_match_players( $json ) {
    $decoded = json_decode( (string) $json, true );
    if ( ! is_array( $decoded ) ) {
        return array();
    }
    return array_values( array_unique( array_filter( array_map( 'absint', $decoded ) ) ) );
}

/**
 * Fetch open & full matches ordered by upcoming date.
 *
 * @param int $limit Max rows.
 * @return array<int, object>
 */
function ls_get_all_matches( $limit = 60 ) {
    global $wpdb;

    $table = $wpdb->prefix . 'ls_matches';
    if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
        return array();
    }

    $rows = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM {$table} ORDER BY status ASC, match_date ASC, id DESC LIMIT %d",
            max( 1, absint( $limit ) )
        )
    );

    return is_array( $rows ) ? $rows : array();
}

/**
 * Public Read-Only AJAX Handler (`wp_ajax_` + `wp_ajax_nopriv_`):
 * Return filtered open matches with live per-person price split for logged-out guests and members.
 */
function ls_ajax_get_matches() {
    check_ajax_referer( 'ls_matchmaking_nonce', 'nonce' );

    $sport_filter = isset( $_REQUEST['sport_branch'] ) ? sanitize_key( wp_unslash( $_REQUEST['sport_branch'] ) ) : 'all';
    $all_matches  = ls_get_all_matches( 60 );
    $current_uid  = get_current_user_id();
    $payload      = array();

    foreach ( $all_matches as $m ) {
        if ( '' !== $sport_filter && 'all' !== $sport_filter && (string) $m->sport_branch !== $sport_filter ) {
            continue;
        }
        $players     = ls_decode_match_players( $m->current_players );
        $max_players = max( 2, (int) $m->max_players );
        $count       = count( $players );
        $total_price = (float) $m->total_price;
        $payload[]   = array(
            'id'           => (int) $m->id,
            'title'        => (string) $m->title,
            'sport_branch' => (string) $m->sport_branch,
            'sport_label'  => html_entity_decode( function_exists( 'ls_get_sport_label' ) ? ls_get_sport_label( (string) $m->sport_branch ) : (string) $m->sport_branch, ENT_QUOTES, 'UTF-8' ),
            'salon_title'  => $m->salon_id ? html_entity_decode( get_the_title( (int) $m->salon_id ), ENT_QUOTES, 'UTF-8' ) : 'Legendary Sports Sahası',
            'match_date'   => (string) $m->match_date,
            'match_time'   => (string) $m->match_time,
            'skill_level'  => (string) $m->skill_level,
            'total_price'  => $total_price,
            'per_person'   => (int) round( $total_price / $max_players ),
            'player_count' => $count,
            'max_players'  => $max_players,
            'progress_pct' => min( 100, (int) round( ( $count / $max_players ) * 100 ) ),
            'status'       => ( $count >= $max_players || 'dolu' === (string) $m->status ) ? 'dolu' : 'acik',
            'is_joined'    => ( $current_uid > 0 && in_array( $current_uid, $players, true ) ),
            'notes'        => (string) $m->notes,
        );
    }

    wp_send_json_success( array( 'matches' => $payload ) );
}
add_action( 'wp_ajax_ls_get_matches', 'ls_ajax_get_matches' );
add_action( 'wp_ajax_nopriv_ls_get_matches', 'ls_ajax_get_matches' );

/**
 * Render a single match card HTML (shared by initial SSR & AJAX creation).
 *
 * @param object $match Database match object.
 * @return string
 */
function ls_render_match_card_html( $match ) {
    $match_id        = (int) $match->id;
    $salon_id        = (int) $match->salon_id;
    $salon_title     = $salon_id > 0 ? html_entity_decode( get_the_title( $salon_id ), ENT_QUOTES, 'UTF-8' ) : 'Legendary Sports Sahası';
    $sport_key       = (string) $match->sport_branch;
    $sport_label     = function_exists( 'ls_get_sport_label' ) ? ls_get_sport_label( $sport_key ) : ucfirst( $sport_key );
    $players         = ls_decode_match_players( (string) $match->current_players );
    $current_count   = count( $players );
    $max_players     = max( 2, (int) $match->max_players );
    $is_full         = ( $current_count >= $max_players || 'dolu' === (string) $match->status );
    $total_price     = (float) $match->total_price;
    $per_person      = $max_players > 0 ? (int) round( $total_price / $max_players ) : (int) round( $total_price );
    $pct             = min( 100, (int) round( ( $current_count / $max_players ) * 100 ) );
    $current_user_id = get_current_user_id();
    $is_joined       = ( $current_user_id > 0 && in_array( $current_user_id, $players, true ) );
    $is_admin        = current_user_can( 'manage_options' );
    $creator         = get_userdata( (int) $match->creator_id );
    $creator_name    = $creator instanceof WP_User ? $creator->display_name : 'Legendary Üyesi';

    $skill_class = 'ls-badge';
    if ( 'İleri' === (string) $match->skill_level ) {
        $skill_class = 'ls-badge ls-badge--accent';
    } elseif ( 'Başlangıç' === (string) $match->skill_level ) {
        $skill_class = 'ls-badge ls-badge--success';
    }

    ob_start();
    ?>
    <article
        class="ls-card ls-card--interactive ls-match-card js-match-card"
        id="ls-match-card-<?php echo esc_attr( (string) $match_id ); ?>"
        data-match-id="<?php echo esc_attr( (string) $match_id ); ?>"
        data-ls-category="<?php echo esc_attr( $sport_key ); ?>"
    >
        <div class="ls-flex-between" style="flex-wrap: wrap;">
            <div class="ls-flex-wrap" style="gap: 0.45rem;">
                <span class="ls-badge ls-badge--accent"><?php echo esc_html( $sport_label ); ?></span>
                <span class="<?php echo esc_attr( $skill_class ); ?>"><?php echo esc_html( (string) $match->skill_level ); ?></span>
            </div>
            <span class="ls-badge js-match-status-badge <?php echo $is_full ? 'ls-badge--danger' : 'ls-badge--success'; ?>">
                <?php echo esc_html( $is_full ? 'Kadro Doldu' : 'Oyuncu Aranıyor' ); ?>
            </span>
        </div>

        <div class="ls-flex-col ls-gap-xs">
            <h2 class="ls-heading-3"><?php echo esc_html( (string) $match->title ); ?></h2>
            <span class="ls-match-meta">
                <strong>Saha:</strong> <?php echo esc_html( $salon_title ? $salon_title : 'Legendary Sports Sahası' ); ?>
            </span>
            <span class="ls-match-meta">
                <strong>Tarih &amp; Saat:</strong> <?php echo esc_html( $match->match_date . ' • ' . $match->match_time ); ?>
            </span>
            <span class="ls-match-meta">
                <strong>İlan Sahibi:</strong> <?php echo esc_html( $creator_name ); ?>
            </span>
        </div>

        <?php if ( '' !== trim( (string) $match->notes ) ) : ?>
            <p class="ls-match-note"><?php echo esc_html( (string) $match->notes ); ?></p>
        <?php endif; ?>

        <!-- Automatic Price Split Panel -->
        <div class="ls-glass-panel ls-match-split-box">
            <div class="ls-match-split-row">
                <span>Toplam Saha Ücreti</span>
                <strong><?php echo esc_html( number_format( $total_price, 0, ',', '.' ) . ' ₺' ); ?></strong>
            </div>
            <div class="ls-match-split-divider" aria-hidden="true">•</div>
            <div class="ls-match-split-row ls-match-split-row--highlight">
                <span>Kişi Başı Ücret</span>
                <strong><?php echo esc_html( number_format( $per_person, 0, ',', '.' ) . ' ₺' ); ?></strong>
            </div>
        </div>

        <!-- Live Player Progress Bar -->
        <div class="ls-flex-col ls-gap-xs">
            <div class="ls-flex-between" style="font-size: 0.85rem;">
                <span style="color: var(--ls-text-muted);">Kadro Doluluk Durumu</span>
                <strong class="js-match-player-count" style="color: var(--ls-text-light);">
                    <?php echo esc_html( sprintf( '%d / %d Oyuncu', $current_count, $max_players ) ); ?>
                </strong>
            </div>
            <div class="ls-match-progress-track" aria-hidden="true">
                <div class="ls-match-progress-fill js-match-progress-fill" style="width: <?php echo esc_attr( (string) $pct ); ?>%;"></div>
            </div>
        </div>

        <!-- Actions -->
        <div class="ls-match-actions">
            <?php if ( $is_joined ) : ?>
                <button
                    type="button"
                    class="ls-btn ls-btn--outline ls-btn--full js-match-toggle-btn"
                    data-match-id="<?php echo esc_attr( (string) $match_id ); ?>"
                    data-joined="1"
                >
                    Ayrıl (Katıldınız ✓)
                </button>
            <?php elseif ( $is_full ) : ?>
                <button
                    type="button"
                    class="ls-btn ls-btn--outline ls-btn--full js-match-toggle-btn"
                    data-match-id="<?php echo esc_attr( (string) $match_id ); ?>"
                    data-joined="0"
                    disabled
                >
                    Kadro Doldu
                </button>
            <?php else : ?>
                <button
                    type="button"
                    class="ls-btn ls-btn--primary ls-btn--full js-match-toggle-btn"
                    data-match-id="<?php echo esc_attr( (string) $match_id ); ?>"
                    data-joined="0"
                >
                    Maça Katıl (<?php echo esc_html( number_format( $per_person, 0, ',', '.' ) . ' ₺' ); ?>)
                </button>
            <?php endif; ?>

            <?php if ( $is_admin ) : ?>
                <button
                    type="button"
                    class="ls-btn ls-btn--danger ls-btn--sm ls-btn--full js-match-admin-delete"
                    data-match-id="<?php echo esc_attr( (string) $match_id ); ?>"
                >
                    İlanı Kaldır (Admin)
                </button>
            <?php endif; ?>
        </div>
    </article>
    <?php
    return (string) ob_get_clean();
}

/* ==========================================================================
   AJAX ENDPOINTS: CREATE MATCH, JOIN/LEAVE MATCH, ADMIN DELETE MATCH
   ========================================================================== */

/**
 * AJAX: Publish a new Matchmaking listing with automatic court price lookup.
 */
function ls_ajax_create_match() {
    check_ajax_referer( 'ls_matchmaking_nonce', 'nonce' );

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

    global $wpdb;
    $table = $wpdb->prefix . 'ls_matches';
    ls_create_matches_table();

    $user_id     = get_current_user_id();
    $salon_id    = isset( $_POST['salon_id'] ) ? absint( $_POST['salon_id'] ) : 0;
    $title       = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
    $match_date  = isset( $_POST['match_date'] ) ? sanitize_text_field( wp_unslash( $_POST['match_date'] ) ) : '';
    $match_time  = isset( $_POST['match_time'] ) ? sanitize_text_field( wp_unslash( $_POST['match_time'] ) ) : '';
    $max_players = isset( $_POST['max_players'] ) ? max( 2, min( 30, absint( $_POST['max_players'] ) ) ) : 10;
    $skill_raw   = isset( $_POST['skill_level'] ) ? sanitize_text_field( wp_unslash( $_POST['skill_level'] ) ) : 'Orta';
    $notes       = isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '';

    $allowed_skills = array( 'Başlangıç', 'Orta', 'İleri' );
    $skill_level    = in_array( $skill_raw, $allowed_skills, true ) ? $skill_raw : 'Orta';

    if ( ! $salon_id || '' === $match_date || '' === $match_time ) {
        wp_send_json_error( array( 'message' => 'Lütfen saha, tarih ve saat dilimini eksiksiz seçin.' ) );
    }

    if ( strtotime( $match_date ) < strtotime( current_time( 'Y-m-d' ) ) ) {
        wp_send_json_error( array( 'message' => 'Geçmiş bir tarih için maç ilanı oluşturulamaz.' ) );
    }

    $salon_post = get_post( $salon_id );
    if ( ! ( $salon_post instanceof WP_Post ) || 'salon' !== $salon_post->post_type ) {
        wp_send_json_error( array( 'message' => 'Seçilen spor sahası geçersiz.' ) );
    }

    $sport_branch = (string) ( get_post_meta( $salon_id, 'spor_dali', true ) ?: 'futbol' );
    $total_price  = (float) ( get_post_meta( $salon_id, 'saatlik_ucret', true ) ?: 1200 );

    if ( '' === trim( $title ) ) {
        $sport_lbl = function_exists( 'ls_get_sport_label' ) ? ls_get_sport_label( $sport_branch ) : ucfirst( $sport_branch );
        $title     = sprintf( '%s Maçı (%d Kişilik)', $sport_lbl, $max_players );
    }

    $initial_players = array( $user_id );
    $status          = ( count( $initial_players ) >= $max_players ) ? 'dolu' : 'acik';

    $inserted = $wpdb->insert(
        $table,
        array(
            'creator_id'      => $user_id,
            'salon_id'        => $salon_id,
            'sport_branch'    => $sport_branch,
            'title'           => $title,
            'match_date'      => $match_date,
            'match_time'      => $match_time,
            'max_players'     => $max_players,
            'current_players' => wp_json_encode( $initial_players ),
            'total_price'     => $total_price,
            'skill_level'     => $skill_level,
            'notes'           => $notes,
            'status'          => $status,
            'created_at'      => current_time( 'mysql' ),
        ),
        array( '%d', '%d', '%s', '%s', '%s', '%s', '%d', '%s', '%f', '%s', '%s', '%s', '%s' )
    );

    if ( ! $inserted ) {
        wp_send_json_error( array( 'message' => 'Maç ilanı kaydedilirken bir veritabanı hatası oluştu.' ) );
    }

    $new_id    = (int) $wpdb->insert_id;
    $new_match = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d LIMIT 1", $new_id ) );

    wp_send_json_success(
        array(
            'match_id' => $new_id,
            'cardHtml' => $new_match ? ls_render_match_card_html( $new_match ) : '',
            'message'  => 'Yeni maç ilanınız başarıyla yayınlandı! Kişi başı ücret otomatik hesaplandı.',
        )
    );
}
add_action( 'wp_ajax_ls_create_match', 'ls_ajax_create_match' );

/**
 * AJAX: Join or Leave an existing match with live capacity & status updates.
 */
function ls_ajax_toggle_match_join() {
    check_ajax_referer( 'ls_matchmaking_nonce', 'nonce' );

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

    global $wpdb;
    $table    = $wpdb->prefix . 'ls_matches';
    $match_id = isset( $_POST['match_id'] ) ? absint( $_POST['match_id'] ) : 0;
    $user_id  = get_current_user_id();

    if ( ! $match_id ) {
        wp_send_json_error( array( 'message' => 'Geçersiz maç ilanı.' ) );
    }

    $match = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d LIMIT 1", $match_id ) );
    if ( ! $match ) {
        wp_send_json_error( array( 'message' => 'Bu maç ilanı bulunamadı veya kaldırılmış.' ) );
    }

    $players     = ls_decode_match_players( (string) $match->current_players );
    $max_players = max( 2, (int) $match->max_players );
    $already_in  = in_array( $user_id, $players, true );

    if ( $already_in ) {
        $players = array_values( array_diff( $players, array( $user_id ) ) );
        $joined  = false;
        $msg     = 'Maç kadrosundan ayrıldınız. Kontenjan tekrar açıldı.';
    } else {
        if ( count( $players ) >= $max_players ) {
            wp_send_json_error( array( 'message' => 'Üzgünüz, bu maçın kadrosu dolmuştur.' ) );
        }
        $players[] = $user_id;
        $joined    = true;
        $msg       = 'Harika! Maç kadrosuna başarıyla katıldınız.';
    }

    $new_count  = count( $players );
    $new_status = ( $new_count >= $max_players ) ? 'dolu' : 'acik';
    $per_person = (int) round( (float) $match->total_price / $max_players );
    $pct        = min( 100, (int) round( ( $new_count / $max_players ) * 100 ) );

    $wpdb->update(
        $table,
        array(
            'current_players' => wp_json_encode( $players ),
            'status'          => $new_status,
        ),
        array( 'id' => $match_id ),
        array( '%s', '%s' ),
        array( '%d' )
    );

    wp_send_json_success(
        array(
            'match_id'       => $match_id,
            'joined'         => $joined,
            'current_count'  => $new_count,
            'max_players'    => $max_players,
            'status'         => $new_status,
            'is_full'        => ( 'dolu' === $new_status ),
            'pct'            => $pct,
            'per_person_fmt' => number_format( $per_person, 0, ',', '.' ) . ' ₺',
            'message'        => $msg,
        )
    );
}
add_action( 'wp_ajax_ls_toggle_match_join', 'ls_ajax_toggle_match_join' );

/**
 * AJAX: Admin-only moderation delete for any match card.
 */
function ls_ajax_delete_match() {
    check_ajax_referer( 'ls_matchmaking_nonce', 'nonce' );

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

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array( 'message' => 'Bu işlemi yalnızca yöneticiler gerçekleştirebilir.' ), 403 );
    }

    global $wpdb;
    $table    = $wpdb->prefix . 'ls_matches';
    $match_id = isset( $_POST['match_id'] ) ? absint( $_POST['match_id'] ) : 0;

    if ( ! $match_id ) {
        wp_send_json_error( array( 'message' => 'Geçersiz maç numarası.' ) );
    }

    $deleted = $wpdb->delete( $table, array( 'id' => $match_id ), array( '%d' ) );
    if ( ! $deleted ) {
        wp_send_json_error( array( 'message' => 'İlan silinemedi veya zaten kaldırılmış.' ) );
    }

    wp_send_json_success(
        array(
            'match_id' => $match_id,
            'message'  => sprintf( '#%d numaralı maç ilanı yönetici yetkisiyle kaldırıldı.', $match_id ),
        )
    );
}
add_action( 'wp_ajax_ls_delete_match', 'ls_ajax_delete_match' );
