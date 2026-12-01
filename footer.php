<?php
/**
 * Theme Footer Template
 *
 * Semantic HTML5 Turkish footer with facility architecture overview, amenities, and quick links.
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;
?>
</main><!-- #primary-content -->

<footer class="ls-footer" role="contentinfo">
    <div class="ls-container">
        <div class="ls-footer-grid">
            <div class="ls-footer-col">
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="ls-brand">
                    <span class="ls-brand__mark" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#F5EFE6" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 2L15.09 8.26L22 9.27L17 14.14L18.18 21.02L12 17.77L5.82 21.02L7 14.14L2 9.27L8.91 8.26L12 2Z"/>
                        </svg>
                    </span>
                    <span class="ls-brand__text">
                        <span class="ls-brand__title">LEGENDARY SPORTS</span>
                        <span class="ls-brand__subtitle">Mimari Spor Kompleksi</span>
                    </span>
                </a>
                <p style="font-size: 0.9rem; color: var(--ls-text-muted);">
                    Açık hava sahaları ve iki katlı modern mimari spor kompleksiyle 8 olimpik branşta bireysel PT, grupsal antrenman ve saatlik saha kiralama deneyimi.
                </p>
                <div class="ls-flex-wrap">
                    <span class="ls-badge ls-badge--accent">WCAG 2.1 AA+ Uyumlu</span>
                    <span class="ls-badge">7/24 Akıllı Rezervasyon</span>
                </div>
            </div>

            <div class="ls-footer-col">
                <h2 class="ls-footer-title">Hızlı Erişim</h2>
                <ul class="ls-footer-links">
                    <li><a href="<?php echo esc_url( ls_get_page_url( 'pt-paketler' ) ); ?>">Bireysel &amp; Grupsal PT Paketleri</a></li>
                    <li><a href="<?php echo esc_url( ls_get_page_url( 'antrenorler' ) ); ?>">Uzman Antrenör Kadromuz</a></li>
                    <li><a href="<?php echo esc_url( ls_get_page_url( 'salonlar-ve-kiralama' ) ); ?>">Saha &amp; Salon Kiralama</a></li>
                    <li><a href="<?php echo esc_url( ls_get_page_url( 'mac-bul' ) ); ?>">Maç Bul (Rakip &amp; Takım Bul)</a></li>
                    <li><a href="<?php echo esc_url( ls_get_page_url( 'uyelik-planlari' ) ); ?>">Üyelik Planları &amp; Fiyatlar</a></li>
                    <li><a href="<?php echo esc_url( ls_get_page_url( 'uye-paneli' ) ); ?>">Dijital QR Üye Paneli</a></li>
                </ul>
            </div>

            <div class="ls-footer-col">
                <h2 class="ls-footer-title">Mimari Kampüs Alanları</h2>
                <ul class="ls-footer-links">
                    <li><a href="<?php echo esc_url( ls_get_page_url( 'salonlar-ve-kiralama' ) ); ?>?konum=acik">Açık Alan (Futbol, Tenis, Voleybol, Havuz)</a></li>
                    <li><a href="<?php echo esc_url( ls_get_page_url( 'salonlar-ve-kiralama' ) ); ?>?konum=kat_1">1. Kat — Kapalı Salonlar &amp; Boks Ringi</a></li>
                    <li><a href="<?php echo esc_url( ls_get_page_url( 'salonlar-ve-kiralama' ) ); ?>?konum=kat_2">2. Kat — Fitness, Masa Tenisi &amp; Kafe</a></li>
                </ul>
            </div>

            <?php
            $ls_club          = function_exists( 'ls_get_club_settings' ) ? ls_get_club_settings() : array();
            $ls_club_phone    = (string) ( $ls_club['phone'] ?? '+90 (212) 480 90 10' );
            $ls_club_email    = (string) ( $ls_club['email'] ?? 'iletisim@legendarysports.com.tr' );
            $ls_club_address  = (string) ( $ls_club['address'] ?? 'Levent Spor Bulvarı No: 42, Beşiktaş / İstanbul' );
            $ls_club_hours    = (string) ( $ls_club['working_hours'] ?? 'Hafta İçi: 06:00 - 23:00 | Hafta Sonu: 08:00 - 22:00' );
            $ls_phone_href    = preg_replace( '/[^0-9+]/', '', $ls_club_phone );
            ?>
            <div class="ls-footer-col">
                <h2 class="ls-footer-title">Tesis İletişim &amp; Saatler</h2>
                <ul class="ls-footer-links">
                    <li>
                        <a href="<?php echo esc_url( 'tel:' . $ls_phone_href ); ?>">
                            Telefon: <?php echo esc_html( $ls_club_phone ); ?>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo esc_url( 'mailto:' . $ls_club_email ); ?>">
                            E-posta: <?php echo esc_html( $ls_club_email ); ?>
                        </a>
                    </li>
                    <li><span>Adres: <?php echo esc_html( $ls_club_address ); ?></span></li>
                    <li><span>Çalışma Saatleri: <?php echo esc_html( $ls_club_hours ); ?></span></li>
                    <li>
                        <a
                            href="https://github.com/suheyp-dot"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="ls-footer-social-link"
                            aria-label="GitHub profilini ziyaret et: suheyp-dot"
                        >
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M12 .5C5.65.5.5 5.65.5 12c0 5.08 3.29 9.39 7.86 10.91.57.1.78-.25.78-.55 0-.27-.01-1.16-.02-2.11-3.2.7-3.87-1.36-3.87-1.36-.52-1.33-1.28-1.69-1.28-1.69-1.05-.72.08-.7.08-.7 1.16.08 1.77 1.19 1.77 1.19 1.03 1.76 2.7 1.25 3.36.96.1-.75.4-1.25.73-1.54-2.55-.29-5.24-1.28-5.24-5.69 0-1.26.45-2.29 1.19-3.09-.12-.29-.52-1.46.11-3.05 0 0 .97-.31 3.18 1.18a11.06 11.06 0 0 1 5.79 0c2.2-1.49 3.17-1.18 3.17-1.18.63 1.59.23 2.76.11 3.05.74.8 1.19 1.83 1.19 3.09 0 4.42-2.69 5.39-5.26 5.68.41.36.78 1.06.78 2.14 0 1.55-.01 2.79-.01 3.17 0 .31.21.66.79.55A11.51 11.51 0 0 0 23.5 12C23.5 5.65 18.35.5 12 .5Z"/>
                            </svg>
                            <span>GitHub: @suheyp-dot</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <div class="ls-footer-bottom">
            <p>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> Legendary Sports Kompleksi. Tüm hakları saklıdır.</p>
            <div class="ls-footer-bottom__right">
                <a
                    href="https://github.com/suheyp-dot"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="ls-dev-github-link"
                    aria-label="Geliştirici GitHub profili: suheyp-dot"
                >
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M12 .5C5.65.5.5 5.65.5 12c0 5.08 3.29 9.39 7.86 10.91.57.1.78-.25.78-.55 0-.27-.01-1.16-.02-2.11-3.2.7-3.87-1.36-3.87-1.36-.52-1.33-1.28-1.69-1.28-1.69-1.05-.72.08-.7.08-.7 1.16.08 1.77 1.19 1.77 1.19 1.03 1.76 2.7 1.25 3.36.96.1-.75.4-1.25.73-1.54-2.55-.29-5.24-1.28-5.24-5.69 0-1.26.45-2.29 1.19-3.09-.12-.29-.52-1.46.11-3.05 0 0 .97-.31 3.18 1.18a11.06 11.06 0 0 1 5.79 0c2.2-1.49 3.17-1.18 3.17-1.18.63 1.59.23 2.76.11 3.05.74.8 1.19 1.83 1.19 3.09 0 4.42-2.69 5.39-5.26 5.68.41.36.78 1.06.78 2.14 0 1.55-.01 2.79-.01 3.17 0 .31.21.66.79.55A11.51 11.51 0 0 0 23.5 12C23.5 5.65 18.35.5 12 .5Z"/>
                    </svg>
                    <span>Geliştirici: @suheyp-dot</span>
                </a>
                <a href="<?php echo esc_url( ls_get_page_url( 'giris-yap' ) ); ?>">Üye Girişi</a>
                <a href="<?php echo esc_url( ls_get_page_url( 'kayit-ol' ) ); ?>">Yeni Kayıt</a>
            </div>
        </div>
    </div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
