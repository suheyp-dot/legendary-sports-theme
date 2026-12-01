/**
 * Legendary Sports — Live QR Turnstile Verification Terminal
 * (`/assets/js/qr-turnstile.js`)
 *
 * - Real-time AJAX verification (`ls_verify_qr_turnstile`)
 * - Animated GREEN (Approved) / RED (Denied) access card + Web Audio API chime / buzz
 * - Optional browser camera scanning via `getUserMedia` + `BarcodeDetector` with graceful Turkish fallback
 * - Instant Check-In Log table updates & 1-click Demo Test buttons
 */
(function () {
    'use strict';

    var activeStream = null;
    var scanLoopTimer = null;

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    /* Web Audio API Sound Feedback (Zero External Audio Files) */
    function playTurnstileSound(isValid) {
        try {
            var AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            var ctx = new AudioCtx();
            var now = ctx.currentTime;

            if (isValid) {
                // Crisp dual-tone success chime
                [659.25, 987.77].forEach(function (freq, idx) {
                    var osc = ctx.createOscillator();
                    var gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(freq, now + idx * 0.1);
                    gain.gain.setValueAtTime(0.001, now + idx * 0.1);
                    gain.gain.exponentialRampToValueAtTime(0.14, now + idx * 0.1 + 0.02);
                    gain.gain.exponentialRampToValueAtTime(0.0001, now + idx * 0.1 + 0.32);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start(now + idx * 0.1);
                    osc.stop(now + idx * 0.1 + 0.35);
                });
            } else {
                // Subtle low error buzz
                [210, 160].forEach(function (freq, idx) {
                    var osc = ctx.createOscillator();
                    var gain = ctx.createGain();
                    osc.type = 'sawtooth';
                    osc.frequency.setValueAtTime(freq, now + idx * 0.13);
                    gain.gain.setValueAtTime(0.001, now + idx * 0.13);
                    gain.gain.exponentialRampToValueAtTime(0.09, now + idx * 0.13 + 0.02);
                    gain.gain.exponentialRampToValueAtTime(0.0001, now + idx * 0.13 + 0.22);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start(now + idx * 0.13);
                    osc.stop(now + idx * 0.13 + 0.24);
                });
            }
        } catch (e) {}
    }

    function initTurnstileTerminal() {
        var form = document.getElementById('ls-turnstile-form');
        var input = document.getElementById('ls-turnstile-token-input');
        var verifyBtn = document.getElementById('ls-turnstile-verify-btn');
        var resultCard = document.getElementById('ls-turnstile-result');
        var tbody = document.getElementById('ls-turnstile-logs-body');
        var logCountBadge = document.getElementById('ls-checkin-log-count');

        var fillValidBtn = document.getElementById('ls-fill-valid-qr-btn');
        var fillInvalidBtn = document.getElementById('ls-fill-invalid-qr-btn');
        var cameraBtn = document.getElementById('ls-turnstile-camera-btn');
        var cameraBox = document.getElementById('ls-turnstile-camera-box');
        var cameraVideo = document.getElementById('ls-turnstile-video');
        var cameraStopBtn = document.getElementById('ls-turnstile-camera-stop');
        var cameraStatus = document.getElementById('ls-turnstile-camera-status');
        var cameraMsg = document.getElementById('ls-turnstile-camera-msg');

        if (!form || !input || typeof window.lsTurnstileData === 'undefined') return;

        function renderLogsTable(logs) {
            if (!tbody || !Array.isArray(logs)) return;
            if (logCountBadge) {
                logCountBadge.textContent = logs.length + ' Kayıt';
            }
            if (!logs.length) {
                tbody.innerHTML = '<tr><td colspan="5" class="ls-adm-empty">Henüz kaydedilmiş bir turnike geçiş denemesi bulunmuyor.</td></tr>';
                return;
            }
            tbody.innerHTML = logs.map(function (entry) {
                var ok = Boolean(entry.is_approved || entry.status === 'onaylandi');
                var badgeCls = ok ? 'ls-adm-badge--success' : 'ls-adm-badge--danger';
                var badgeLbl = ok ? 'Onaylandı' : 'Reddedildi';
                return (
                    '<tr>' +
                    '<td><strong>' + escapeHtml(entry.checked_at) + '</strong></td>' +
                    '<td>' + escapeHtml(entry.member_name) + '</td>' +
                    '<td><code class="ls-adm-code">' + escapeHtml(entry.qr_token) + '</code></td>' +
                    '<td><span class="ls-adm-badge ' + badgeCls + '">' + badgeLbl + '</span></td>' +
                    '<td>' + escapeHtml(entry.reason) + '</td>' +
                    '</tr>'
                );
            }).join('');
        }

        function showAccessResult(data) {
            if (!resultCard) return;

            resultCard.classList.remove('is-idle', 'is-valid', 'is-invalid', 'is-pulse');
            void resultCard.offsetWidth;

            var valid = Boolean(data.valid);
            resultCard.classList.add(valid ? 'is-valid' : 'is-invalid', 'is-pulse');

            if (valid) {
                resultCard.innerHTML =
                    '<div class="ls-turnstile-result__icon" aria-hidden="true">✓</div>' +
                    '<strong class="ls-turnstile-result__headline">GİRİŞ ONAYLANDI — Hoş Geldiniz ' + escapeHtml(data.member_name) + '</strong>' +
                    '<p class="ls-turnstile-result__sub">QR Kod: ' + escapeHtml(data.qr_token) + ' • Turnike kapısı açıldı.</p>' +
                    '<div class="ls-turnstile-result__meta">' +
                    '<div><span>ÜYE PLANI</span><strong>' + escapeHtml(data.plan_name || '—') + '</strong></div>' +
                    '<div><span>SPOR BRANŞI</span><strong>' + escapeHtml(data.sport_branch || '—') + '</strong></div>' +
                    '<div><span>KALAN SÜRE</span><strong>' + escapeHtml(String(data.remaining_days || 0)) + ' Gün Kaldı</strong></div>' +
                    '</div>';
            } else {
                resultCard.innerHTML =
                    '<div class="ls-turnstile-result__icon" aria-hidden="true">✕</div>' +
                    '<strong class="ls-turnstile-result__headline">GİRİŞ REDDEDİLDİ — ' + escapeHtml(data.reason || 'Geçersiz QR Kodu') + '</strong>' +
                    '<p class="ls-turnstile-result__sub">Okutulan Kod: ' + escapeHtml(data.qr_token || '(BOŞ)') + ' • Turnike kapalı kaldı.</p>';
            }

            playTurnstileSound(valid);

            if (Array.isArray(data.logs)) {
                renderLogsTable(data.logs);
            }
        }

        function submitTokenVerification(tokenValue) {
            var token = String(tokenValue || '').trim();
            if (!token) {
                input.focus();
                return;
            }

            var origLabel = verifyBtn ? verifyBtn.textContent : '';
            if (verifyBtn) {
                verifyBtn.disabled = true;
                verifyBtn.textContent = 'Doğrulanıyor...';
            }

            var fd = new FormData();
            fd.append('action', 'ls_verify_qr_turnstile');
            fd.append('nonce', window.lsTurnstileData.nonce);
            fd.append('qr_token', token);

            fetch(window.lsTurnstileData.ajaxUrl, {
                method: 'POST',
                body: fd
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (verifyBtn) {
                    verifyBtn.disabled = false;
                    verifyBtn.textContent = origLabel;
                }
                if (res && res.success) {
                    showAccessResult(res.data);
                } else {
                    showAccessResult({
                        valid: false,
                        qr_token: token,
                        reason: (res && res.data && res.data.message) || 'Doğrulama hatası.'
                    });
                }
            })
            .catch(function () {
                if (verifyBtn) {
                    verifyBtn.disabled = false;
                    verifyBtn.textContent = origLabel;
                }
                showAccessResult({
                    valid: false,
                    qr_token: token,
                    reason: 'Sunucu ile bağlantı kurulamadı.'
                });
            });
        }

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            submitTokenVerification(input.value);
        });

        // Quick Demo Buttons for Live Grading
        if (fillValidBtn) {
            fillValidBtn.addEventListener('click', function () {
                var sample = window.lsTurnstileData.sampleActiveToken || '';
                input.value = sample || 'LS-2026-ORNEK';
                input.focus();
            });
        }

        if (fillInvalidBtn) {
            fillInvalidBtn.addEventListener('click', function () {
                input.value = 'LS-2026-GECERSIZ';
                input.focus();
            });
        }

        // Optional Camera Scanner (`getUserMedia` + `BarcodeDetector`) with graceful fallback
        function stopCamera() {
            if (scanLoopTimer) {
                clearInterval(scanLoopTimer);
                scanLoopTimer = null;
            }
            if (activeStream) {
                activeStream.getTracks().forEach(function (track) { track.stop(); });
                activeStream = null;
            }
            if (cameraVideo) cameraVideo.srcObject = null;
            if (cameraBox) cameraBox.style.display = 'none';
        }

        function showCameraFallback(msg) {
            stopCamera();
            if (cameraMsg) {
                cameraMsg.textContent = msg;
                cameraMsg.style.display = 'block';
            }
        }

        if (cameraStopBtn) {
            cameraStopBtn.addEventListener('click', stopCamera);
        }

        if (cameraBtn) {
            cameraBtn.addEventListener('click', function () {
                if (cameraMsg) cameraMsg.style.display = 'none';

                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    showCameraFallback('Tarayıcınız kamera erişimini desteklemiyor (HTTPS veya localhost gereklidir). QR kodunu yukarıdaki alana yapıştırarak doğrulayabilirsiniz.');
                    return;
                }

                if (typeof window.BarcodeDetector === 'undefined') {
                    showCameraFallback('Bu tarayıcı yerleşik BarcodeDetector QR okuyucusunu desteklemiyor. Üye Panelindeki "QR Kodunu Kopyala" butonunu kullanıp yukarıya yapıştırabilirsiniz.');
                    return;
                }

                var detector;
                try {
                    detector = new window.BarcodeDetector({ formats: ['qr_code'] });
                } catch (err) {
                    showCameraFallback('QR kod tarayıcı motoru başlatılamadı. Lütfen kodu manuel olarak girin.');
                    return;
                }

                navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
                    .then(function (stream) {
                        activeStream = stream;
                        if (cameraVideo) cameraVideo.srcObject = stream;
                        if (cameraBox) cameraBox.style.display = 'flex';
                        if (cameraStatus) cameraStatus.textContent = 'Kamera aktif — Üye QR kodunu kameraya yaklaştırın...';

                        scanLoopTimer = setInterval(function () {
                            if (!cameraVideo || cameraVideo.readyState < 2) return;
                            detector.detect(cameraVideo)
                                .then(function (codes) {
                                    if (codes && codes.length && codes[0].rawValue) {
                                        var detected = String(codes[0].rawValue).trim();
                                        input.value = detected;
                                        stopCamera();
                                        submitTokenVerification(detected);
                                    }
                                })
                                .catch(function () {});
                        }, 450);
                    })
                    .catch(function () {
                        showCameraFallback('Kamera izni verilmedi veya cihazda aktif kamera bulunamadı. Lütfen QR kodunu yukarıdaki alana yapıştırın.');
                    });
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initTurnstileTerminal);
    } else {
        initTurnstileTerminal();
    }
})();
