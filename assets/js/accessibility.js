/**
 * Legendary Sports — WCAG 2.1 AA+ Turkish Accessibility Toolbar, Hover-to-Read TTS & Navigation
 * (`assets/js/accessibility.js`)
 *
 * Features:
 * - Persists user accessibility preferences in localStorage (`ls_a11y_prefs`)
 * - Offline Native Turkish Voice Assistant (`window.speechSynthesis`, `tr-TR`) on hover/focus
 * - Highlights active spoken element with `#8B5CF6` focus ring; `Escape` stops speech immediately
 */
(function () {
    'use strict';

    var STORAGE_KEY = 'ls_a11y_prefs';
    var MIN_SCALE = 0.85;
    var MAX_SCALE = 1.30;
    var STEP_SCALE = 0.075;
    var READABLE_SELECTOR = 'h1, h2, h3, h4, p, a, button, label, li, .ls-card-title';

    var defaultPrefs = {
        fontScale: 1,
        voiceReader: false,
        highContrast: false,
        grayscale: false,
        highlightLinks: false,
        reduceMotion: false
    };

    var classMap = {
        highContrast: 'ls-a11y-high-contrast',
        grayscale: 'ls-a11y-grayscale',
        highlightLinks: 'ls-a11y-highlight-links',
        reduceMotion: 'ls-a11y-reduce-motion'
    };

    var voiceEnabled = false;
    var currentSpokenEl = null;
    var cachedTurkishVoice = null;

    function loadPrefs() {
        try {
            var raw = localStorage.getItem(STORAGE_KEY);
            if (!raw) return Object.assign({}, defaultPrefs);
            var parsed = JSON.parse(raw);
            return Object.assign({}, defaultPrefs, parsed);
        } catch (e) {
            return Object.assign({}, defaultPrefs);
        }
    }

    function savePrefs(prefs) {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(prefs));
        } catch (e) {}
    }

    /* ======================================================================
       TURKISH SPEECH SYNTHESIS (HOVER-TO-READ VOICE ASSISTANT)
       ====================================================================== */
    function resolveTurkishVoice() {
        if (!('speechSynthesis' in window)) return null;
        var voices = window.speechSynthesis.getVoices() || [];
        for (var i = 0; i < voices.length; i++) {
            var lang = (voices[i].lang || '').toLowerCase();
            if (lang === 'tr-tr' || lang.indexOf('tr') === 0) {
                cachedTurkishVoice = voices[i];
                return cachedTurkishVoice;
            }
        }
        return null;
    }

    if ('speechSynthesis' in window) {
        resolveTurkishVoice();
        if (typeof window.speechSynthesis.onvoiceschanged !== 'undefined') {
            window.speechSynthesis.onvoiceschanged = resolveTurkishVoice;
        }
    }

    function stopSpeech() {
        if ('speechSynthesis' in window) {
            try { window.speechSynthesis.cancel(); } catch (e) {}
        }
        if (currentSpokenEl) {
            currentSpokenEl.classList.remove('ls-tts-active');
            currentSpokenEl = null;
        }
    }

    function speakTurkishText(text, targetEl) {
        if (!('speechSynthesis' in window)) return;
        var clean = String(text || '').replace(/\s+/g, ' ').trim();
        if (!clean || clean.length < 2) return;

        stopSpeech();

        if (targetEl) {
            currentSpokenEl = targetEl;
            currentSpokenEl.classList.add('ls-tts-active');
        }

        try {
            var utter = new SpeechSynthesisUtterance(clean.slice(0, 420));
            utter.lang = 'tr-TR';
            utter.rate = 1.02;
            var trVoice = cachedTurkishVoice || resolveTurkishVoice();
            if (trVoice) utter.voice = trVoice;

            utter.onend = function () {
                if (targetEl) targetEl.classList.remove('ls-tts-active');
                if (currentSpokenEl === targetEl) currentSpokenEl = null;
            };
            utter.onerror = function () {
                if (targetEl) targetEl.classList.remove('ls-tts-active');
            };

            window.speechSynthesis.speak(utter);
        } catch (e) {}
    }

    function handleReadableTrigger(e) {
        if (!voiceEnabled) return;
        var target = e.target && e.target.closest ? e.target.closest(READABLE_SELECTOR) : null;
        if (!target || target === currentSpokenEl) return;

        var spoken = target.getAttribute('aria-label') || target.innerText || target.textContent || '';
        spoken = spoken.replace(/\s+/g, ' ').trim();
        if (!spoken) return;

        speakTurkishText(spoken, target);
    }

    document.addEventListener('mouseover', handleReadableTrigger, true);
    document.addEventListener('focusin', handleReadableTrigger, true);

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            stopSpeech();
        }
    });

    function applyPrefs(prefs, announceText) {
        var root = document.documentElement;
        var scale = Math.max(MIN_SCALE, Math.min(MAX_SCALE, Number(prefs.fontScale) || 1));
        prefs.fontScale = Math.round(scale * 1000) / 1000;

        root.style.setProperty('--ls-font-scale', String(prefs.fontScale));

        Object.keys(classMap).forEach(function (key) {
            var cls = classMap[key];
            if (prefs[key]) {
                root.classList.add(cls);
            } else {
                root.classList.remove(cls);
            }
        });

        var voiceAllowed = !(window.lsA11yConfig && window.lsA11yConfig.voiceReaderEnabled === false);
        var prevVoice = voiceEnabled;
        voiceEnabled = voiceAllowed && Boolean(prefs.voiceReader);
        root.classList.toggle('ls-a11y-voice-active', voiceEnabled);
        if (!voiceEnabled && prevVoice) {
            stopSpeech();
        }

        var fontLabel = document.getElementById('ls-a11y-font-value');
        if (fontLabel) {
            fontLabel.textContent = '%' + Math.round(prefs.fontScale * 100);
        }

        var toggleButtons = document.querySelectorAll('[data-a11y-toggle]');
        toggleButtons.forEach(function (btn) {
            var key = btn.getAttribute('data-a11y-toggle');
            var active = Boolean(prefs[key]);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            var badge = btn.querySelector('[data-a11y-state]');
            if (badge) {
                badge.textContent = active ? 'Açık' : 'Kapalı';
            }
        });

        if (announceText) {
            var liveRegion = document.getElementById('ls-a11y-live-region');
            if (liveRegion) {
                liveRegion.textContent = announceText;
            }
        }
    }

    function initAccessibilityToolbar() {
        var trigger = document.getElementById('ls-a11y-trigger');
        var panel = document.getElementById('ls-a11y-panel');
        var closeBtn = document.getElementById('ls-a11y-close');
        var fontInc = document.getElementById('ls-a11y-font-inc');
        var fontDec = document.getElementById('ls-a11y-font-dec');
        var resetBtn = document.getElementById('ls-a11y-reset');

        var prefs = loadPrefs();
        applyPrefs(prefs, '');

        if (!trigger || !panel) return;

        function setPanelOpen(isOpen) {
            if (isOpen) {
                panel.classList.add('is-open');
                panel.setAttribute('aria-hidden', 'false');
                trigger.setAttribute('aria-expanded', 'true');
                if (closeBtn) closeBtn.focus();
            } else {
                panel.classList.remove('is-open');
                panel.setAttribute('aria-hidden', 'true');
                trigger.setAttribute('aria-expanded', 'false');
            }
        }

        trigger.addEventListener('click', function () {
            setPanelOpen(!panel.classList.contains('is-open'));
        });

        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                setPanelOpen(false);
                trigger.focus();
            });
        }

        if (fontInc) {
            fontInc.addEventListener('click', function () {
                prefs.fontScale = Math.min(MAX_SCALE, prefs.fontScale + STEP_SCALE);
                savePrefs(prefs);
                applyPrefs(prefs, 'Yazı boyutu büyütüldü: %' + Math.round(prefs.fontScale * 100));
            });
        }

        if (fontDec) {
            fontDec.addEventListener('click', function () {
                prefs.fontScale = Math.max(MIN_SCALE, prefs.fontScale - STEP_SCALE);
                savePrefs(prefs);
                applyPrefs(prefs, 'Yazı boyutu küçültüldü: %' + Math.round(prefs.fontScale * 100));
            });
        }

        var toggleButtons = document.querySelectorAll('[data-a11y-toggle]');
        toggleButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var key = btn.getAttribute('data-a11y-toggle');
                prefs[key] = !prefs[key];
                savePrefs(prefs);
                applyPrefs(prefs, 'Erişilebilirlik ayarı güncellendi.');
                if (key === 'voiceReader') {
                    if (prefs[key]) {
                        speakTurkishText('Sesli okuyucu aktif edildi. Herhangi bir metnin üzerine gelerek dinleyebilirsiniz. Durdurmak için Escape tuşuna basın.', null);
                    } else {
                        stopSpeech();
                    }
                }
            });
        });

        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                prefs = Object.assign({}, defaultPrefs);
                savePrefs(prefs);
                stopSpeech();
                applyPrefs(prefs, 'Tüm erişilebilirlik ayarları varsayılana sıfırlandı.');
            });
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && panel.classList.contains('is-open')) {
                setPanelOpen(false);
                trigger.focus();
            }
        });

        document.addEventListener('click', function (e) {
            if (
                panel.classList.contains('is-open') &&
                !panel.contains(e.target) &&
                !trigger.contains(e.target)
            ) {
                setPanelOpen(false);
            }
        });
    }

    function initMobileNavigation() {
        var toggle = document.getElementById('ls-mobile-menu-toggle');
        var navCollapse = document.getElementById('ls-primary-navigation');
        if (!toggle || !navCollapse) return;

        toggle.addEventListener('click', function () {
            var isOpen = navCollapse.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        navCollapse.querySelectorAll('a.ls-nav-link').forEach(function (link) {
            link.addEventListener('click', function () {
                if (navCollapse.classList.contains('is-open')) {
                    navCollapse.classList.remove('is-open');
                    toggle.setAttribute('aria-expanded', 'false');
                }
            });
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && navCollapse.classList.contains('is-open')) {
                navCollapse.classList.remove('is-open');
                toggle.setAttribute('aria-expanded', 'false');
                toggle.focus();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initAccessibilityToolbar();
            initMobileNavigation();
        });
    } else {
        initAccessibilityToolbar();
        initMobileNavigation();
    }
})();
