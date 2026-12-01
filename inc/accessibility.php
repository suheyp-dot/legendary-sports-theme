<?php
/**
 * WCAG 2.1 AA+ Floating Turkish Accessibility Toolbar
 *
 * Outputs early state restoration in <head> (zero FOUC) and the accessible floating
 * toolbar widget in the footer across all frontend pages.
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;

/**
 * Restore saved accessibility preferences from localStorage in <head> before paint.
 */
function ls_output_early_a11y_bootstrap() {
    ?>
    <script>
    (function() {
        try {
            var raw = localStorage.getItem('ls_a11y_prefs');
            if (!raw) return;
            var prefs = JSON.parse(raw);
            var root = document.documentElement;
            if (prefs.fontScale && typeof prefs.fontScale === 'number') {
                root.style.setProperty('--ls-font-scale', String(prefs.fontScale));
            }
            if (prefs.highContrast) root.classList.add('ls-a11y-high-contrast');
            if (prefs.grayscale) root.classList.add('ls-a11y-grayscale');
            if (prefs.highlightLinks) root.classList.add('ls-a11y-highlight-links');
            if (prefs.reduceMotion) root.classList.add('ls-a11y-reduce-motion');
        } catch (e) {}
    })();
    </script>
    <?php
}
add_action( 'wp_head', 'ls_output_early_a11y_bootstrap', 5 );

/**
 * Render the floating Turkish WCAG 2.1 AA+ Accessibility Toolbar in the footer.
 */
function ls_render_accessibility_toolbar() {
    ?>
    <aside class="ls-a11y-widget" aria-label="Erişilebilirlik Kontrol Araçları">
        <div
            id="ls-a11y-panel"
            class="ls-a11y-panel"
            role="dialog"
            aria-modal="false"
            aria-labelledby="ls-a11y-panel-title"
            aria-hidden="true"
        >
            <div class="ls-a11y-header">
                <h2 id="ls-a11y-panel-title" class="ls-a11y-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <circle cx="12" cy="4.5" r="2"></circle>
                        <path d="M4 9h16"></path>
                        <path d="M12 9v5"></path>
                        <path d="M9 21l3-7 3 7"></path>
                    </svg>
                    <span>Erişilebilirlik Araçları</span>
                </h2>
                <button
                    type="button"
                    id="ls-a11y-close"
                    class="ls-a11y-close"
                    aria-label="Erişilebilirlik Panelini Kapat"
                >
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <div class="ls-a11y-controls">
                <!-- Font Size Controls -->
                <div class="ls-flex-col" style="gap: 0.35rem;">
                    <span style="font-size: 0.78rem; color: var(--ls-secondary); font-weight: 600;">Yazı Boyutu Ölçeği</span>
                    <div class="ls-a11y-font-row">
                        <button
                            type="button"
                            class="ls-btn ls-btn--outline ls-btn--sm"
                            id="ls-a11y-font-dec"
                            aria-label="Yazı Boyutunu Küçült"
                        >
                            A-
                        </button>
                        <span id="ls-a11y-font-value" style="font-size: 0.85rem; font-weight: 700; color: var(--ls-text-light);" aria-live="polite">
                            %100
                        </span>
                        <button
                            type="button"
                            class="ls-btn ls-btn--outline ls-btn--sm"
                            id="ls-a11y-font-inc"
                            aria-label="Yazı Boyutunu Büyüt"
                        >
                            A+
                        </button>
                    </div>
                </div>

                <?php if ( ! function_exists( 'ls_is_feature_enabled' ) || ls_is_feature_enabled( 'voice_reader' ) ) : ?>
                    <!-- Hover-to-Read Turkish Voice Assistant (TTS) -->
                    <button
                        type="button"
                        class="ls-a11y-btn"
                        data-a11y-toggle="voiceReader"
                        aria-pressed="false"
                    >
                        <span>Sesli Okuyucu (Üzerine Gelince Oku)</span>
                        <span class="ls-a11y-indicator" data-a11y-state>Kapalı</span>
                    </button>
                <?php endif; ?>

                <!-- High Contrast Mode -->
                <button
                    type="button"
                    class="ls-a11y-btn"
                    data-a11y-toggle="highContrast"
                    aria-pressed="false"
                >
                    <span>Yüksek Kontrast Modu</span>
                    <span class="ls-a11y-indicator" data-a11y-state>Kapalı</span>
                </button>

                <!-- Grayscale / Reading Mode -->
                <button
                    type="button"
                    class="ls-a11y-btn"
                    data-a11y-toggle="grayscale"
                    aria-pressed="false"
                >
                    <span>Gri Tonlama / Okuma Modu</span>
                    <span class="ls-a11y-indicator" data-a11y-state>Kapalı</span>
                </button>

                <!-- Highlight Links -->
                <button
                    type="button"
                    class="ls-a11y-btn"
                    data-a11y-toggle="highlightLinks"
                    aria-pressed="false"
                >
                    <span>Bağlantıları Vurgula</span>
                    <span class="ls-a11y-indicator" data-a11y-state>Kapalı</span>
                </button>

                <!-- Reduce Motion -->
                <button
                    type="button"
                    class="ls-a11y-btn"
                    data-a11y-toggle="reduceMotion"
                    aria-pressed="false"
                >
                    <span>Animasyonları Durdur</span>
                    <span class="ls-a11y-indicator" data-a11y-state>Kapalı</span>
                </button>

                <!-- Reset All Settings -->
                <button
                    type="button"
                    id="ls-a11y-reset"
                    class="ls-btn ls-btn--secondary ls-btn--sm ls-btn--full"
                    style="margin-top: 0.35rem;"
                >
                    Ayarları Sıfırla
                </button>
            </div>

            <div id="ls-a11y-live-region" class="screen-reader-text" aria-live="polite" style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0);"></div>
        </div>

        <button
            type="button"
            id="ls-a11y-trigger"
            class="ls-a11y-trigger"
            aria-expanded="false"
            aria-controls="ls-a11y-panel"
            aria-label="Erişilebilirlik Araçlarını Aç veya Kapat"
            title="Erişilebilirlik Araçları"
        >
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="4.5" r="2"></circle>
                <path d="M4 9h16"></path>
                <path d="M12 9v5"></path>
                <path d="M9 21l3-7 3 7"></path>
            </svg>
        </button>
    </aside>
    <?php
}
add_action( 'wp_footer', 'ls_render_accessibility_toolbar', 20 );
