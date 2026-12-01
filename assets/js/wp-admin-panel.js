/**
 * Legendary Sports — WordPress Admin Control Center Micro-Interactions
 * (`/assets/js/wp-admin-panel.js`)
 *
 * Zero external libraries:
 * - Instant client-side table live search
 * - Range slider <-> numeric input sync & occupancy mode state
 * - Live 3-month & 12-month price calculation preview on Pricing screen
 */
(function () {
    'use strict';

    function normalizeTR(str) {
        return String(str || '')
            .toLocaleLowerCase('tr-TR')
            .replace(/ı/g, 'i')
            .replace(/ğ/g, 'g')
            .replace(/ü/g, 'u')
            .replace(/ş/g, 's')
            .replace(/ö/g, 'o')
            .replace(/ç/g, 'c');
    }

    function initLiveSearch() {
        var inputs = document.querySelectorAll('.js-ls-live-search');
        inputs.forEach(function (input) {
            var selector = input.getAttribute('data-target-table');
            var table = selector ? document.querySelector(selector) : null;
            if (!table) return;

            var rows = table.querySelectorAll('tbody tr[data-search]');
            if (!rows.length) return;

            input.addEventListener('input', function () {
                var q = normalizeTR(input.value.trim());
                rows.forEach(function (tr) {
                    var hay = normalizeTR(tr.getAttribute('data-search') || tr.textContent || '');
                    tr.style.display = (!q || hay.indexOf(q) !== -1) ? '' : 'none';
                });
            });
        });
    }

    function initOccupancySliders() {
        var ranges = document.querySelectorAll('.js-ls-occ-range');
        ranges.forEach(function (range) {
            var numId = range.getAttribute('data-num-input');
            var numEl = numId ? document.getElementById(numId) : null;
            var outEl = document.querySelector('.js-ls-range-output[data-range-for="' + range.id + '"]');

            function syncFromRange() {
                var val = Math.max(0, Math.min(100, parseInt(range.value, 10) || 0));
                if (numEl) numEl.value = String(val);
                if (outEl) outEl.textContent = '%' + val;
            }

            range.addEventListener('input', syncFromRange);

            if (numEl) {
                numEl.addEventListener('input', function () {
                    var val = Math.max(0, Math.min(100, parseInt(numEl.value, 10) || 0));
                    range.value = String(val);
                    if (outEl) outEl.textContent = '%' + val;
                });
            }
        });

        var modeRadios = document.querySelectorAll('.js-ls-occ-mode');
        var slidersWrap = document.getElementById('ls-occ-sliders-wrap');
        if (modeRadios.length && slidersWrap) {
            modeRadios.forEach(function (radio) {
                radio.addEventListener('change', function () {
                    slidersWrap.classList.toggle('is-auto-mode', radio.value === 'auto' && radio.checked);
                });
            });
        }

        // Sync Aktif / Pasif switch label on Appearance page.
        var annCheckbox = document.querySelector('input[name="announcement_enabled"]');
        if (annCheckbox) {
            var labelEl = annCheckbox.parentElement ? annCheckbox.parentElement.querySelector('.ls-adm-switch__text') : null;
            annCheckbox.addEventListener('change', function () {
                if (labelEl) {
                    labelEl.textContent = annCheckbox.checked ? 'Aktif' : 'Pasif';
                }
            });
        }
    }

    function initPricingPreviews() {
        var cards = document.querySelectorAll('[data-plan-card]');
        cards.forEach(function (card) {
            var monthlyEl = card.querySelector('.js-ls-plan-monthly');
            var d3El = card.querySelector('.js-ls-plan-d3');
            var d12El = card.querySelector('.js-ls-plan-d12');
            var out3 = card.querySelector('.js-ls-preview-3m');
            var out12 = card.querySelector('.js-ls-preview-12m');
            if (!monthlyEl || !d3El || !d12El) return;

            function recalc() {
                var m = Math.max(0, parseInt(monthlyEl.value, 10) || 0);
                var d3 = Math.max(0, Math.min(80, parseInt(d3El.value, 10) || 0));
                var d12 = Math.max(0, Math.min(80, parseInt(d12El.value, 10) || 0));

                var total3 = Math.round(m * 3 * (1 - d3 / 100));
                var total12 = Math.round(m * 12 * (1 - d12 / 100));

                if (out3) out3.textContent = total3.toLocaleString('tr-TR') + ' ₺';
                if (out12) out12.textContent = total12.toLocaleString('tr-TR') + ' ₺';
            }

            [monthlyEl, d3El, d12El].forEach(function (inp) {
                inp.addEventListener('input', recalc);
            });
        });
    }

    function boot() {
        initLiveSearch();
        initOccupancySliders();
        initPricingPreviews();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
