<?php
/**
 * Template Name: Üyelik Planları
 *
 * Sport-specific subscription plans (`page-uyelik-planlari.php`) wired live to
 * `ls_membership_plans_config` (Admin > Legendary Yönetim > Üyelik Fiyatları)
 * with Aylık / 3 Aylık / Yıllık billing switcher and 1-click activation.
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;

$ls_plans    = function_exists( 'ls_get_membership_plans_config' ) ? ls_get_membership_plans_config() : array();
$ls_branches = function_exists( 'ls_get_sport_branches' ) ? ls_get_sport_branches() : array();

$ls_max_d3  = 0;
$ls_max_d12 = 0;
foreach ( $ls_plans as $p_item ) {
    $ls_max_d3  = max( $ls_max_d3, (int) ( $p_item['discount_3m'] ?? 0 ) );
    $ls_max_d12 = max( $ls_max_d12, (int) ( $p_item['discount_12m'] ?? 20 ) );
}

get_header();
?>

<section class="ls-section">
    <div class="ls-container ls-flex-col ls-gap-lg">
        <!-- Header & Sport Branch Selector -->
        <div class="ls-glass-panel" style="padding: clamp(2rem, 4vw, 3rem); display: flex; flex-direction: column; gap: 1.5rem;">
            <div class="ls-flex-between" style="flex-wrap: wrap;">
                <div class="ls-flex-col ls-gap-xs">
                    <span class="ls-badge ls-badge--accent">DİJİTAL QR KARTLI KULÜP ÜYELİĞİ</span>
                    <h1>Üyelik Planları ve Branş Abonelikleri</h1>
                    <p style="max-width: 740px;">
                        İster tek bir olimpik branşta uzmanlaşın, ister tüm açık kampüs ve 2 katlı kapalı kompleksimize sınırsız erişin. Aboneliğinizi başlattığınız anda <strong>3B Dijital QR Üyelik Kartınız</strong> aktifleşir.
                    </p>
                </div>

                <!-- Sport Branch Picker for Membership -->
                <div class="ls-card" style="padding: 1.15rem 1.35rem; min-width: min(100%, 320px);">
                    <label for="ls-membership-sport-select" class="ls-label">Üyelik Spor Branşı Tercihiniz:</label>
                    <select id="ls-membership-sport-select" class="ls-select">
                        <option value="Tüm Spor Branşları (8 Branş VIP)">Tüm Spor Branşları (8 Olimpik Branş Tam Erişim)</option>
                        <?php foreach ( $ls_branches as $label ) : ?>
                            <option value="<?php echo esc_attr( $label . ' Branş Üyeliği' ); ?>">
                                <?php echo esc_html( $label . ' + Fitness & Tesis Olanakları' ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Billing Period Switcher: Aylık / 3 Aylık / Yıllık -->
            <div class="ls-filter-bar" role="tablist" aria-label="Üyelik Faturalama Dönemi" id="ls-billing-period-bar">
                <button type="button" class="ls-filter-tab is-active" role="tab" aria-selected="true" data-ls-billing-months="1">
                    Aylık Ödeme (1 Ay)
                </button>
                <button type="button" class="ls-filter-tab" role="tab" aria-selected="false" data-ls-billing-months="3">
                    3 Aylık Paket<?php echo $ls_max_d3 > 0 ? esc_html( ' (%' . $ls_max_d3 . '’e Varan İndirim)' ) : ''; ?>
                </button>
                <button type="button" class="ls-filter-tab" role="tab" aria-selected="false" data-ls-billing-months="12">
                    Yıllık VIP Paket<?php echo $ls_max_d12 > 0 ? esc_html( ' (%' . $ls_max_d12 . '’e Varan İndirim)' ) : ''; ?>
                </button>
            </div>
        </div>

        <!-- Subscription Plans Grid -->
        <div class="ls-grid-3" id="ls-plans-grid">
            <?php
            $card_index = 0;
            foreach ( $ls_plans as $plan_key => $plan ) :
                $monthly_price = (int) ( $plan['monthly_price'] ?? 3250 );
                $discount_3m   = (int) ( $plan['discount_3m'] ?? 10 );
                $discount_12m  = (int) ( $plan['discount_12m'] ?? 20 );
                $is_featured   = ! empty( $plan['featured'] );
                $badge_text    = trim( (string) ( $plan['badge'] ?? '' ) );
                $features      = isset( $plan['features'] ) && is_array( $plan['features'] ) ? $plan['features'] : array();
                ?>
                <article
                    class="ls-card ls-card--interactive js-membership-plan-card"
                    data-plan-key="<?php echo esc_attr( (string) $plan_key ); ?>"
                    data-monthly-price="<?php echo esc_attr( (string) $monthly_price ); ?>"
                    data-discount-3m="<?php echo esc_attr( (string) $discount_3m ); ?>"
                    data-discount-12m="<?php echo esc_attr( (string) $discount_12m ); ?>"
                    data-reveal="up"
                    data-reveal-delay="<?php echo esc_attr( (string) ( $card_index * 65 ) ); ?>"
                    style="<?php echo $is_featured ? 'border-color: var(--ls-accent); box-shadow: var(--ls-shadow-glow);' : ''; ?>"
                >
                    <div class="ls-flex-between">
                        <?php if ( '' !== $badge_text ) : ?>
                            <span class="ls-badge <?php echo $is_featured ? 'ls-badge--accent' : 'ls-badge--success'; ?>">
                                <?php echo esc_html( $badge_text ); ?>
                            </span>
                        <?php endif; ?>
                        <span class="ls-badge js-plan-savings-badge">1 Ay Süreli</span>
                    </div>

                    <div class="ls-flex-col ls-gap-xs">
                        <h2 class="ls-heading-3"><?php echo esc_html( (string) $plan['name'] ); ?></h2>
                        <p style="font-size: 0.9rem;"><?php echo esc_html( (string) $plan['description'] ); ?></p>
                    </div>

                    <div class="ls-glass-panel" style="padding: 1.25rem; display: flex; flex-direction: column; gap: 0.35rem;">
                        <div class="ls-price-tag">
                            <span class="ls-price-amount js-plan-total-amount"><?php echo esc_html( number_format( $monthly_price, 0, ',', '.' ) ); ?> ₺</span>
                            <span class="ls-price-period js-plan-period-label">/ Ay</span>
                        </div>
                        <span class="js-plan-monthly-breakdown" style="font-size: 0.82rem; color: var(--ls-secondary);">
                            Aylık Maliyet: <strong><?php echo esc_html( number_format( $monthly_price, 0, ',', '.' ) ); ?> ₺ / Ay</strong>
                        </span>
                    </div>

                    <ul class="ls-check-list">
                        <?php foreach ( $features as $feature ) : ?>
                            <li class="ls-check-item">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                    <polyline points="20 6 9 17 4 12"></polyline>
                                </svg>
                                <span><?php echo esc_html( (string) $feature ); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <div style="margin-top: auto; padding-top: 0.75rem;">
                        <button
                            type="button"
                            class="ls-btn <?php echo $is_featured ? 'ls-btn--primary' : 'ls-btn--secondary'; ?> ls-btn--lg ls-btn--full js-ls-subscribe-btn"
                            data-plan-id="<?php echo esc_attr( (string) $plan_key ); ?>"
                            data-plan-name="<?php echo esc_attr( (string) $plan['name'] ); ?>"
                            data-plan-duration="1"
                            data-plan-price="<?php echo esc_attr( (string) $monthly_price ); ?>"
                        >
                            Hemen Abone Ol
                        </button>
                    </div>
                </article>
                <?php
                $card_index++;
            endforeach;
            ?>
        </div>
    </div>
</section>

<?php
get_footer();
