/**
 * Legendary Sports — Phase 2 Frontend Interactive Engine
 *
 * Handles:
 * 1. Animated Live Stats Counters (IntersectionObserver)
 * 2. 3-Step Smart Matcher (Akıllı Program Önerici)
 * 3. Filter Tabs (PT Packages, Trainers, Courts & Halls)
 * 4. Live AJAX Slot Availability & Booking Submission (PT & Salon)
 * 5. Membership Plan Period Toggle & Subscription Activation
 */
(function () {
    'use strict';

    /* ======================================================================
       1. TURKISH TOAST NOTIFICATION HELPER
       ====================================================================== */
    function showToast(message, type) {
        var container = document.getElementById('ls-toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'ls-toast-container';
            container.className = 'ls-toast-container';
            container.setAttribute('aria-live', 'polite');
            document.body.appendChild(container);
        }

        var toast = document.createElement('div');
        toast.className = 'ls-toast ls-toast--' + (type || 'info');
        var span = document.createElement('span');
        span.textContent = String(message || '');
        toast.appendChild(span);
        container.appendChild(toast);

        setTimeout(function () {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(12px)';
            setTimeout(function () {
                if (toast.parentNode) toast.parentNode.removeChild(toast);
            }, 260);
        }, 4800);
    }

    window.lsShowToast = showToast;

    /* ======================================================================
       2. LIVE STATS COUNTER ANIMATION
       ====================================================================== */
    function initStatsCounters() {
        var counters = document.querySelectorAll('[data-ls-counter]');
        if (!counters.length) return;

        function animateCounter(el) {
            var target = parseInt(el.getAttribute('data-ls-counter'), 10) || 0;
            var duration = 1400;
            var startTime = null;

            function step(timestamp) {
                if (!startTime) startTime = timestamp;
                var progress = Math.min((timestamp - startTime) / duration, 1);
                var eased = 1 - Math.pow(1 - progress, 3);
                var current = Math.floor(eased * target);
                el.textContent = current.toLocaleString('tr-TR');
                if (progress < 1) {
                    window.requestAnimationFrame(step);
                } else {
                    el.textContent = target.toLocaleString('tr-TR');
                }
            }
            window.requestAnimationFrame(step);
        }

        if ('IntersectionObserver' in window) {
            var observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        animateCounter(entry.target);
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.25 });

            counters.forEach(function (c) { observer.observe(c); });
        } else {
            counters.forEach(animateCounter);
        }
    }

    /* ======================================================================
       3. AKILLI PROGRAM ÖNERİCİ (3-STEP SMART MATCHER)
       ====================================================================== */
    function initSmartMatcher() {
        var root = document.getElementById('ls-smart-matcher');
        if (!root) return;

        var state = {
            goal: '',
            environment: '',
            schedule: ''
        };

        var steps = root.querySelectorAll('[data-matcher-step]');
        var dots = root.querySelectorAll('[data-matcher-dot]');
        var resultBox = document.getElementById('ls-matcher-result');
        var resetBtn = document.getElementById('ls-matcher-reset');

        var recommendations = {
            kondisyon_acik: {
                sport: 'Futbol & Açık Olimpik Yüzme',
                packageTitle: 'Pro Performans Bireysel PT Paketi (16 Seans)',
                trainer: 'Burak Demirtaş (UEFA A Lisanslı Performans Koçu)',
                court: 'Açık Futbol Sahası & 50m Olimpik Havuz',
                desc: 'Açık havada yüksek oksijen kapasitesiyle patlayıcı hız, kardiyovasküler dayanıklılık ve atletik çeviklik geliştirmek için ideal kombinasyon.'
            },
            kondisyon_kapali: {
                sport: 'Boks & 2. Kat Panoramik Fitness',
                packageTitle: 'Pro Performans Bireysel PT Paketi (16 Seans)',
                trainer: 'Kaan Yıldırım (Milli Boks & Kondisyon Antrenörü)',
                court: '1. Kat Profesyonel Boks Ringi & 2. Kat VIP Fitness',
                desc: 'Yüksek kalori yakımı, refleks geliştirme ve fonksiyonel kuvvet için kapalı boks stüdyosu ve Technogym Artis fitness programı.'
            },
            teknik_acik: {
                sport: 'Tenis & Açık Hava Voleybol',
                packageTitle: 'Bireysel PT Başlangıç & Teknik Paketi (8 Seans)',
                trainer: 'Selin Arslan (ITF Level 3 Profesyonel Tenis Antrenörü)',
                court: 'Açık Grand Slam Tenis Kortu',
                desc: 'Kort stratejisi, servis mekaniği ve ayak oyunlarını açık hava turnuva zemini üzerinde birebir antrenör eşliğinde kusursuzlaştırın.'
            },
            teknik_kapali: {
                sport: 'Basketbol & Masa Tenisi Akademisi',
                packageTitle: 'Branş Akademisi Grupsal Gelişim Paketi (12 Seans)',
                trainer: 'Kerem Soylu (TBF A Kategorisi Basketbol Koçu)',
                court: '1. Kat FIBA Ana Basketbol Parkesi & 2. Kat Masa Tenisi',
                desc: 'İklimlendirmeli kapalı FIBA parkesinde şut mekaniği, top hakimiyeti ve maç içi karar verme hızınızı maksimuma çıkarın.'
            },
            takim_acik: {
                sport: 'Açık Saha Futbol & Voleybol Takım Kampı',
                packageTitle: 'Takım Kondisyon & Taktik Kamp Paketi (16 Seans)',
                trainer: 'Zeynep Karahan & Burak Demirtaş',
                court: 'Açık Hibrit Çim Futbol & Açık Voleybol Sahası',
                desc: 'Arkadaş grubunuz veya takımınız için özel saha tahsisli, hakem ve antrenör destekli akşam/hafta sonu maç ve taktik paketi.'
            },
            takim_kapali: {
                sport: '1. Kat Kapalı Futbol & Çifte Basketbol Arenası',
                packageTitle: 'Dinamik Küçük Grup PT Paketi (8 Seans)',
                trainer: 'Kerem Soylu & Elif Çelik',
                court: '1. Kat İklimlendirmeli Kapalı Futbol & Basketbol Arenası',
                desc: 'Dört mevsim sabit iklimlendirmeli 1. kat kapalı salonlarımızda HD kamera kayıtlı takım antrenmanı ve grup kondisyonu.'
            }
        };

        function showStep(stepNumber) {
            steps.forEach(function (s) {
                var num = parseInt(s.getAttribute('data-matcher-step'), 10);
                s.classList.toggle('is-active', num === stepNumber);
            });
            dots.forEach(function (d) {
                var num = parseInt(d.getAttribute('data-matcher-dot'), 10);
                d.classList.toggle('is-active', num <= stepNumber);
            });
        }

        function renderResult() {
            var key = (state.goal || 'kondisyon') + '_' + (state.environment || 'kapali');
            var rec = recommendations[key] || recommendations.kondisyon_kapali;

            var timeText = state.schedule === 'sabah'
                ? 'Sabah Seansı (08:00 - 12:00)'
                : (state.schedule === 'aksam' ? 'Akşam Prime Seansı (18:00 - 22:00)' : 'Hafta Sonu Esnek Program (10:00 - 18:00)');

            var elSport = document.getElementById('ls-rec-sport');
            var elPkg = document.getElementById('ls-rec-package');
            var elTr = document.getElementById('ls-rec-trainer');
            var elCourt = document.getElementById('ls-rec-court');
            var elDesc = document.getElementById('ls-rec-desc');

            if (elSport) elSport.textContent = rec.sport;
            if (elPkg) elPkg.textContent = rec.packageTitle;
            if (elTr) elTr.textContent = rec.trainer;
            if (elCourt) elCourt.textContent = rec.court + ' • ' + timeText;
            if (elDesc) elDesc.textContent = rec.desc;

            steps.forEach(function (s) { s.classList.remove('is-active'); });
            if (resultBox) resultBox.classList.add('is-active');
        }

        root.querySelectorAll('[data-matcher-choice]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var field = btn.getAttribute('data-matcher-field');
                var value = btn.getAttribute('data-matcher-choice');
                var nextStep = parseInt(btn.getAttribute('data-matcher-next'), 10);

                state[field] = value;

                var siblings = btn.parentElement.querySelectorAll('[data-matcher-choice]');
                siblings.forEach(function (sib) { sib.classList.remove('is-selected'); });
                btn.classList.add('is-selected');

                if (nextStep <= 3) {
                    showStep(nextStep);
                } else {
                    renderResult();
                }
            });
        });

        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                state = { goal: '', environment: '', schedule: '' };
                if (resultBox) resultBox.classList.remove('is-active');
                root.querySelectorAll('[data-matcher-choice]').forEach(function (b) {
                    b.classList.remove('is-selected');
                });
                showStep(1);
            });
        }
    }

    /* ======================================================================
       4. GENERIC FILTER TABS (PT PACKAGES, TRAINERS, COURTS & HALLS)
       ====================================================================== */
    function initFilterGrids() {
        var filterContainers = document.querySelectorAll('[data-ls-filter-group]');
        filterContainers.forEach(function (bar) {
            var targetSelector = bar.getAttribute('data-ls-filter-group');
            var items = document.querySelectorAll(targetSelector);
            var buttons = bar.querySelectorAll('[data-ls-filter]');

            buttons.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var filterVal = btn.getAttribute('data-ls-filter');

                    buttons.forEach(function (b) {
                        b.classList.remove('is-active');
                        b.setAttribute('aria-selected', 'false');
                    });
                    btn.classList.add('is-active');
                    btn.setAttribute('aria-selected', 'true');

                    items.forEach(function (item) {
                        var itemCat = item.getAttribute('data-ls-category') || '';
                        var match = (filterVal === 'all' || itemCat.indexOf(filterVal) !== -1);
                        item.style.display = match ? '' : 'none';
                    });
                });
            });
        });
    }

    /* ======================================================================
       5. MANDATORY LOGIN MODAL & INTERACTIVE AJAX BOOKING / LIVE SLOT CHECKER
       ====================================================================== */
    function initMandatoryLoginModal() {
        var modal = document.getElementById('ls-login-required-modal');
        var closeBtn = document.getElementById('ls-lr-close-btn');
        var descEl = document.getElementById('ls-lr-desc');
        var loginLink = document.getElementById('ls-lr-login-link');
        var registerLink = document.getElementById('ls-lr-register-link');
        var defaultDesc = descEl ? descEl.textContent : '';

        function buildRedirectUrl(baseUrl) {
            var sep = baseUrl.indexOf('?') === -1 ? '?' : '&';
            return baseUrl + sep + 'redirect_to=' + encodeURIComponent(window.location.href);
        }

        function setOpen(open) {
            if (!modal) return;
            modal.classList.toggle('is-open', open);
            modal.setAttribute('aria-hidden', open ? 'false' : 'true');
            if (open && loginLink) {
                setTimeout(function () { loginLink.focus(); }, 40);
            }
        }

        if (closeBtn) {
            closeBtn.addEventListener('click', function () { setOpen(false); });
        }
        if (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) setOpen(false);
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && modal.classList.contains('is-open')) setOpen(false);
            });
        }

        window.lsRequireLoginPrompt = function (contextMsg) {
            showToast('Bu işlem için üye girişi yapmanız gerekmektedir.', 'info');
            if (loginLink && typeof window.lsAjax !== 'undefined' && window.lsAjax.loginUrl) {
                loginLink.href = buildRedirectUrl(window.lsAjax.loginUrl);
            }
            if (registerLink && typeof window.lsAjax !== 'undefined' && window.lsAjax.registerUrl) {
                registerLink.href = buildRedirectUrl(window.lsAjax.registerUrl);
            }
            if (descEl) {
                descEl.textContent = contextMsg || defaultDesc;
            }
            if (modal) {
                setOpen(true);
            } else if (typeof window.lsAjax !== 'undefined' && window.lsAjax.loginUrl) {
                setTimeout(function () {
                    window.location.href = buildRedirectUrl(window.lsAjax.loginUrl);
                }, 900);
            }
        };

        document.querySelectorAll('.js-ls-require-login').forEach(function (el) {
            el.addEventListener('click', function (e) {
                if (typeof window.lsAjax !== 'undefined' && window.lsAjax.isLoggedIn) return;
                e.preventDefault();
                window.lsRequireLoginPrompt(el.getAttribute('data-login-context') || '');
            });
        });
    }

    function initBookingForms() {
        var forms = document.querySelectorAll('.js-ls-booking-form');
        if (!forms.length || typeof window.lsAjax === 'undefined') return;

        forms.forEach(function (form) {
            var dateInput = form.querySelector('[name="booking_date"]');
            var targetInput = form.querySelector('[name="target_id"]');
            var trainerInput = form.querySelector('[name="trainer_id"]');
            var typeInput = form.querySelector('[name="booking_type"]');
            var slotHidden = form.querySelector('[name="time_slot"]');
            var slotButtons = form.querySelectorAll('.js-ls-slot-btn');

            function refreshBookedSlots() {
                if (!dateInput || !slotButtons.length) return;

                var formData = new FormData();
                formData.append('action', 'ls_get_booked_slots');
                formData.append('nonce', window.lsAjax.nonce);
                formData.append('booking_type', typeInput ? typeInput.value : 'salon');
                formData.append('target_id', targetInput ? targetInput.value : '0');
                formData.append('trainer_id', trainerInput ? trainerInput.value : '0');
                formData.append('booking_date', dateInput.value);

                fetch(window.lsAjax.ajaxUrl, {
                    method: 'POST',
                    body: formData
                })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (!res || !res.success) return;
                    var booked = res.data.booked_slots || [];

                    slotButtons.forEach(function (btn) {
                        var slotVal = btn.getAttribute('data-slot');
                        var isBooked = booked.indexOf(slotVal) !== -1;
                        var statusLabel = btn.querySelector('.js-slot-status');

                        btn.disabled = isBooked;
                        btn.classList.toggle('is-booked', isBooked);
                        if (isBooked && btn.classList.contains('is-selected')) {
                            btn.classList.remove('is-selected');
                            if (slotHidden) slotHidden.value = '';
                        }
                        if (statusLabel) {
                            statusLabel.textContent = isBooked ? 'Dolu' : 'Müsait';
                        }
                    });
                })
                .catch(function () {});
            }

            slotButtons.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (btn.disabled) return;
                    slotButtons.forEach(function (b) { b.classList.remove('is-selected'); });
                    btn.classList.add('is-selected');
                    if (slotHidden) {
                        slotHidden.value = btn.getAttribute('data-slot');
                    }
                });
            });

            if (dateInput) dateInput.addEventListener('change', refreshBookedSlots);
            if (targetInput) targetInput.addEventListener('change', refreshBookedSlots);
            if (trainerInput) trainerInput.addEventListener('change', refreshBookedSlots);

            // Initial live availability check
            refreshBookedSlots();

            form.addEventListener('submit', function (e) {
                e.preventDefault();

                // Mandatory login enforcement for all booking submissions.
                if (!window.lsAjax.isLoggedIn) {
                    if (typeof window.lsRequireLoginPrompt === 'function') {
                        window.lsRequireLoginPrompt('Saha kiralama ve PT randevusu oluşturmak için lütfen üye girişi yapın veya yeni hesap oluşturun.');
                    }
                    return;
                }

                if (slotHidden && !slotHidden.value) {
                    showToast('Lütfen takvimden müsait bir saat dilimi seçin.', 'error');
                    return;
                }

                var submitBtn = form.querySelector('[type="submit"]');
                var originalText = submitBtn ? submitBtn.textContent : '';
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Rezervasyon Kaydediliyor...';
                }

                var fd = new FormData(form);
                fd.append('action', 'ls_create_booking');
                fd.append('nonce', window.lsAjax.nonce);

                fetch(window.lsAjax.ajaxUrl, {
                    method: 'POST',
                    body: fd
                })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = originalText;
                    }

                    if (res && res.success) {
                        showToast(res.data.message, 'success');
                        if (typeof window.lsTriggerOsNotification === 'function') {
                            window.lsTriggerOsNotification('Legendary Sports Rezervasyon Onayı', res.data.message, false);
                        }
                        refreshBookedSlots();
                    } else {
                        var errMsg = (res && res.data && res.data.message) ? res.data.message : 'İşlem sırasında bir hata oluştu.';
                        if (res && res.data && res.data.requireLogin) {
                            if (typeof window.lsRequireLoginPrompt === 'function') {
                                window.lsRequireLoginPrompt(errMsg);
                            } else {
                                showToast(errMsg, 'info');
                                var targetLogin = res.data.login_url || res.data.loginUrl;
                                if (targetLogin) {
                                    setTimeout(function () {
                                        window.location.href = targetLogin;
                                    }, 1200);
                                }
                            }
                        } else {
                            showToast(errMsg, 'error');
                        }
                    }
                })
                .catch(function () {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = originalText;
                    }
                    showToast('Sunucu ile bağlantı kurulamadı. Lütfen tekrar deneyin.', 'error');
                });
            });
        });

        // Quick-select triggers (e.g., clicking "Bu Paketi Seç" or "Bu Sahayı Kirala" on a card)
        document.querySelectorAll('[data-ls-select-target]').forEach(function (trigger) {
            trigger.addEventListener('click', function () {
                if (!window.lsAjax.isLoggedIn) {
                    if (typeof window.lsRequireLoginPrompt === 'function') {
                        window.lsRequireLoginPrompt('Saha kiralama ve PT paketi randevusu için lütfen üye girişi yapın veya ücretsiz kayıt olun.');
                    }
                    return;
                }
                var targetId = trigger.getAttribute('data-ls-select-target');
                var formId = trigger.getAttribute('data-ls-form-id') || 'ls-booking-section';
                var section = document.getElementById(formId);
                if (!section) return;

                var selectEl = section.querySelector('[name="target_id"]');
                if (selectEl) {
                    selectEl.value = targetId;
                    selectEl.dispatchEvent(new Event('change'));
                }
                section.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });
    }

    /* ======================================================================
       6. MEMBERSHIP PLANS PERIOD SWITCHER & AJAX SUBSCRIPTION
       ====================================================================== */
    function initMembershipPlans() {
        var periodBar = document.getElementById('ls-billing-period-bar');
        var planCards = document.querySelectorAll('.js-membership-plan-card');

        if (periodBar && planCards.length) {
            var periodTabs = periodBar.querySelectorAll('[data-ls-billing-months]');

            function applyBillingPeriod(months) {
                var dur = parseInt(months, 10) || 1;
                planCards.forEach(function (card) {
                    var monthly = parseInt(card.getAttribute('data-monthly-price'), 10) || 3250;
                    var d3 = parseInt(card.getAttribute('data-discount-3m'), 10) || 0;
                    var d12 = parseInt(card.getAttribute('data-discount-12m'), 10) || 0;
                    var disc = dur >= 12 ? d12 : (dur >= 3 ? d3 : 0);

                    var original = monthly * dur;
                    var total = Math.round(original * (1 - disc / 100));
                    var perMonth = Math.round(total / dur);

                    var totalEl = card.querySelector('.js-plan-total-amount');
                    var periodEl = card.querySelector('.js-plan-period-label');
                    var breakdownEl = card.querySelector('.js-plan-monthly-breakdown');
                    var savingsEl = card.querySelector('.js-plan-savings-badge');
                    var subBtn = card.querySelector('.js-ls-subscribe-btn');

                    if (totalEl) totalEl.textContent = total.toLocaleString('tr-TR') + ' ₺';
                    if (periodEl) periodEl.textContent = dur === 1 ? '/ Ay' : ('/ ' + dur + ' Ay Toplam');
                    if (breakdownEl) {
                        var strikeHtml = disc > 0
                            ? '<s style="opacity:0.65;margin-right:6px;">' + original.toLocaleString('tr-TR') + ' ₺</s> '
                            : '';
                        breakdownEl.innerHTML = strikeHtml + 'Aylık Maliyet: <strong>' + perMonth.toLocaleString('tr-TR') + ' ₺ / Ay</strong>';
                    }
                    if (savingsEl) {
                        savingsEl.textContent = disc > 0 ? (dur + ' Ay • %' + disc + ' İndirim') : (dur + ' Ay Süreli');
                    }
                    if (subBtn) {
                        subBtn.setAttribute('data-plan-duration', String(dur));
                        subBtn.setAttribute('data-plan-price', String(total));
                    }
                });
            }

            periodTabs.forEach(function (tab) {
                tab.addEventListener('click', function () {
                    periodTabs.forEach(function (t) {
                        t.classList.remove('is-active');
                        t.setAttribute('aria-selected', 'false');
                    });
                    tab.classList.add('is-active');
                    tab.setAttribute('aria-selected', 'true');
                    applyBillingPeriod(tab.getAttribute('data-ls-billing-months'));
                });
            });
        }

        var subButtons = document.querySelectorAll('.js-ls-subscribe-btn');
        if (!subButtons.length || typeof window.lsAjax === 'undefined') return;

        var branchSelect = document.getElementById('ls-membership-sport-select');

        subButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (!window.lsAjax.isLoggedIn) {
                    if (typeof window.lsRequireLoginPrompt === 'function') {
                        window.lsRequireLoginPrompt('Üyelik planına abone olmak ve 3B Dijital QR Kartınızı aktifleştirmek için lütfen üye girişi yapın veya kayıt olun.');
                    }
                    return;
                }

                var planId = btn.getAttribute('data-plan-id');
                var planName = btn.getAttribute('data-plan-name');
                var duration = btn.getAttribute('data-plan-duration') || '1';
                var price = btn.getAttribute('data-plan-price') || '0';
                var sportBranch = branchSelect ? branchSelect.value : 'Tüm Spor Branşları (8 Branş VIP)';

                var origText = btn.textContent;
                btn.disabled = true;
                btn.textContent = 'Üyelik Aktifleştiriliyor...';

                var fd = new FormData();
                fd.append('action', 'ls_activate_membership');
                fd.append('nonce', window.lsAjax.nonce);
                fd.append('plan_id', planId);
                fd.append('plan_name', planName);
                fd.append('duration_months', duration);
                fd.append('price', price);
                fd.append('sport_branch', sportBranch);

                fetch(window.lsAjax.ajaxUrl, {
                    method: 'POST',
                    body: fd
                })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    btn.disabled = false;
                    btn.textContent = origText;

                    if (res && res.success) {
                        showToast(res.data.message, 'success');
                        if (res.data.redirectUrl) {
                            setTimeout(function () {
                                window.location.href = res.data.redirectUrl;
                            }, 1200);
                        }
                    } else {
                        showToast((res && res.data && res.data.message) || 'Abonelik işlemi başarısız oldu.', 'error');
                    }
                })
                .catch(function () {
                    btn.disabled = false;
                    btn.textContent = origText;
                    showToast('Bağlantı hatası oluştu.', 'error');
                });
            });
        });
    }

    /* ======================================================================
       7. APPLE-STYLE INTERSECTIONOBSERVER SCROLL REVEAL SYSTEM
       ====================================================================== */
    function initScrollReveals() {
        var revealNodes = document.querySelectorAll('[data-reveal]');
        if (!revealNodes.length) return;

        var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches ||
            document.documentElement.classList.contains('ls-a11y-reduce-motion');

        if (reduceMotion || !('IntersectionObserver' in window)) {
            revealNodes.forEach(function (el) {
                el.classList.add('is-revealed');
            });
            return;
        }

        document.documentElement.classList.add('ls-reveal-ready');

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    var el = entry.target;
                    var delay = el.getAttribute('data-reveal-delay');
                    if (delay) {
                        el.style.transitionDelay = delay + 'ms';
                    }
                    el.classList.add('is-revealed');
                    observer.unobserve(el);
                }
            });
        }, {
            threshold: 0.12,
            rootMargin: '0px 0px -40px 0px'
        });

        revealNodes.forEach(function (el) {
            observer.observe(el);
        });
    }

    /* ======================================================================
       8. TRANSPARENT-TO-GLASS SCROLL HEADER CONTROLLER
       ====================================================================== */
    function initScrollHeader() {
        var header = document.getElementById('ls-site-header') || document.querySelector('.ls-header');
        if (!header) return;

        function syncHeader() {
            header.classList.toggle('is-scrolled', window.scrollY > 8);
        }

        syncHeader();
        window.addEventListener('scroll', syncHeader, { passive: true });
    }

    /* ======================================================================
       9. DISMISSIBLE TOP ANNOUNCEMENT BAR
       ====================================================================== */
    function initAnnouncementBar() {
        var bar = document.getElementById('ls-announcement-bar');
        if (!bar) return;

        var key = 'ls_dismissed_ann_' + (bar.getAttribute('data-announcement-key') || 'default');
        try {
            if (sessionStorage.getItem(key) === '1') {
                bar.classList.add('is-dismissed');
                return;
            }
        } catch (e) {}

        var closeBtn = document.getElementById('ls-announcement-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                bar.classList.add('is-dismissed');
                try {
                    sessionStorage.setItem(key, '1');
                } catch (e) {}
            });
        }
    }

    /* ======================================================================
       10. UNIFIED USER ACCOUNT DROPDOWN PILL (YÖNETİCİ / ÜYE ▾)
       ====================================================================== */
    function initAccountDropdown() {
        var btn = document.getElementById('ls-account-menu-btn');
        var menu = document.getElementById('ls-account-dropdown');
        if (!btn || !menu) return;

        function setOpen(open) {
            menu.classList.toggle('is-open', open);
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) {
                var notifDropdown = document.getElementById('ls-notif-dropdown');
                var notifBtn = document.getElementById('ls-notif-bell-btn');
                if (notifDropdown && notifDropdown.classList.contains('is-open')) {
                    notifDropdown.classList.remove('is-open');
                    if (notifBtn) notifBtn.setAttribute('aria-expanded', 'false');
                }
            }
        }

        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            setOpen(!menu.classList.contains('is-open'));
        });

        document.addEventListener('click', function (e) {
            if (menu.classList.contains('is-open') && !menu.contains(e.target) && !btn.contains(e.target)) {
                setOpen(false);
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && menu.classList.contains('is-open')) {
                setOpen(false);
                btn.focus();
            }
        });
    }

    function initAll() {
        initAnnouncementBar();
        initAccountDropdown();
        initScrollHeader();
        initScrollReveals();
        initStatsCounters();
        initSmartMatcher();
        initFilterGrids();
        initMandatoryLoginModal();
        initBookingForms();
        initMembershipPlans();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})();
