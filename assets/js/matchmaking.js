/**
 * Legendary Sports — "Rakip & Takım Bul" Matchmaking & Auto Price Split Controller
 * (`assets/js/matchmaking.js`)
 */
(function () {
    'use strict';

    function formatTL(val) {
        return Math.round(Number(val) || 0).toLocaleString('tr-TR') + ' ₺';
    }

    function notify(msg, type) {
        if (typeof window.lsShowToast === 'function') {
            window.lsShowToast(msg, type || 'info');
        }
    }

    function initCreateMatchModal() {
        var modal = document.getElementById('ls-create-match-modal');
        var openBtn = document.getElementById('ls-open-match-modal-btn');
        var closeBtn = document.getElementById('ls-close-match-modal-btn');
        var cancelBtn = document.getElementById('ls-cancel-match-modal-btn');
        var form = document.getElementById('ls-create-match-form');
        var salonSelect = document.getElementById('ls_match_salon');
        var maxSelect = document.getElementById('ls_match_max_players');
        var totalEl = document.getElementById('ls-preview-total-price');
        var perPersonEl = document.getElementById('ls-preview-per-person');
        var grid = document.getElementById('ls-matches-grid');

        if (!modal || !form) return;

        function updatePricePreview() {
            if (!salonSelect || !maxSelect) return;
            var opt = salonSelect.options[salonSelect.selectedIndex];
            var total = opt ? (parseFloat(opt.getAttribute('data-price')) || 1200) : 1200;
            var players = Math.max(2, parseInt(maxSelect.value, 10) || 10);
            var split = Math.round(total / players);

            if (totalEl) totalEl.textContent = formatTL(total);
            if (perPersonEl) perPersonEl.textContent = formatTL(split);
        }

        function setOpen(open) {
            modal.classList.toggle('is-open', open);
            modal.setAttribute('aria-hidden', open ? 'false' : 'true');
            if (open) {
                updatePricePreview();
                var titleInput = document.getElementById('ls_match_title');
                if (titleInput) setTimeout(function () { titleInput.focus(); }, 40);
            }
        }

        if (openBtn) openBtn.addEventListener('click', function () { setOpen(true); });
        if (closeBtn) closeBtn.addEventListener('click', function () { setOpen(false); });
        if (cancelBtn) cancelBtn.addEventListener('click', function () { setOpen(false); });

        modal.addEventListener('click', function (e) {
            if (e.target === modal) setOpen(false);
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal.classList.contains('is-open')) {
                setOpen(false);
            }
        });

        if (salonSelect) salonSelect.addEventListener('change', updatePricePreview);
        if (maxSelect) maxSelect.addEventListener('change', updatePricePreview);
        updatePricePreview();

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (typeof window.lsMatchData === 'undefined') return;

            var submitBtn = document.getElementById('ls-submit-match-btn');
            var origText = submitBtn ? submitBtn.textContent : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Yayınlanıyor...';
            }

            var fd = new FormData(form);
            fd.append('action', 'ls_create_match');
            fd.append('nonce', window.lsMatchData.nonce);

            fetch(window.lsMatchData.ajaxUrl, {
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
                    setOpen(false);
                    form.reset();
                    updatePricePreview();

                    var emptyState = document.getElementById('ls-matches-empty-state');
                    if (emptyState && emptyState.parentNode) {
                        emptyState.parentNode.removeChild(emptyState);
                    }

                    if (grid && res.data.cardHtml) {
                        var temp = document.createElement('div');
                        temp.innerHTML = res.data.cardHtml;
                        var newCard = temp.firstElementChild;
                        if (newCard) {
                            grid.insertBefore(newCard, grid.firstChild);
                        }
                    }
                } else {
                    notify((res && res.data && res.data.message) || 'İlan yayınlanamadı.', 'error');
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
    }

    function initMatchCardActions() {
        var grid = document.getElementById('ls-matches-grid');
        if (!grid || typeof window.lsMatchData === 'undefined') return;

        grid.addEventListener('click', function (e) {
            var joinBtn = e.target.closest('.js-match-toggle-btn');
            if (joinBtn) {
                e.preventDefault();
                if (joinBtn.disabled) return;

                var matchId = joinBtn.getAttribute('data-match-id');
                if (!matchId) return;

                if (!window.lsMatchData.isLoggedIn) {
                    if (typeof window.lsRequireLoginPrompt === 'function') {
                        window.lsRequireLoginPrompt('Açık bir maça katılmak için lütfen üye girişi yapın veya ücretsiz kayıt olun.');
                    } else {
                        notify('Bu işlem için üye girişi yapmanız gerekmektedir.', 'info');
                        setTimeout(function () {
                            window.location.href = window.lsMatchData.loginUrl + '?redirect_to=' + encodeURIComponent(window.location.href);
                        }, 900);
                    }
                    return;
                }

                var origText = joinBtn.textContent;
                joinBtn.disabled = true;
                joinBtn.textContent = 'İşleniyor...';

                var fd = new FormData();
                fd.append('action', 'ls_toggle_match_join');
                fd.append('nonce', window.lsMatchData.nonce);
                fd.append('match_id', matchId);

                fetch(window.lsMatchData.ajaxUrl, {
                    method: 'POST',
                    body: fd
                })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (res && res.success) {
                        var data = res.data;
                        var card = document.getElementById('ls-match-card-' + matchId);
                        if (card) {
                            var countEl = card.querySelector('.js-match-player-count');
                            var fillEl = card.querySelector('.js-match-progress-fill');
                            var badgeEl = card.querySelector('.js-match-status-badge');

                            if (countEl) countEl.textContent = data.current_count + ' / ' + data.max_players + ' Oyuncu';
                            if (fillEl) fillEl.style.width = data.pct + '%';
                            if (badgeEl) {
                                badgeEl.textContent = data.is_full ? 'Kadro Doldu' : 'Oyuncu Aranıyor';
                                badgeEl.className = 'ls-badge js-match-status-badge ' + (data.is_full ? 'ls-badge--danger' : 'ls-badge--success');
                            }
                        }

                        if (data.joined) {
                            joinBtn.disabled = false;
                            joinBtn.setAttribute('data-joined', '1');
                            joinBtn.className = 'ls-btn ls-btn--outline ls-btn--full js-match-toggle-btn';
                            joinBtn.textContent = 'Ayrıl (Katıldınız ✓)';
                        } else if (data.is_full) {
                            joinBtn.disabled = true;
                            joinBtn.setAttribute('data-joined', '0');
                            joinBtn.className = 'ls-btn ls-btn--outline ls-btn--full js-match-toggle-btn';
                            joinBtn.textContent = 'Kadro Doldu';
                        } else {
                            joinBtn.disabled = false;
                            joinBtn.setAttribute('data-joined', '0');
                            joinBtn.className = 'ls-btn ls-btn--primary ls-btn--full js-match-toggle-btn';
                            joinBtn.textContent = 'Maça Katıl (' + data.per_person_fmt + ')';
                        }

                        notify(data.message, 'success');
                    } else {
                        joinBtn.disabled = false;
                        joinBtn.textContent = origText;
                        notify((res && res.data && res.data.message) || 'İşlem başarısız oldu.', 'error');
                    }
                })
                .catch(function () {
                    joinBtn.disabled = false;
                    joinBtn.textContent = origText;
                    notify('Sunucu bağlantı hatası.', 'error');
                });
                return;
            }

            var delBtn = e.target.closest('.js-match-admin-delete');
            if (delBtn) {
                e.preventDefault();
                var delId = delBtn.getAttribute('data-match-id');
                if (!delId) return;

                if (!window.confirm('Bu maç ilanını yönetici yetkisiyle kalıcı olarak kaldırmak istiyor musunuz?')) {
                    return;
                }

                delBtn.disabled = true;
                delBtn.textContent = 'Kaldırılıyor...';

                var fdDel = new FormData();
                fdDel.append('action', 'ls_delete_match');
                fdDel.append('nonce', window.lsMatchData.nonce);
                fdDel.append('match_id', delId);

                fetch(window.lsMatchData.ajaxUrl, {
                    method: 'POST',
                    body: fdDel
                })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (res && res.success) {
                        var cardEl = document.getElementById('ls-match-card-' + delId);
                        if (cardEl && cardEl.parentNode) {
                            cardEl.parentNode.removeChild(cardEl);
                        }
                        notify(res.data.message, 'success');
                    } else {
                        delBtn.disabled = false;
                        delBtn.textContent = 'İlanı Kaldır (Admin)';
                        notify((res && res.data && res.data.message) || 'İlan kaldırılamadı.', 'error');
                    }
                })
                .catch(function () {
                    delBtn.disabled = false;
                    delBtn.textContent = 'İlanı Kaldır (Admin)';
                    notify('Sunucu hatası oluştu.', 'error');
                });
            }
        });
    }

    function boot() {
        initCreateMatchModal();
        initMatchCardActions();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
