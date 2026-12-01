/**
 * Legendary Sports — Smart Booking Reminder, Notification Center & Apple Spotlight (`Ctrl+K`)
 * (`assets/js/notifications.js`)
 *
 * 1. Navbar Notification Bell dropdown with live upcoming reminders
 * 2. 60-second polling 2-Hour Pre-Booking Reminder Engine (Browser Notification + Apple Glass Banner + WebAudio Chime)
 * 3. Live Presentation Demo Trigger ("2 Saat Öncesi Hatırlatıcıyı Test Et")
 * 4. Global Apple Spotlight Quick Search Palette (`Ctrl+K` / `Cmd+K` + Keyboard Arrows + Enter)
 */
(function () {
    'use strict';

    var NOTIFIED_STORAGE_KEY = 'ls_notified_booking_ids';

    function getNotifiedMap() {
        try {
            return JSON.parse(localStorage.getItem(NOTIFIED_STORAGE_KEY) || '{}') || {};
        } catch (e) {
            return {};
        }
    }

    function markNotified(idKey) {
        try {
            var map = getNotifiedMap();
            map[String(idKey)] = Date.now();
            localStorage.setItem(NOTIFIED_STORAGE_KEY, JSON.stringify(map));
        } catch (e) {}
    }

    /* Subtle Offline Apple-Style Chime using Web Audio API */
    function playNotificationChime() {
        try {
            var AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            var ctx = new AudioCtx();
            var now = ctx.currentTime;

            [587.33, 880].forEach(function (freq, idx) {
                var osc = ctx.createOscillator();
                var gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(freq, now + idx * 0.11);
                gain.gain.setValueAtTime(0.001, now + idx * 0.11);
                gain.gain.exponentialRampToValueAtTime(0.11, now + idx * 0.11 + 0.03);
                gain.gain.exponentialRampToValueAtTime(0.0001, now + idx * 0.11 + 0.42);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(now + idx * 0.11);
                osc.stop(now + idx * 0.11 + 0.45);
            });
        } catch (e) {}
    }

    /* Top-Right Apple-Style Glassmorphism Reminder Banner */
    function showReminderBanner(title, bodyText) {
        var stack = document.getElementById('ls-reminder-banner-stack');
        if (!stack) {
            stack = document.createElement('div');
            stack.id = 'ls-reminder-banner-stack';
            stack.className = 'ls-reminder-stack';
            stack.setAttribute('aria-live', 'assertive');
            document.body.appendChild(stack);
        }

        var banner = document.createElement('div');
        banner.className = 'ls-reminder-banner';
        banner.innerHTML =
            '<div class="ls-reminder-banner__icon" aria-hidden="true">' +
            '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>' +
            '</div>' +
            '<div class="ls-reminder-banner__content">' +
            '<strong></strong>' +
            '<p></p>' +
            '</div>' +
            '<button type="button" class="ls-reminder-banner__close" aria-label="Bildirimi Kapat">✕</button>';
        var titleNode = banner.querySelector('.ls-reminder-banner__content strong');
        var bodyNode = banner.querySelector('.ls-reminder-banner__content p');
        if (titleNode) titleNode.textContent = String(title || '');
        if (bodyNode) bodyNode.textContent = String(bodyText || '');

        var closeBtn = banner.querySelector('.ls-reminder-banner__close');
        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                banner.classList.add('is-leaving');
                setTimeout(function () {
                    if (banner.parentNode) banner.parentNode.removeChild(banner);
                }, 220);
            });
        }

        stack.appendChild(banner);
        playNotificationChime();

        setTimeout(function () {
            banner.classList.add('is-leaving');
            setTimeout(function () {
                if (banner.parentNode) banner.parentNode.removeChild(banner);
            }, 240);
        }, 8500);
    }

    /* Trigger Native OS Desktop Notification + Optional In-App Glass Banner */
    function triggerOsNotification(headline, message, withBanner) {
        var title = headline || 'Legendary Sports Bildirim';
        var body = message || '';

        if (withBanner !== false) {
            showReminderBanner(title, body);
        }

        if ('Notification' in window) {
            if (Notification.permission === 'granted') {
                try {
                    new Notification(title, { body: body });
                } catch (e) {}
            } else if (Notification.permission !== 'denied') {
                Notification.requestPermission().then(function (perm) {
                    if (perm === 'granted') {
                        try {
                            new Notification(title, { body: body });
                        } catch (e) {}
                    }
                }).catch(function () {});
            }
        }
    }

    window.lsTriggerOsNotification = triggerOsNotification;

    function triggerBookingReminder(bookingTitle, timeSlot, customMsg) {
        var headline = 'Legendary Sports Hatırlatma';
        var message = customMsg || ('Randevunuza 2 saat kaldı! ' + bookingTitle + ' - ' + timeSlot);
        triggerOsNotification(headline, message, true);
    }

    /* ======================================================================
       1. NOTIFICATION BELL DROPDOWN & 2-HOUR POLLING ENGINE
       ====================================================================== */
    function initNotificationCenter() {
        var bellBtn = document.getElementById('ls-notif-bell-btn');
        var dropdown = document.getElementById('ls-notif-dropdown');
        var badgeEl = document.getElementById('ls-notif-badge');
        var listEl = document.getElementById('ls-notif-list');
        var enableOsBtn = document.getElementById('ls-enable-os-notif-btn');
        var testBtn = document.getElementById('ls-test-reminder-btn');

        var currentReminders = [];

        function syncOsPermissionButton() {
            if (!enableOsBtn) return;
            if ('Notification' in window && Notification.permission === 'default') {
                enableOsBtn.style.display = 'inline-flex';
            } else {
                enableOsBtn.style.display = 'none';
            }
        }

        if (enableOsBtn) {
            syncOsPermissionButton();
            enableOsBtn.addEventListener('click', function () {
                if (!('Notification' in window)) return;
                Notification.requestPermission().then(function (perm) {
                    syncOsPermissionButton();
                    if (perm === 'granted') {
                        triggerOsNotification('Legendary Sports', 'Masaüstü randevu bildirimleri başarıyla aktifleştirildi!', true);
                    }
                }).catch(function () {});
            });
        }

        function renderNotificationList() {
            if (!listEl) return;

            if (!currentReminders.length) {
                listEl.innerHTML = '<div class="ls-notif-empty">Yaklaşan aktif randevu bildiriminiz bulunmuyor.</div>';
                if (badgeEl) {
                    badgeEl.textContent = '0';
                    badgeEl.style.display = 'none';
                }
                return;
            }

            if (badgeEl) {
                badgeEl.textContent = String(currentReminders.length);
                badgeEl.style.display = 'inline-flex';
            }

            listEl.innerHTML = currentReminders.map(function (item) {
                var badgeClass = item.urgent ? 'ls-badge--violet-solid' : 'ls-badge--accent';
                var timeInfo = item.urgent
                    ? '2 Saatten Az Kaldı!'
                    : (item.booking_date + ' • ' + item.time_slot);
                return (
                    '<div class="ls-notif-item' + (item.urgent ? ' is-urgent' : '') + '">' +
                    '<div class="ls-flex-between" style="gap:0.4rem;">' +
                    '<span class="ls-badge ' + badgeClass + '" style="font-size:0.7rem;padding:0.2rem 0.55rem;">' + (item.type_label || 'Hatırlatma') + '</span>' +
                    '<small style="color:var(--ls-secondary);font-size:0.72rem;">' + timeInfo + '</small>' +
                    '</div>' +
                    '<strong style="color:var(--ls-text-light);font-size:0.86rem;">' + item.title + '</strong>' +
                    (item.note ? '<span style="font-size:0.76rem;color:var(--ls-text-muted);">' + item.note + '</span>' : '') +
                    '</div>'
                );
            }).join('');
        }

        function pollUpcomingBookings() {
            if (typeof window.lsNotifData === 'undefined' || !window.lsNotifData.isLoggedIn) return;

            var fd = new FormData();
            fd.append('action', 'ls_get_upcoming_bookings');
            fd.append('nonce', window.lsNotifData.nonce);

            fetch(window.lsNotifData.ajaxUrl, {
                method: 'POST',
                body: fd
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res || !res.success || !Array.isArray(res.data.reminders)) return;
                var notified = getNotifiedMap();

                var fetched = res.data.reminders.map(function (b) {
                    var isWithinTwoHours = (b.minutes_until >= 0 && b.minutes_until <= 120);
                    if (isWithinTwoHours && !notified[String(b.id)]) {
                        markNotified(b.id);
                        triggerBookingReminder(b.title, b.time_slot);
                    }
                    return {
                        id: b.id,
                        type_label: b.type_label,
                        title: b.title,
                        booking_date: b.booking_date,
                        time_slot: b.time_slot,
                        urgent: isWithinTwoHours,
                        note: b.trainer ? ('Antrenör: ' + b.trainer) : 'Tesis Rezervasyonu'
                    };
                });

                // Preserve any manual demo notifications at top
                var demoItems = currentReminders.filter(function (x) { return x.isDemo; });
                currentReminders = demoItems.concat(fetched);
                renderNotificationList();
            })
            .catch(function () {});
        }

        if (bellBtn && dropdown) {
            bellBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                syncOsPermissionButton();
                var open = dropdown.classList.toggle('is-open');
                bellBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (open) {
                    var accMenu = document.getElementById('ls-account-dropdown');
                    var accBtn = document.getElementById('ls-account-menu-btn');
                    if (accMenu && accMenu.classList.contains('is-open')) {
                        accMenu.classList.remove('is-open');
                        if (accBtn) accBtn.setAttribute('aria-expanded', 'false');
                    }
                }
            });

            document.addEventListener('click', function (e) {
                if (dropdown.classList.contains('is-open') && !dropdown.contains(e.target) && !bellBtn.contains(e.target)) {
                    dropdown.classList.remove('is-open');
                    bellBtn.setAttribute('aria-expanded', 'false');
                }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && dropdown.classList.contains('is-open')) {
                    dropdown.classList.remove('is-open');
                    bellBtn.setAttribute('aria-expanded', 'false');
                }
            });
        }

        // Live Presentation Demo Button inside Member Dashboard (Real OS Push + Real Reminder Email)
        if (testBtn) {
            testBtn.addEventListener('click', function () {
                var demoTitle = 'Kapalı Basketbol Sahası A (PT & Kiralama)';
                var demoSlot = '19:00 - 20:00';
                var demoMsg = 'Randevunuza 2 saat kaldı! ' + demoTitle + ' - ' + demoSlot;

                // 1. Fire Real OS Desktop Notification + Top-Right Apple Banner + Chime
                triggerBookingReminder(demoTitle, demoSlot, demoMsg);

                currentReminders.unshift({
                    id: 'demo-' + Date.now(),
                    isDemo: true,
                    urgent: true,
                    type_label: '2 Saat Hatırlatma',
                    title: demoTitle,
                    booking_date: 'Bugün',
                    time_slot: demoSlot,
                    note: 'Randevunuza 2 saat kaldı! Hazırlanmayı unutmayın.'
                });
                renderNotificationList();

                // 2. Dispatch Real Branded Turkish Reminder Email via WordPress AJAX
                if (typeof window.lsNotifData !== 'undefined' && window.lsNotifData.isLoggedIn) {
                    var origLabel = testBtn.textContent;
                    testBtn.disabled = true;
                    testBtn.textContent = 'Hatırlatma E-postası Gönderiliyor...';

                    var fd = new FormData();
                    fd.append('action', 'ls_send_test_reminder_email');
                    fd.append('nonce', window.lsNotifData.nonce);

                    fetch(window.lsNotifData.ajaxUrl, {
                        method: 'POST',
                        body: fd
                    })
                    .then(function (r) { return r.json(); })
                    .then(function (res) {
                        testBtn.disabled = false;
                        testBtn.textContent = origLabel;
                        if (res && res.success && window.lsShowToast) {
                            window.lsShowToast(res.data.message, res.data.sent ? 'success' : 'info');
                        }
                    })
                    .catch(function () {
                        testBtn.disabled = false;
                        testBtn.textContent = origLabel;
                    });
                }
            });
        }

        pollUpcomingBookings();
        setInterval(pollUpcomingBookings, 60000);
    }

    /* ======================================================================
       2. APPLE SPOTLIGHT QUICK SEARCH PALETTE (`Ctrl + K` / `Cmd + K`)
       ====================================================================== */
    function initSpotlightSearch() {
        if (window.lsNotifData && window.lsNotifData.spotlightEnabled === false) return;
        var modal = document.getElementById('ls-spotlight-modal');
        var openBtn = document.getElementById('ls-spotlight-open-btn');
        var input = document.getElementById('ls-spotlight-input');
        var resultsEl = document.getElementById('ls-spotlight-results');
        if (!modal || !input || !resultsEl) return;

        var items = (window.lsNotifData && Array.isArray(window.lsNotifData.spotlightIndex))
            ? window.lsNotifData.spotlightIndex
            : [];

        var filtered = items.slice(0, 10);
        var activeIdx = 0;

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

        function renderResults() {
            if (!filtered.length) {
                resultsEl.innerHTML = '<div class="ls-spotlight-empty">Aramanızla eşleşen saha, antrenör veya araç bulunamadı.</div>';
                return;
            }

            resultsEl.innerHTML = filtered.map(function (item, i) {
                return (
                    '<a href="' + item.url + '" class="ls-spotlight-item' + (i === activeIdx ? ' is-active' : '') + '" data-spot-idx="' + i + '">' +
                    '<div class="ls-flex-col" style="gap:0.15rem;">' +
                    '<strong style="color:var(--ls-text-light);font-size:0.94rem;">' + item.title + '</strong>' +
                    '<span style="color:var(--ls-text-muted);font-size:0.8rem;">' + item.subtitle + '</span>' +
                    '</div>' +
                    '<span class="ls-badge" style="font-size:0.72rem;">' + item.category + '</span>' +
                    '</a>'
                );
            }).join('');
        }

        function openSpotlight() {
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            input.value = '';
            filtered = items.slice(0, 9);
            activeIdx = 0;
            renderResults();
            setTimeout(function () { input.focus(); }, 20);
        }

        function closeSpotlight() {
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
        }

        if (openBtn) {
            openBtn.addEventListener('click', function (e) {
                e.preventDefault();
                openSpotlight();
            });
        }

        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeSpotlight();
        });

        input.addEventListener('input', function () {
            var q = normalizeTR(input.value.trim());
            if (!q) {
                filtered = items.slice(0, 9);
            } else {
                filtered = items.filter(function (it) {
                    return normalizeTR(it.title + ' ' + it.subtitle + ' ' + it.category).indexOf(q) !== -1;
                }).slice(0, 10);
            }
            activeIdx = 0;
            renderResults();
        });

        document.addEventListener('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                if (modal.classList.contains('is-open')) {
                    closeSpotlight();
                } else {
                    openSpotlight();
                }
                return;
            }

            if (!modal.classList.contains('is-open')) return;

            if (e.key === 'Escape') {
                e.preventDefault();
                closeSpotlight();
            } else if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (filtered.length) {
                    activeIdx = (activeIdx + 1) % filtered.length;
                    renderResults();
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (filtered.length) {
                    activeIdx = (activeIdx - 1 + filtered.length) % filtered.length;
                    renderResults();
                }
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (filtered[activeIdx] && filtered[activeIdx].url) {
                    window.location.href = filtered[activeIdx].url;
                    closeSpotlight();
                }
            }
        });
    }

    function boot() {
        initNotificationCenter();
        initSpotlightSearch();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
