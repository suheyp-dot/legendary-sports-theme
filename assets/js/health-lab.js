/**
 * Legendary Sports — Pro Calorie, Macro & Health Lab + Live Occupancy Monitor
 * (`assets/js/health-lab.js`)
 *
 * 1. Real-time Mifflin-St Jeor Calculator (BMR, Daily Calories, BMI Bar, Water, Protein, Macros)
 * 2. Live Facility Occupancy Monitor (Dynamic time-of-day realistic percentages + pulsing dots)
 */
(function () {
    'use strict';

    /* ======================================================================
       1. PRO CALORIE, MACRO & HEALTH LAB (MIFFLIN-ST JEOR)
       ====================================================================== */
    function initHealthLab() {
        var root = document.getElementById('ls-health-lab-section');
        if (!root) return;

        var genderInputs = root.querySelectorAll('input[name="ls_hl_gender"]');
        var ageEl = document.getElementById('ls-hl-age');
        var heightEl = document.getElementById('ls-hl-height');
        var weightEl = document.getElementById('ls-hl-weight');
        var activityEl = document.getElementById('ls-hl-activity');
        var goalEl = document.getElementById('ls-hl-goal');

        var outCalories = document.getElementById('ls-hl-out-calories');
        var outBmr = document.getElementById('ls-hl-out-bmr');
        var outBmi = document.getElementById('ls-hl-out-bmi');
        var outBmiLabel = document.getElementById('ls-hl-out-bmi-label');
        var outBmiBar = document.getElementById('ls-hl-out-bmi-bar');
        var outWater = document.getElementById('ls-hl-out-water');
        var outProtein = document.getElementById('ls-hl-out-protein');

        var segProt = document.getElementById('ls-macro-seg-protein');
        var segCarb = document.getElementById('ls-macro-seg-carb');
        var segFat = document.getElementById('ls-macro-seg-fat');

        var lblProt = document.getElementById('ls-macro-lbl-protein');
        var lblCarb = document.getElementById('ls-macro-lbl-carb');
        var lblFat = document.getElementById('ls-macro-lbl-fat');

        var recTitle = document.getElementById('ls-hl-rec-title');
        var recDesc = document.getElementById('ls-hl-rec-desc');
        var recLink = document.getElementById('ls-hl-rec-link');

        function getGender() {
            for (var i = 0; i < genderInputs.length; i++) {
                if (genderInputs[i].checked) return genderInputs[i].value;
            }
            return 'erkek';
        }

        function compute() {
            var gender = getGender();
            var age = Math.max(14, Math.min(90, parseFloat(ageEl.value) || 26));
            var height = Math.max(130, Math.min(230, parseFloat(heightEl.value) || 178));
            var weight = Math.max(35, Math.min(200, parseFloat(weightEl.value) || 75));
            var activity = parseFloat(activityEl.value) || 1.55;
            var goal = goalEl.value || 'koru';

            // Mifflin-St Jeor Equation
            var bmr = (10 * weight) + (6.25 * height) - (5 * age) + (gender === 'erkek' ? 5 : -161);
            var tdee = bmr * activity;

            var targetCal = tdee;
            var pPct = 30, cPct = 45, fPct = 25;
            var recPkgName = 'Pro Performans Bireysel PT Paketi (16 Seans)';
            var recPkgText = 'Mevcut atletik formunuzu koruyarak kuvvet ve kondisyonunuzu bir üst seviyeye taşımak için ideal program.';

            if (goal === 'ver') {
                targetCal = Math.max(1250, tdee - 450);
                pPct = 35; cPct = 35; fPct = 30;
                recPkgName = 'Pro Performans Bireysel PT & Yağ Yakım Programı';
                recPkgText = 'Yüksek kalori yakımlı fonksiyonel antrenman + Boks & Fitness kombinasyonuyla sağlıklı yağ yakımı.';
            } else if (goal === 'kazan') {
                targetCal = tdee + 350;
                pPct = 30; cPct = 50; fPct = 20;
                recPkgName = 'Legendary VIP Şampiyon Hipertrofi PT Paketi (24 Seans)';
                recPkgText = '2. Kat Panoramik Fitness salonunda bilimsel hipertrofi, ağırlık takibi ve sporcu beslenmesi eşleşmesi.';
            }

            // BMI calculation
            var hMeters = height / 100;
            var bmi = weight / (hMeters * hMeters);
            var bmiCat = 'Normal';
            var bmiColor = '#34D399';
            if (bmi < 18.5) {
                bmiCat = 'Zayıf';
                bmiColor = '#38BDF8';
            } else if (bmi >= 25 && bmi < 30) {
                bmiCat = 'Fazla Kilolu';
                bmiColor = '#FBBF24';
            } else if (bmi >= 30) {
                bmiCat = 'Yüksek (Obezite Riski)';
                bmiColor = '#F87171';
            }

            var bmiPercent = Math.max(8, Math.min(100, ((bmi - 14) / 24) * 100));

            // Daily Water (Liters) & Protein / Carb / Fat (grams)
            var waterLiters = (weight * 0.035) + (activity > 1.5 ? 0.55 : 0.2);
            var proteinGrams = Math.round((targetCal * (pPct / 100)) / 4);
            var carbGrams = Math.round((targetCal * (cPct / 100)) / 4);
            var fatGrams = Math.round((targetCal * (fPct / 100)) / 9);

            if (outCalories) outCalories.textContent = Math.round(targetCal).toLocaleString('tr-TR');
            if (outBmr) outBmr.textContent = Math.round(bmr).toLocaleString('tr-TR') + ' kcal';
            if (outBmi) outBmi.textContent = bmi.toFixed(1);
            if (outBmiLabel) {
                outBmiLabel.textContent = bmiCat;
                outBmiLabel.style.color = bmiColor;
            }
            if (outBmiBar) {
                outBmiBar.style.width = Math.round(bmiPercent) + '%';
                outBmiBar.style.backgroundColor = bmiColor;
            }
            if (outWater) outWater.textContent = waterLiters.toFixed(1) + ' Lt';
            if (outProtein) outProtein.textContent = proteinGrams + ' g';

            if (segProt) segProt.style.width = pPct + '%';
            if (segCarb) segCarb.style.width = cPct + '%';
            if (segFat) segFat.style.width = fPct + '%';

            if (lblProt) lblProt.textContent = 'Protein: %' + pPct + ' (' + proteinGrams + 'g)';
            if (lblCarb) lblCarb.textContent = 'Karbonhidrat: %' + cPct + ' (' + carbGrams + 'g)';
            if (lblFat) lblFat.textContent = 'Sağlıklı Yağ: %' + fPct + ' (' + fatGrams + 'g)';

            if (recTitle) recTitle.textContent = recPkgName;
            if (recDesc) recDesc.textContent = recPkgText;
            if (recLink) {
                recLink.setAttribute('data-recommended-goal', goal);
            }
        }

        [ageEl, heightEl, weightEl, activityEl, goalEl].forEach(function (el) {
            if (!el) return;
            el.addEventListener('input', compute);
            el.addEventListener('change', compute);
        });
        genderInputs.forEach(function (r) {
            r.addEventListener('change', compute);
        });

        compute();
    }

    /* ======================================================================
       2. LIVE FACILITY OCCUPANCY MONITOR (CANLI TESİS YOĞUNLUĞU)
       ====================================================================== */
    function initOccupancyMonitor() {
        var strip = document.getElementById('ls-occupancy-strip');
        if (!strip) return;

        var zones = [
            { id: 'occ-fitness', key: 'fitness', base: 48, peakBoost: 34 },
            { id: 'occ-yuzme', key: 'yuzme', base: 30, peakBoost: 24 },
            { id: 'occ-basketbol', key: 'basketbol', base: 42, peakBoost: 38 },
            { id: 'occ-futbol', key: 'futbol', base: 36, peakBoost: 42 },
            { id: 'occ-kafe', key: 'kafe', base: 26, peakBoost: 28 }
        ];

        var occConfig = (typeof window.lsOccupancyConfig === 'object' && window.lsOccupancyConfig) ? window.lsOccupancyConfig : null;
        var isManualMode = Boolean(occConfig && occConfig.mode === 'manual' && occConfig.values);

        function applyZoneCard(card, pct) {
            var clamped = Math.max(0, Math.min(100, Math.round(Number(pct) || 0)));
            var statusText = 'Sakin';
            var statusClass = 'is-calm';
            if (clamped >= 72) {
                statusText = 'Yoğun';
                statusClass = 'is-busy';
            } else if (clamped >= 45) {
                statusText = 'Orta';
                statusClass = 'is-moderate';
            }

            var pctEl = card.querySelector('.js-occ-pct');
            var statusEl = card.querySelector('.js-occ-status');
            var dotEl = card.querySelector('.js-occ-dot');

            if (pctEl) pctEl.textContent = '%' + clamped;
            if (statusEl) statusEl.textContent = statusText;
            if (dotEl) {
                dotEl.className = 'ls-occ-dot js-occ-dot ' + statusClass;
            }
        }

        function updateOccupancy() {
            if (isManualMode) {
                zones.forEach(function (z) {
                    var card = document.getElementById(z.id);
                    if (!card) return;
                    var manualVal = occConfig.values[z.key];
                    applyZoneCard(card, typeof manualVal !== 'undefined' ? manualVal : z.base);
                });
                return;
            }

            var hour = new Date().getHours();
            // Evening 17:00-21:00 and Morning 08:00-10:00 peak realism
            var timeFactor = 0.35;
            if (hour >= 17 && hour <= 21) timeFactor = 0.92;
            else if (hour >= 8 && hour <= 11) timeFactor = 0.62;
            else if (hour >= 12 && hour <= 16) timeFactor = 0.52;
            else timeFactor = 0.22;

            zones.forEach(function (z, idx) {
                var card = document.getElementById(z.id);
                if (!card) return;

                var jitter = Math.round(Math.sin(Date.now() / 40000 + idx * 1.7) * 5);
                var pct = Math.max(12, Math.min(94, Math.round(z.base * timeFactor + z.peakBoost * timeFactor + jitter)));
                applyZoneCard(card, pct);
            });
        }

        updateOccupancy();
        if (!isManualMode) {
            setInterval(updateOccupancy, 30000);
        }
    }

    function boot() {
        initHealthLab();
        initOccupancyMonitor();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
