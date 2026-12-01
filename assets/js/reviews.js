/**
 * Legendary Sports — Interactive 1-5 Star Ratings & Reviews Controller
 * (`/assets/js/reviews.js`)
 *
 * Strictly enforces mandatory login on submit (triggers global login modal if logged out).
 */
(function () {
    'use strict';

    var RATING_LABELS = {
        1: '1 / 5 Zayıf',
        2: '2 / 5 Geliştirilebilir',
        3: '3 / 5 Orta',
        4: '4 / 5 Çok İyi',
        5: '5 / 5 Mükemmel'
    };

    function notify(msg, type) {
        if (typeof window.lsShowToast === 'function') {
            window.lsShowToast(msg, type || 'info');
        }
    }

    function initReviews() {
        var forms = document.querySelectorAll('.js-ls-review-form');
        if (!forms.length) return;

        forms.forEach(function (form) {
            var ratingInput = form.querySelector('.js-review-rating-input');
            var starBtns = form.querySelectorAll('.js-ls-star-btn');
            var labelEl = form.querySelector('.js-ls-star-label');
            var selectedVal = 5;

            function paintStars(val) {
                starBtns.forEach(function (btn) {
                    var v = parseInt(btn.getAttribute('data-star-val'), 10) || 1;
                    btn.classList.toggle('is-active', v <= val);
                    btn.setAttribute('aria-checked', v === selectedVal ? 'true' : 'false');
                });
                if (labelEl) {
                    labelEl.textContent = RATING_LABELS[val] || (val + ' / 5');
                }
            }

            starBtns.forEach(function (btn) {
                var val = parseInt(btn.getAttribute('data-star-val'), 10) || 5;
                btn.addEventListener('mouseenter', function () {
                    paintStars(val);
                });
                btn.addEventListener('click', function () {
                    selectedVal = val;
                    if (ratingInput) ratingInput.value = String(val);
                    paintStars(selectedVal);
                });
            });

            var picker = form.querySelector('.ls-star-picker');
            if (picker) {
                picker.addEventListener('mouseleave', function () {
                    paintStars(selectedVal);
                });
            }

            paintStars(selectedVal);

            form.addEventListener('submit', function (e) {
                e.preventDefault();

                if (typeof window.lsReviewData === 'undefined') return;

                if (!window.lsReviewData.isLoggedIn) {
                    if (typeof window.lsRequireLoginPrompt === 'function') {
                        window.lsRequireLoginPrompt('Antrenör veya salon değerlendirmesi paylaşmak için lütfen üye girişi yapın.');
                    } else {
                        notify('Bu işlem için üye girişi yapmanız gerekmektedir.', 'info');
                    }
                    return;
                }

                var submitBtn = form.querySelector('[type="submit"]');
                var origText = submitBtn ? submitBtn.textContent : '';
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Yayınlanıyor...';
                }

                var fd = new FormData(form);
                fd.append('action', 'ls_submit_review');
                fd.append('nonce', window.lsReviewData.nonce);
                fd.append('target_type', form.getAttribute('data-target-type') || 'antrenor');
                fd.append('target_id', form.getAttribute('data-target-id') || '0');

                fetch(window.lsReviewData.ajaxUrl, {
                    method: 'POST',
                    body: fd
                })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = origText;
                    }

                    if (res && res.success) {
                        notify(res.data.message, 'success');
                        form.reset();
                        selectedVal = 5;
                        if (ratingInput) ratingInput.value = '5';
                        paintStars(5);

                        var list = document.getElementById('ls-reviews-list');
                        var emptyBox = document.getElementById('ls-reviews-empty');
                        if (emptyBox && emptyBox.parentNode) {
                            emptyBox.parentNode.removeChild(emptyBox);
                        }
                        if (list && res.data.reviewHtml) {
                            var tmp = document.createElement('div');
                            tmp.innerHTML = res.data.reviewHtml;
                            var node = tmp.firstElementChild;
                            if (node) list.insertBefore(node, list.firstChild);
                        }

                        var avgEl = document.getElementById('ls-review-avg-val');
                        var cntEl = document.getElementById('ls-review-count-val');
                        if (avgEl && res.data.avg) avgEl.textContent = res.data.avg;
                        if (cntEl && typeof res.data.count !== 'undefined') {
                            cntEl.textContent = '(' + res.data.count + ' Değerlendirme)';
                        }
                        var headerPill = document.querySelector('.js-ls-header-rating-pill');
                        if (headerPill && res.data.avg && typeof res.data.count !== 'undefined') {
                            headerPill.textContent = '★ ' + res.data.avg + ' (' + res.data.count + ')';
                        }
                    } else {
                        notify((res && res.data && res.data.message) || 'Değerlendirme kaydedilemedi.', 'error');
                    }
                })
                .catch(function () {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = origText;
                    }
                    notify('Sunucu ile bağlantı kurulamadı.', 'error');
                });
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initReviews);
    } else {
        initReviews();
    }
})();
