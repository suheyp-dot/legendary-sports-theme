<?php
/**
 * Template Name: Giriş Yap (Üye Girişi)
 *
 * Custom branded Turkish Login Page (`page-giris.php`) with CSRF protection and demo quick-fill.
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;

if ( is_user_logged_in() ) {
    if ( current_user_can( 'manage_options' ) ) {
        wp_safe_redirect( admin_url( 'admin.php?page=legendary-yonetim' ) );
    } else {
        wp_safe_redirect( ls_get_page_url( 'uye-paneli' ) );
    }
    exit;
}

$ls_error_msg   = function_exists( 'ls_get_auth_error' ) ? ls_get_auth_error() : '';
$ls_logged_out  = isset( $_GET['cikis'] ) && 'basarili' === $_GET['cikis'];

get_header();
?>

<section class="ls-auth-section">
    <div class="ls-container">
        <div class="ls-auth-shell" style="margin-inline: auto;">
            <!-- Left Showcase Panel -->
            <div class="ls-auth-showcase">
                <div class="ls-flex-col ls-gap-md">
                    <span class="ls-badge ls-badge--accent">LEGENDARY SPORTS ÜYE PORTALI</span>
                    <h1>Antrenmanınıza Kaldığınız Yerden Devam Edin</h1>
                    <p>
                        Üye panelinize giriş yaparak bireysel veya grupsal PT randevularınızı yönetebilir, açık kampüs ve 2 katlı kapalı kompleksimizdeki sahaları saatlik kiralayabilir ve 3B Dijital QR Üyelik Kartınızı görüntüleyebilirsiniz.
                    </p>
                </div>

                <div class="ls-card" style="background: rgba(139, 92, 246, 0.12); border-color: rgba(139, 92, 246, 0.35); padding: 1.25rem;">
                    <span class="ls-badge ls-badge--accent">Hazır Demo Hesapları</span>
                    <div class="ls-flex-col" style="gap: 0.45rem; font-size: 0.86rem; color: var(--ls-text-light);">
                        <span><strong>Üye (Lara):</strong> <code>uye_demo</code> / <code>Uye123!</code> (VIP QR: <code>LS-2026-DEMO</code>)</span>
                        <span><strong>Yönetici:</strong> <code>admin_demo</code> / <code>Admin123!</code> (Tam Yönetim)</span>
                    </div>
                </div>

                <div class="ls-grid-2" style="gap: 1rem;">
                    <div class="ls-card" style="padding: 1rem;">
                        <strong style="color: var(--ls-text-light); font-size: 0.95rem;">Üye Girişi &rarr; Üye Paneli</strong>
                        <span style="font-size: 0.825rem; color: var(--ls-text-muted);">3B Dijital QR Kart, Randevular ve Maç Bul</span>
                    </div>
                    <div class="ls-card" style="padding: 1rem; border-color: rgba(139, 92, 246, 0.35);">
                        <strong style="color: #DDD6FE; font-size: 0.95rem;">Yönetici Girişi &rarr; Legendary Yönetim</strong>
                        <span style="font-size: 0.825rem; color: var(--ls-text-muted);">Yönetim Paneli &amp; Canlı QR Turnike Kontrolü</span>
                    </div>
                </div>
            </div>

            <!-- Right Login Form Card -->
            <div class="ls-glass-panel ls-auth-card">
                <div class="ls-flex-col ls-gap-xs">
                    <span class="ls-badge">Güvenli Oturum</span>
                    <h2>Üye Girişi Yap</h2>
                    <p style="font-size: 0.925rem;">Legendary Sports hesabınıza erişmek için bilgilerinizi girin.</p>
                </div>

                <?php if ( $ls_logged_out ) : ?>
                    <div class="ls-alert ls-alert--success" role="status">
                        <span>Oturumunuz güvenli bir şekilde sonlandırıldı. Tekrar görüşmek üzere!</span>
                    </div>
                <?php endif; ?>

                <?php if ( '' !== $ls_error_msg ) : ?>
                    <div class="ls-alert ls-alert--error" role="alert">
                        <span><?php echo esc_html( $ls_error_msg ); ?></span>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?php echo esc_url( ls_get_page_url( 'giris-yap' ) ); ?>" class="ls-form" novalidate>
                    <?php wp_nonce_field( 'ls_user_login', 'ls_login_nonce' ); ?>
                    <input type="hidden" name="ls_auth_action" value="login">
                    <?php if ( ! empty( $_GET['redirect_to'] ) ) : ?>
                        <input type="hidden" name="redirect_to" value="<?php echo esc_url( wp_unslash( $_GET['redirect_to'] ) ); ?>">
                    <?php endif; ?>

                    <div class="ls-field">
                        <label for="ls_login_user" class="ls-label">Kullanıcı Adı veya E-Posta Adresi *</label>
                        <input
                            type="text"
                            id="ls_login_user"
                            name="user_login"
                            class="ls-input"
                            placeholder="Örn: legendary_uye veya uye@legendarysports.com.tr"
                            value="<?php echo isset( $_POST['user_login'] ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['user_login'] ) ) ) : ''; ?>"
                            required
                            autocomplete="username"
                        >
                    </div>

                    <div class="ls-field">
                        <label for="ls_login_pass" class="ls-label">Şifreniz *</label>
                        <input
                            type="password"
                            id="ls_login_pass"
                            name="user_password"
                            class="ls-input"
                            placeholder="••••••••••••"
                            required
                            autocomplete="current-password"
                        >
                    </div>

                    <div class="ls-flex-between">
                        <label class="ls-checkbox-label">
                            <input type="checkbox" name="remember" value="1" checked>
                            <span>Beni Hatırla</span>
                        </label>
                    </div>

                    <button type="submit" class="ls-btn ls-btn--primary ls-btn--lg ls-btn--full">
                        Güvenli Giriş Yap
                    </button>
                    <p style="font-size: 0.78rem; color: var(--ls-text-muted); text-align: center;">
                        Yönetici hesapları otomatik olarak <strong>Legendary Yönetim</strong> paneline, kulüp üyeleri ise <strong>Üye Paneli</strong> ekranına yönlendirilir.
                    </p>
                </form>

                <!-- 1-Click Demo Quick-Fill Box -->
                <div class="ls-demo-fill-box">
                    <span class="ls-demo-fill-box__title">Hızlı Test Girişi (Demo)</span>
                    <div class="ls-demo-fill-box__actions">
                        <button
                            type="button"
                            class="ls-btn ls-btn--secondary ls-btn--sm"
                            onclick="document.getElementById('ls_login_user').value='uye_demo';document.getElementById('ls_login_pass').value='Uye123!';"
                        >
                            Üye Hesabını Doldur (Lara)
                        </button>
                        <button
                            type="button"
                            class="ls-btn ls-btn--outline ls-btn--sm"
                            style="border-color: rgba(139, 92, 246, 0.55); color: #DDD6FE;"
                            onclick="document.getElementById('ls_login_user').value='admin_demo';document.getElementById('ls_login_pass').value='Admin123!';"
                        >
                            Yönetici Hesabını Doldur
                        </button>
                    </div>
                </div>

                <?php
                $ls_reg_cross_url = ! empty( $_GET['redirect_to'] )
                    ? add_query_arg( 'redirect_to', rawurlencode( esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) ), ls_get_page_url( 'kayit-ol' ) )
                    : ls_get_page_url( 'kayit-ol' );
                ?>
                <div style="border-top: 1px solid var(--ls-border-subtle); padding-top: 1.25rem; text-align: center;">
                    <p style="font-size: 0.925rem;">
                        Henüz Legendary Sports üyesi değil misiniz?
                        <a href="<?php echo esc_url( $ls_reg_cross_url ); ?>" style="color: var(--ls-accent-hover); font-weight: 700;">
                            Hemen Ücretsiz Kayıt Olun &rarr;
                        </a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php
get_footer();
