<?php
/**
 * Template Name: Kayıt Ol (Yeni Üyelik)
 *
 * Custom branded Turkish Registration Page (`page-kayit.php`) with sport branch and plan selection.
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;

if ( is_user_logged_in() ) {
    wp_safe_redirect( ls_get_page_url( 'uye-paneli' ) );
    exit;
}

$ls_error_msg = function_exists( 'ls_get_auth_error' ) ? ls_get_auth_error() : '';
$ls_branches  = function_exists( 'ls_get_sport_branches' ) ? ls_get_sport_branches() : array();
$ls_plans     = function_exists( 'ls_get_membership_plans_catalog' ) ? ls_get_membership_plans_catalog() : array();

get_header();
?>

<section class="ls-auth-section">
    <div class="ls-container">
        <div class="ls-auth-shell" style="margin-inline: auto;">
            <!-- Left Showcase Panel -->
            <div class="ls-auth-showcase">
                <div class="ls-flex-col ls-gap-md">
                    <span class="ls-badge ls-badge--accent">YENİ ÜYELİK KAYDI</span>
                    <h1>Legendary Sports Ailesine Katılın</h1>
                    <p>
                        Kayıt işleminizi tamamladığınız anda isminize özel <strong>3B Dijital QR Üyelik Kartınız</strong> oluşturulur; seçtiğiniz spor branşında PT randevusu ve saha kiralama ayrıcalıklarımız hemen aktifleşir.
                    </p>
                </div>

                <div class="ls-flex-col ls-gap-sm">
                    <div class="ls-card" style="padding: 1.15rem;">
                        <div class="ls-flex-between">
                            <strong style="color: var(--ls-text-light);">8 Olimpik Spor Branşı</strong>
                            <span class="ls-badge ls-badge--success">Aktif</span>
                        </div>
                        <p style="font-size: 0.85rem;">Futbol, Basketbol, Tenis, Voleybol, Yüzme, Boks, Fitness &amp; Gym ve Masa Tenisi.</p>
                    </div>

                    <div class="ls-card" style="padding: 1.15rem;">
                        <div class="ls-flex-between">
                            <strong style="color: var(--ls-text-light);">Tesis Olanakları Dahil</strong>
                            <span class="ls-badge">VIP Standart</span>
                        </div>
                        <p style="font-size: 0.85rem;">Akıllı Soyunma Odaları, Yağmur Duş, 250 Araçlık Otopark ve Legendary Kafe &amp; Vitamin Bar.</p>
                    </div>
                </div>
            </div>

            <!-- Right Registration Form Card -->
            <div class="ls-glass-panel ls-auth-card">
                <div class="ls-flex-col ls-gap-xs">
                    <span class="ls-badge ls-badge--accent">Hızlı Dijital Kayıt</span>
                    <h2>Yeni Üye Hesabı Oluştur</h2>
                    <p style="font-size: 0.925rem;">Formu eksiksiz doldurarak üyelik kartınızı anında oluşturun.</p>
                </div>

                <?php if ( '' !== $ls_error_msg ) : ?>
                    <div class="ls-alert ls-alert--error" role="alert">
                        <span><?php echo esc_html( $ls_error_msg ); ?></span>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?php echo esc_url( ls_get_page_url( 'kayit-ol' ) ); ?>" class="ls-form" novalidate>
                    <?php wp_nonce_field( 'ls_user_register', 'ls_register_nonce' ); ?>
                    <input type="hidden" name="ls_auth_action" value="register">
                    <?php if ( ! empty( $_GET['redirect_to'] ) ) : ?>
                        <input type="hidden" name="redirect_to" value="<?php echo esc_url( wp_unslash( $_GET['redirect_to'] ) ); ?>">
                    <?php endif; ?>

                    <div class="ls-form-row">
                        <div class="ls-field">
                            <label for="ls_reg_fullname" class="ls-label">Adınız ve Soyadınız *</label>
                            <input
                                type="text"
                                id="ls_reg_fullname"
                                name="full_name"
                                class="ls-input"
                                placeholder="Örn: Kaan Demir"
                                value="<?php echo isset( $_POST['full_name'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['full_name'] ) ) ) : ''; ?>"
                                required
                                autocomplete="name"
                            >
                        </div>

                        <div class="ls-field">
                            <label for="ls_reg_username" class="ls-label">Kullanıcı Adı *</label>
                            <input
                                type="text"
                                id="ls_reg_username"
                                name="user_login"
                                class="ls-input"
                                placeholder="Örn: kaandemir"
                                value="<?php echo isset( $_POST['user_login'] ) ? esc_attr( sanitize_user( wp_unslash( $_POST['user_login'] ) ) ) : ''; ?>"
                                required
                                autocomplete="username"
                            >
                        </div>
                    </div>

                    <div class="ls-form-row">
                        <div class="ls-field">
                            <label for="ls_reg_email" class="ls-label">E-Posta Adresiniz *</label>
                            <input
                                type="email"
                                id="ls_reg_email"
                                name="user_email"
                                class="ls-input"
                                placeholder="ornek@eposta.com"
                                value="<?php echo isset( $_POST['user_email'] ) ? esc_attr( sanitize_email( wp_unslash( $_POST['user_email'] ) ) ) : ''; ?>"
                                required
                                autocomplete="email"
                            >
                        </div>

                        <div class="ls-field">
                            <label for="ls_reg_phone" class="ls-label">Cep Telefonu</label>
                            <input
                                type="tel"
                                id="ls_reg_phone"
                                name="phone"
                                class="ls-input"
                                placeholder="05XX XXX XX XX"
                                value="<?php echo isset( $_POST['phone'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['phone'] ) ) ) : ''; ?>"
                                autocomplete="tel"
                            >
                        </div>
                    </div>

                    <div class="ls-form-row">
                        <div class="ls-field">
                            <label for="ls_reg_sport" class="ls-label">İlgilendiğiniz Ana Spor Branşı</label>
                            <select id="ls_reg_sport" name="favorite_sport" class="ls-select">
                                <?php foreach ( $ls_branches as $key => $label ) : ?>
                                    <option value="<?php echo esc_attr( $key ); ?>">
                                        <?php echo esc_html( $label ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="ls-field">
                            <label for="ls_reg_plan" class="ls-label">Başlangıç Üyelik Paketi</label>
                            <select id="ls_reg_plan" name="initial_plan" class="ls-select">
                                <?php foreach ( $ls_plans as $plan ) : ?>
                                    <option value="<?php echo esc_attr( $plan['id'] ); ?>">
                                        <?php echo esc_html( $plan['plan_name'] . ' (' . number_format( (float) $plan['price'], 0, ',', '.' ) . ' TL)' ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="ls-form-row">
                        <div class="ls-field">
                            <label for="ls_reg_pass" class="ls-label">Şifre Oluşturun (En az 6 karakter) *</label>
                            <input
                                type="password"
                                id="ls_reg_pass"
                                name="user_pass"
                                class="ls-input"
                                placeholder="••••••••"
                                required
                                autocomplete="new-password"
                            >
                        </div>

                        <div class="ls-field">
                            <label for="ls_reg_pass_confirm" class="ls-label">Şifre Tekrar *</label>
                            <input
                                type="password"
                                id="ls_reg_pass_confirm"
                                name="user_pass_confirm"
                                class="ls-input"
                                placeholder="••••••••"
                                required
                                autocomplete="new-password"
                            >
                        </div>
                    </div>

                    <button type="submit" class="ls-btn ls-btn--primary ls-btn--lg ls-btn--full">
                        Üyeliğimi Oluştur ve Panele Geç
                    </button>
                </form>

                <?php
                $ls_login_cross_url = ! empty( $_GET['redirect_to'] )
                    ? add_query_arg( 'redirect_to', rawurlencode( esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) ), ls_get_page_url( 'giris-yap' ) )
                    : ls_get_page_url( 'giris-yap' );
                ?>
                <div style="border-top: 1px solid var(--ls-border-subtle); padding-top: 1.25rem; text-align: center;">
                    <p style="font-size: 0.925rem;">
                        Zaten bir hesabınız var mı?
                        <a href="<?php echo esc_url( $ls_login_cross_url ); ?>" style="color: var(--ls-accent-hover); font-weight: 700;">
                            Giriş Yapın &rarr;
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php
get_footer();
