<?php
/**
 * Template Name: Maç Bul (Rakip & Takım Bul)
 *
 * Interactive Turkish Matchmaking & Automatic Court Price Splitting page (`page-mac-bul.php`).
 * - "+ Yeni Maç İlanı Yayınla" Modal with automatic court hourly rate lookup & live per-person fee preview
 * - Filterable open matches grid by sport branch
 * - Live player progress bar, AJAX "Maça Katıl" / "Ayrıl", and Admin moderation delete button
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;

$ls_matches    = function_exists( 'ls_get_all_matches' ) ? ls_get_all_matches( 60 ) : array();
$ls_branches   = function_exists( 'ls_get_sport_branches' ) ? ls_get_sport_branches() : array();
$ls_time_slots = function_exists( 'ls_get_daily_time_slots' ) ? ls_get_daily_time_slots() : array( '18:00 - 19:00', '19:00 - 20:00', '20:00 - 21:00' );
$ls_salons     = get_posts(
    array(
        'post_type'      => 'salon',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'orderby'        => 'title',
        'order'          => 'ASC',
    )
);
$ls_tomorrow   = gmdate( 'Y-m-d', strtotime( '+1 day' ) );
$ls_logged_in  = is_user_logged_in();

$ls_first_price = ! empty( $ls_salons ) ? (int) ( get_post_meta( $ls_salons[0]->ID, 'saatlik_ucret', true ) ?: 1200 ) : 1200;

get_header();
?>

<section class="ls-section">
    <div class="ls-container ls-flex-col ls-gap-lg">
        <!-- Hero Header & Sport Filter -->
        <div class="ls-glass-panel" style="padding: clamp(2rem, 4vw, 3rem); display: flex; flex-direction: column; gap: 1.5rem;">
            <div class="ls-flex-between" style="flex-wrap: wrap;">
                <div class="ls-flex-col ls-gap-xs">
                    <div class="ls-flex-wrap" style="gap: 0.5rem;">
                        <span class="ls-badge ls-badge--accent">RAKİP &amp; TAKIM BUL</span>
                        <span class="ls-badge ls-badge--success">Otomatik Kişi Başı Ücret Paylaşımı</span>
                    </div>
                    <h1>Maç Bul &amp; Takımını Tamamla</h1>
                    <p style="max-width: 740px;">
                        Eksik oyuncu arıyorsanız saniyeler içinde maç ilanı yayınlayın veya açık maçlara tek tıkla katılın. Saatlik saha kiralama ücreti toplam oyuncu sayısına göre <strong>otomatik bölünür</strong>.
                    </p>
                </div>

                <?php if ( $ls_logged_in ) : ?>
                    <button type="button" id="ls-open-match-modal-btn" class="ls-btn ls-btn--primary ls-btn--lg">
                        + Yeni Maç İlanı Yayınla
                    </button>
                <?php else : ?>
                    <button type="button" class="ls-btn ls-btn--primary ls-btn--lg js-ls-require-login" data-login-context="Yeni maç ilanı yayınlamak için üye girişi yapmanız gerekmektedir.">
                        + Yeni Maç İlanı Yayınla
                    </button>
                <?php endif; ?>
            </div>

            <!-- Sport Branch Filter Bar -->
            <div class="ls-filter-bar" role="tablist" aria-label="Spor Branşına Göre Maç Filtrele" data-ls-filter-group=".js-match-card">
                <button type="button" class="ls-filter-tab is-active" role="tab" aria-selected="true" data-ls-filter="all">
                    Tüm Branşlar (<?php echo count( $ls_matches ); ?>)
                </button>
                <?php foreach ( $ls_branches as $b_key => $b_label ) : ?>
                    <button type="button" class="ls-filter-tab" role="tab" aria-selected="false" data-ls-filter="<?php echo esc_attr( $b_key ); ?>">
                        <?php echo esc_html( $b_label ); ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Open Matches Grid -->
        <div class="ls-grid-3" id="ls-matches-grid">
            <?php if ( ! empty( $ls_matches ) ) : ?>
                <?php foreach ( $ls_matches as $match ) : ?>
                    <?php echo ls_render_match_card_html( $match ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <?php endforeach; ?>
            <?php else : ?>
                <div class="ls-glass-panel" id="ls-matches-empty-state" style="padding: 2rem; grid-column: 1 / -1; text-align: center;">
                    <p>Henüz yayınlanmış bir maç ilanı bulunmuyor. İlk maç ilanını siz oluşturabilirsiniz!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php if ( $ls_logged_in ) : ?>
<!-- =======================================================================
     "+ YENİ MAÇ İLANI YAYINLA" MODAL
     ======================================================================= -->
<div
    id="ls-create-match-modal"
    class="ls-modal-backdrop"
    role="dialog"
    aria-modal="true"
    aria-labelledby="ls-match-modal-title"
    aria-hidden="true"
>
    <div class="ls-modal-dialog">
        <div class="ls-flex-between" style="padding-bottom: 1rem; border-bottom: 1px solid var(--ls-border-subtle);">
            <div class="ls-flex-col" style="gap: 0.2rem;">
                <span class="ls-badge ls-badge--accent">OTOMATİK ÜCRET HESAPLAMA</span>
                <h2 id="ls-match-modal-title" class="ls-heading-3">Yeni Maç İlanı Yayınla</h2>
            </div>
            <button type="button" id="ls-close-match-modal-btn" class="ls-announcement-bar__close" aria-label="Pencereyi Kapat">✕</button>
        </div>

        <form id="ls-create-match-form" class="ls-form" style="padding-top: 1rem;">
            <div class="ls-field">
                <label for="ls_match_salon" class="ls-label">1. Spor Sahası / Salon Seçin *</label>
                <select id="ls_match_salon" name="salon_id" class="ls-select" required>
                    <?php foreach ( $ls_salons as $salon ) : ?>
                        <?php
                        $ucret   = (int) ( get_post_meta( $salon->ID, 'saatlik_ucret', true ) ?: 1200 );
                        $sp_key  = (string) ( get_post_meta( $salon->ID, 'spor_dali', true ) ?: 'futbol' );
                        $sp_lbl  = function_exists( 'ls_get_sport_label' ) ? ls_get_sport_label( $sp_key ) : $sp_key;
                        ?>
                        <option
                            value="<?php echo esc_attr( (string) $salon->ID ); ?>"
                            data-price="<?php echo esc_attr( (string) $ucret ); ?>"
                            data-sport="<?php echo esc_attr( $sp_key ); ?>"
                        >
                            <?php echo esc_html( sprintf( '[%s] %s — %s ₺/Saat', $sp_lbl, $salon->post_title, number_format( $ucret, 0, ',', '.' ) ) ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="ls-field">
                <label for="ls_match_title" class="ls-label">2. Maç Başlığı *</label>
                <input
                    type="text"
                    id="ls_match_title"
                    name="title"
                    class="ls-input"
                    placeholder="Örn: Akşam 7v7 Halı Saha Dostluk Maçı"
                    required
                >
            </div>

            <div class="ls-grid-2" style="gap: 1rem;">
                <div class="ls-field">
                    <label for="ls_match_date" class="ls-label">3. Maç Tarihi *</label>
                    <input
                        type="date"
                        id="ls_match_date"
                        name="match_date"
                        class="ls-input"
                        min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>"
                        value="<?php echo esc_attr( $ls_tomorrow ); ?>"
                        required
                    >
                </div>

                <div class="ls-field">
                    <label for="ls_match_time" class="ls-label">4. Saat Dilimi *</label>
                    <select id="ls_match_time" name="match_time" class="ls-select" required>
                        <?php foreach ( $ls_time_slots as $slot ) : ?>
                            <option value="<?php echo esc_attr( $slot ); ?>" <?php selected( $slot, '20:00 - 21:00' ); ?>>
                                <?php echo esc_html( $slot ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="ls-grid-2" style="gap: 1rem;">
                <div class="ls-field">
                    <label for="ls_match_max_players" class="ls-label">5. Toplam Oyuncu Sayısı *</label>
                    <select id="ls_match_max_players" name="max_players" class="ls-select" required>
                        <option value="2">2 Oyuncu (1v1 Tekler)</option>
                        <option value="4">4 Oyuncu (2v2 Çiftler)</option>
                        <option value="6">6 Oyuncu (3v3)</option>
                        <option value="10" selected>10 Oyuncu (5v5 Basketbol / Halı Saha)</option>
                        <option value="12">12 Oyuncu (6v6 Voleybol / Futbol)</option>
                        <option value="14">14 Oyuncu (7v7 Halı Saha)</option>
                    </select>
                </div>

                <div class="ls-field">
                    <label for="ls_match_skill" class="ls-label">6. Seviye *</label>
                    <select id="ls_match_skill" name="skill_level" class="ls-select" required>
                        <option value="Başlangıç">Başlangıç</option>
                        <option value="Orta" selected>Orta</option>
                        <option value="İleri">İleri</option>
                    </select>
                </div>
            </div>

            <div class="ls-field">
                <label for="ls_match_notes" class="ls-label">7. Maç Notu (İsteğe Bağlı)</label>
                <textarea id="ls_match_notes" name="notes" rows="2" class="ls-input" placeholder="Örn: Kaleci mevcut, yelekler tesisten..."></textarea>
            </div>

            <!-- Live Per-Person Cost Split Preview -->
            <div class="ls-glass-panel ls-match-live-preview">
                <div class="ls-flex-col" style="gap: 0.15rem;">
                    <span style="font-size: 0.74rem; color: var(--ls-secondary); font-weight: 700; letter-spacing: 0.06em;">OTOMATİK ÜCRET BÖLÜŞÜMÜ</span>
                    <span style="font-size: 0.85rem; color: var(--ls-text-muted);">
                        Toplam Saha Ücreti: <strong id="ls-preview-total-price" style="color: var(--ls-text-light);"><?php echo esc_html( number_format( $ls_first_price, 0, ',', '.' ) ); ?> ₺</strong>
                    </span>
                </div>
                <div class="ls-match-live-preview__badge">
                    <span>Kişi Başı Ücret:</span>
                    <strong id="ls-preview-per-person"><?php echo esc_html( number_format( (int) round( $ls_first_price / 10 ), 0, ',', '.' ) ); ?> ₺</strong>
                </div>
            </div>

            <div class="ls-flex-between" style="flex-wrap: wrap; padding-top: 0.25rem;">
                <button type="button" id="ls-cancel-match-modal-btn" class="ls-btn ls-btn--outline">Vazgeç</button>
                <button type="submit" id="ls-submit-match-btn" class="ls-btn ls-btn--primary ls-btn--lg">
                    Maç İlanını Yayınla
                </button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php
get_footer();
