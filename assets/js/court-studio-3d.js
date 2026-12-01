/**
 * Legendary Sports — Dedicated 3D Court Studio Modal (`assets/js/court-studio-3d.js`)
 *
 * Builds unique, high-detail procedural 3D dioramas per sport branch (`spor_dali`)
 * and indoor/outdoor architecture (`konum_tipi`) using offline Three.js r128.
 * Features full 360° spherical orbit, scroll zoom, camera presets, day/night switch,
 * auto-rotate toggle, live animated pool water, and complete WebGL disposal on close.
 */
(function () {
    'use strict';

    var activeSession = null;

    function createStudioSession(courtData) {
        var THREE = window.THREE;
        var mount = document.getElementById('ls-studio-canvas-mount');
        if (!mount || !THREE) return null;

        var width = Math.max(mount.clientWidth || 960, 320);
        var height = Math.max(mount.clientHeight || 500, 320);

        var scene = new THREE.Scene();
        scene.background = null;

        var camera = new THREE.PerspectiveCamera(42, width / height, 0.3, 300);

        var renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'high-performance' });
        renderer.setSize(width, height);
        renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
        renderer.shadowMap.enabled = true;
        renderer.shadowMap.type = THREE.PCFSoftShadowMap;
        renderer.setClearColor(0x000000, 0);

        mount.innerHTML = '';
        mount.appendChild(renderer.domElement);

        /* ==================================================================
           1. LIGHTING RIG (DAY & NIGHT MODES)
           ================================================================== */
        var ambientLight = new THREE.AmbientLight(0xFFF9EE, 0.95);
        scene.add(ambientLight);

        var hemiLight = new THREE.HemisphereLight(0xF5EFE6, 0x1F3D2B, 0.72);
        hemiLight.position.set(0, 40, 0);
        scene.add(hemiLight);

        var keyLight = new THREE.DirectionalLight(0xFFFFFF, 1.05);
        keyLight.position.set(22, 34, 20);
        keyLight.castShadow = true;
        keyLight.shadow.mapSize.width = 1024;
        keyLight.shadow.mapSize.height = 1024;
        keyLight.shadow.camera.near = 2;
        keyLight.shadow.camera.far = 110;
        keyLight.shadow.camera.left = -28;
        keyLight.shadow.camera.right = 28;
        keyLight.shadow.camera.top = 28;
        keyLight.shadow.camera.bottom = -28;
        scene.add(keyLight);

        var rimLight = new THREE.PointLight(0x8B5CF6, 0.5, 80);
        rimLight.position.set(-18, 14, -14);
        scene.add(rimLight);

        var nightLights = [];
        var nightGlowMats = [];
        var animatedWaterGeo = null;
        var animatedWaterBaseY = null;

        /* ==================================================================
           2. SHARED ARCHITECTURAL MATERIALS & HELPERS
           ================================================================== */
        var matPedestal = new THREE.MeshStandardMaterial({ color: 0x14291D, roughness: 0.78, metalness: 0.12 });
        var matSand = new THREE.MeshStandardMaterial({ color: 0xE8DCC4, roughness: 0.55, metalness: 0.1 });
        var matWhite = new THREE.MeshStandardMaterial({ color: 0xF5EFE6, roughness: 0.4, metalness: 0.05 });
        var matViolet = new THREE.MeshStandardMaterial({ color: 0x8B5CF6, roughness: 0.35, metalness: 0.2, emissive: 0x2B165C, emissiveIntensity: 0.35 });
        var matGlass = new THREE.MeshPhongMaterial({ color: 0x163122, shininess: 110, transparent: true, opacity: 0.35, side: THREE.DoubleSide });
        var matNet = new THREE.MeshBasicMaterial({ color: 0xF5EFE6, wireframe: true, transparent: true, opacity: 0.55 });
        var matFence = new THREE.MeshBasicMaterial({ color: 0xE8DCC4, wireframe: true, transparent: true, opacity: 0.36 });
        var matLineWhite = new THREE.LineBasicMaterial({ color: 0xF5EFE6 });

        function addBoxOutline(mesh, hex) {
            var line = new THREE.LineSegments(
                new THREE.EdgesGeometry(mesh.geometry),
                new THREE.LineBasicMaterial({ color: hex || 0xE8DCC4, transparent: true, opacity: 0.65 })
            );
            mesh.add(line);
        }

        function addPedestal(w, d) {
            var base = new THREE.Mesh(new THREE.BoxGeometry(w + 6, 1.4, d + 6), matPedestal);
            base.position.set(0, -0.72, 0);
            base.receiveShadow = true;
            addBoxOutline(base, 0x8B5CF6);
            scene.add(base);

            var trim = new THREE.Mesh(
                new THREE.BoxGeometry(w + 6.1, 0.14, d + 6.1),
                new THREE.MeshBasicMaterial({ color: 0x8B5CF6 })
            );
            trim.position.set(0, -1.35, 0);
            scene.add(trim);
            nightGlowMats.push(trim.material);
        }

        function addFloodlightRig(w, d, poleH) {
            var h = poleH || 10.5;
            var corners = [
                [-w / 2 - 1.5, -d / 2 - 1.5],
                [w / 2 + 1.5, -d / 2 - 1.5],
                [-w / 2 - 1.5, d / 2 + 1.5],
                [w / 2 + 1.5, d / 2 + 1.5]
            ];
            corners.forEach(function (pt) {
                var pole = new THREE.Mesh(new THREE.CylinderGeometry(0.14, 0.22, h, 8), matSand);
                pole.position.set(pt[0], h / 2, pt[1]);
                pole.castShadow = true;
                scene.add(pole);

                var lampMat = new THREE.MeshBasicMaterial({ color: 0xE8DCC4 });
                var lamp = new THREE.Mesh(new THREE.BoxGeometry(1.4, 0.45, 0.8), lampMat);
                lamp.position.set(pt[0], h, pt[1]);
                lamp.lookAt(0, 0, 0);
                scene.add(lamp);
                nightGlowMats.push(lampMat);

                var light = new THREE.PointLight(0xFFF3D6, 0, 52);
                light.position.set(pt[0] * 0.85, h - 0.5, pt[1] * 0.85);
                scene.add(light);
                nightLights.push(light);
            });
        }

        function addIndoorArches(w, d, archH) {
            var h = archH || 9.5;
            for (var x = -w / 2 + 2; x <= w / 2 - 2; x += 6.5) {
                // Vertical structural columns
                var colL = new THREE.Mesh(new THREE.BoxGeometry(0.45, h, 0.45), matSand);
                colL.position.set(x, h / 2, -d / 2 - 1.8);
                var colR = new THREE.Mesh(new THREE.BoxGeometry(0.45, h, 0.45), matSand);
                colR.position.set(x, h / 2, d / 2 + 1.8);
                scene.add(colL, colR);

                // Overhead arch beam
                var beam = new THREE.Mesh(new THREE.BoxGeometry(0.38, 0.42, d + 4), matSand);
                beam.position.set(x, h, 0);
                scene.add(beam);

                // Violet/Warm ceiling LED light bar
                var ledMat = new THREE.MeshBasicMaterial({ color: 0xA78BFA });
                var led = new THREE.Mesh(new THREE.BoxGeometry(0.22, 0.14, d * 0.75), ledMat);
                led.position.set(x, h - 0.3, 0);
                scene.add(led);
                nightGlowMats.push(ledMat);
            }

            // Skylight translucent canopy
            var canopy = new THREE.Mesh(new THREE.BoxGeometry(w + 3, 0.16, d + 3.6), matGlass);
            canopy.position.set(0, h + 0.3, 0);
            scene.add(canopy);

            var indoorLight = new THREE.PointLight(0xDDD6FE, 0.25, 65);
            indoorLight.position.set(0, h - 1, 0);
            scene.add(indoorLight);
            nightLights.push(indoorLight);
        }

        function addWireFence(w, d, fh) {
            var h = fh || 3.4;
            var hw = w / 2 + 1.0;
            var hd = d / 2 + 1.0;
            var sides = [
                [w + 2, h, 0, h / 2, -hd, 0],
                [w + 2, h, 0, h / 2, hd, 0],
                [d + 2, h, -hw, h / 2, 0, Math.PI / 2],
                [d + 2, h, hw, h / 2, 0, Math.PI / 2]
            ];
            sides.forEach(function (s) {
                var m = new THREE.Mesh(new THREE.PlaneGeometry(s[0], s[1], 12, 4), matFence);
                m.position.set(s[2], s[3], s[4]);
                m.rotation.y = s[5];
                scene.add(m);
            });
        }

        function createCircleLine(radius, y, segs) {
            var pts = [];
            var count = segs || 36;
            for (var i = 0; i <= count; i++) {
                var a = (i / count) * Math.PI * 2;
                pts.push(new THREE.Vector3(Math.cos(a) * radius, y, Math.sin(a) * radius));
            }
            return new THREE.Line(new THREE.BufferGeometry().setFromPoints(pts), matLineWhite);
        }

        /* ==================================================================
           3. DEDICATED PROCEDURAL 3D DIORAMAS PER SPORT BRANCH
           ================================================================== */
        var sport = (courtData && courtData.spor_dali) ? courtData.spor_dali : 'futbol';
        var isIndoor = courtData && (courtData.konum_tipi === 'kat_1' || courtData.konum_tipi === 'kat_2');

        function buildFootballDiorama() {
            var w = 28, d = 17;
            addPedestal(w, d);

            // Striped Turf Pitch
            var stripes = 10;
            var stripeW = w / stripes;
            for (var i = 0; i < stripes; i++) {
                var turfMat = new THREE.MeshStandardMaterial({
                    color: i % 2 === 0 ? 0x266B42 : 0x2F7D4E,
                    roughness: 0.85
                });
                var strip = new THREE.Mesh(new THREE.BoxGeometry(stripeW, 0.25, d), turfMat);
                strip.position.set(-w / 2 + stripeW * (i + 0.5), 0.12, 0);
                strip.receiveShadow = true;
                scene.add(strip);
            }

            // Crisp White Pitch Markings
            var y = 0.28;
            var hw = w * 0.45, hd = d * 0.44;
            var pts = [
                new THREE.Vector3(-hw, y, -hd), new THREE.Vector3(hw, y, -hd),
                new THREE.Vector3(hw, y, -hd), new THREE.Vector3(hw, y, hd),
                new THREE.Vector3(hw, y, hd), new THREE.Vector3(-hw, y, hd),
                new THREE.Vector3(-hw, y, hd), new THREE.Vector3(-hw, y, -hd),
                new THREE.Vector3(0, y, -hd), new THREE.Vector3(0, y, hd),
                // Left Penalty Box
                new THREE.Vector3(-hw, y, -4.2), new THREE.Vector3(-hw + 4.4, y, -4.2),
                new THREE.Vector3(-hw + 4.4, y, -4.2), new THREE.Vector3(-hw + 4.4, y, 4.2),
                new THREE.Vector3(-hw + 4.4, y, 4.2), new THREE.Vector3(-hw, y, 4.2),
                // Right Penalty Box
                new THREE.Vector3(hw, y, -4.2), new THREE.Vector3(hw - 4.4, y, -4.2),
                new THREE.Vector3(hw - 4.4, y, -4.2), new THREE.Vector3(hw - 4.4, y, 4.2),
                new THREE.Vector3(hw - 4.4, y, 4.2), new THREE.Vector3(hw, y, 4.2)
            ];
            scene.add(new THREE.LineSegments(new THREE.BufferGeometry().setFromPoints(pts), matLineWhite));
            scene.add(createCircleLine(2.6, y, 36));

            // 3D Goals with Nets
            [-1, 1].forEach(function (side) {
                var gx = side * hw;
                var gH = 2.1, gW = 4.6, gD = 1.4;
                var pGeo = new THREE.CylinderGeometry(0.09, 0.09, gH, 8);
                var p1 = new THREE.Mesh(pGeo, matWhite);
                p1.position.set(gx, gH / 2 + 0.25, -gW / 2);
                var p2 = new THREE.Mesh(pGeo, matWhite);
                p2.position.set(gx, gH / 2 + 0.25, gW / 2);
                var bar = new THREE.Mesh(new THREE.CylinderGeometry(0.09, 0.09, gW + 0.18, 8), matWhite);
                bar.rotation.x = Math.PI / 2;
                bar.position.set(gx, gH + 0.25, 0);
                var net = new THREE.Mesh(new THREE.BoxGeometry(gD, gH, gW, 3, 4, 6), matNet);
                net.position.set(gx + side * (gD / 2), gH / 2 + 0.25, 0);
                scene.add(p1, p2, bar, net);
            });

            // 4 Corner Flags
            [[-hw, -hd], [hw, -hd], [-hw, hd], [hw, hd]].forEach(function (cf) {
                var pole = new THREE.Mesh(new THREE.CylinderGeometry(0.04, 0.04, 1.3, 6), matSand);
                pole.position.set(cf[0], 0.9, cf[1]);
                var flag = new THREE.Mesh(new THREE.BoxGeometry(0.5, 0.35, 0.05), matViolet);
                flag.position.set(cf[0] + 0.22, 1.35, cf[1]);
                scene.add(pole, flag);
            });

            // Team Dugout Benches
            [-5, 5].forEach(function (bx) {
                var benchSeat = new THREE.Mesh(new THREE.BoxGeometry(4.2, 0.45, 1.0), matSand);
                benchSeat.position.set(bx, 0.45, -d / 2 - 1.3);
                var shelter = new THREE.Mesh(new THREE.BoxGeometry(4.4, 1.8, 1.3), matGlass);
                shelter.position.set(bx, 1.15, -d / 2 - 1.45);
                addBoxOutline(shelter, 0x8B5CF6);
                scene.add(benchSeat, shelter);
            });

            if (isIndoor) {
                addIndoorArches(w, d, 9.5);
            } else {
                addWireFence(w, d, 3.6);
                addFloodlightRig(w, d, 11.5);
            }
        }

        function buildBasketballDiorama() {
            var w = 24, d = 15;
            addPedestal(w, d);

            // Polished Maple Hardwood Court
            var court = new THREE.Mesh(
                new THREE.BoxGeometry(w, 0.3, d),
                new THREE.MeshStandardMaterial({ color: 0xB88B4A, roughness: 0.28, metalness: 0.1 })
            );
            court.position.y = 0.15;
            court.receiveShadow = true;
            addBoxOutline(court, 0xE8DCC4);
            scene.add(court);

            // Key Paint Zones & Center Circle Accent
            var paintMat = new THREE.MeshStandardMaterial({ color: 0x1F3D2B, roughness: 0.4 });
            [-1, 1].forEach(function (side) {
                var key = new THREE.Mesh(new THREE.BoxGeometry(4.6, 0.04, 4.4), paintMat);
                key.position.set(side * (w / 2 - 3.6), 0.31, 0);
                scene.add(key);

                // 3-Point Arc
                var arcPts = [];
                for (var s = -12; s <= 12; s++) {
                    var ang = (s / 12) * (Math.PI * 0.46);
                    var ax = side * (w / 2 - 1.8) - side * Math.cos(ang) * 5.6;
                    var az = Math.sin(ang) * 5.6;
                    arcPts.push(new THREE.Vector3(ax, 0.33, az));
                }
                scene.add(new THREE.Line(new THREE.BufferGeometry().setFromPoints(arcPts), matLineWhite));
            });

            var centerFill = new THREE.Mesh(new THREE.CylinderGeometry(2.1, 2.1, 0.04, 28), matViolet);
            centerFill.position.set(0, 0.31, 0);
            scene.add(centerFill);
            scene.add(createCircleLine(2.15, 0.34, 32));

            // Boundary & Halfway lines
            var y = 0.33, hw = w * 0.45, hd = d * 0.44;
            scene.add(new THREE.LineSegments(new THREE.BufferGeometry().setFromPoints([
                new THREE.Vector3(-hw, y, -hd), new THREE.Vector3(hw, y, -hd),
                new THREE.Vector3(hw, y, -hd), new THREE.Vector3(hw, y, hd),
                new THREE.Vector3(hw, y, hd), new THREE.Vector3(-hw, y, hd),
                new THREE.Vector3(-hw, y, hd), new THREE.Vector3(-hw, y, -hd),
                new THREE.Vector3(0, y, -hd), new THREE.Vector3(0, y, hd)
            ]), matLineWhite));

            // 2 Realistic Basketball Hoops (Glass Backboards & Orange Rims)
            var matOrangeRim = new THREE.MeshStandardMaterial({ color: 0xF97316, roughness: 0.3 });
            [-1, 1].forEach(function (side) {
                var baseX = side * (hw + 1.0);
                var stanchion = new THREE.Mesh(new THREE.BoxGeometry(1.2, 1.0, 1.0), matPedestal);
                stanchion.position.set(baseX + side * 0.4, 0.6, 0);
                var mast = new THREE.Mesh(new THREE.CylinderGeometry(0.16, 0.2, 3.6, 8), matSand);
                mast.position.set(baseX, 2.0, 0);
                var arm = new THREE.Mesh(new THREE.BoxGeometry(1.5, 0.22, 0.22), matSand);
                arm.position.set(baseX - side * 0.7, 3.45, 0);
                var board = new THREE.Mesh(new THREE.BoxGeometry(0.14, 1.65, 2.65), matGlass);
                board.position.set(baseX - side * 1.45, 3.65, 0);
                addBoxOutline(board, 0xF5EFE6);
                var rim = new THREE.Mesh(new THREE.TorusGeometry(0.45, 0.06, 8, 18), matOrangeRim);
                rim.rotation.x = Math.PI / 2;
                rim.position.set(baseX - side * 1.98, 3.15, 0);
                var hoopNet = new THREE.Mesh(new THREE.CylinderGeometry(0.42, 0.26, 0.65, 10, 3, true), matNet);
                hoopNet.position.set(baseX - side * 1.98, 2.8, 0);
                scene.add(stanchion, mast, arm, board, rim, hoopNet);
            });

            // Tiered Architectural Bleachers along North Side
            for (var tier = 0; tier < 3; tier++) {
                var bench = new THREE.Mesh(new THREE.BoxGeometry(16, 0.45, 1.1), tier === 1 ? matViolet : matSand);
                bench.position.set(0, 0.45 + tier * 0.75, -d / 2 - 1.4 - tier * 1.05);
                scene.add(bench);
            }

            // Suspended Digital LED Scoreboard
            var scoreboard = new THREE.Mesh(new THREE.BoxGeometry(4.2, 1.4, 1.8), matPedestal);
            scoreboard.position.set(0, 7.2, 0);
            addBoxOutline(scoreboard, 0x8B5CF6);
            scene.add(scoreboard);
            addIndoorArches(w, d, 9.2);
        }

        function buildTennisDiorama() {
            var w = 22, d = 13;
            addPedestal(w, d);

            // Outer Forest Green Surround + Inner Championship Court
            var outer = new THREE.Mesh(new THREE.BoxGeometry(w, 0.22, d), new THREE.MeshStandardMaterial({ color: 0x1F3D2B, roughness: 0.8 }));
            outer.position.y = 0.11;
            scene.add(outer);

            var inner = new THREE.Mesh(new THREE.BoxGeometry(16.5, 0.26, 8.6), new THREE.MeshStandardMaterial({ color: 0x2F6F49, roughness: 0.72 }));
            inner.position.y = 0.14;
            inner.receiveShadow = true;
            scene.add(inner);

            // Crisp Doubles, Singles & Service Lines
            var y = 0.3, hw = 8.2, hd = 4.25, shd = 3.25, sw = 4.4;
            scene.add(new THREE.LineSegments(new THREE.BufferGeometry().setFromPoints([
                new THREE.Vector3(-hw, y, -hd), new THREE.Vector3(hw, y, -hd),
                new THREE.Vector3(hw, y, -hd), new THREE.Vector3(hw, y, hd),
                new THREE.Vector3(hw, y, hd), new THREE.Vector3(-hw, y, hd),
                new THREE.Vector3(-hw, y, hd), new THREE.Vector3(-hw, y, -hd),
                // Singles sidelines
                new THREE.Vector3(-hw, y, -shd), new THREE.Vector3(hw, y, -shd),
                new THREE.Vector3(-hw, y, shd), new THREE.Vector3(hw, y, shd),
                // Service lines
                new THREE.Vector3(-sw, y, -shd), new THREE.Vector3(-sw, y, shd),
                new THREE.Vector3(sw, y, -shd), new THREE.Vector3(sw, y, shd),
                new THREE.Vector3(-sw, y, 0), new THREE.Vector3(sw, y, 0)
            ]), matLineWhite));

            // 3D Center Net & Posts
            var p1 = new THREE.Mesh(new THREE.CylinderGeometry(0.1, 0.1, 1.45, 8), matSand);
            p1.position.set(0, 0.85, -hd - 0.5);
            var p2 = new THREE.Mesh(new THREE.CylinderGeometry(0.1, 0.1, 1.45, 8), matSand);
            p2.position.set(0, 0.85, hd + 0.5);
            var net = new THREE.Mesh(new THREE.PlaneGeometry(hd * 2 + 1, 1.1, 18, 4), matNet);
            net.rotation.y = Math.PI / 2;
            net.position.set(0, 0.88, 0);
            var tape = new THREE.Mesh(new THREE.BoxGeometry(0.1, 0.12, hd * 2 + 1), matWhite);
            tape.position.set(0, 1.42, 0);
            scene.add(p1, p2, net, tape);

            // Umpire High Chair
            var chairLegs = new THREE.Mesh(new THREE.BoxGeometry(0.9, 2.2, 0.9), matSand);
            chairLegs.position.set(0, 1.2, -hd - 1.6);
            var seat = new THREE.Mesh(new THREE.BoxGeometry(1.0, 0.35, 1.0), matViolet);
            seat.position.set(0, 2.45, -hd - 1.6);
            scene.add(chairLegs, seat);

            // Player Benches
            [-3.5, 3.5].forEach(function (bx) {
                var bench = new THREE.Mesh(new THREE.BoxGeometry(2.6, 0.45, 0.85), matSand);
                bench.position.set(bx, 0.45, -hd - 1.7);
                scene.add(bench);
            });

            if (isIndoor) {
                addIndoorArches(w, d, 8.8);
            } else {
                addWireFence(w, d, 3.8);
                addFloodlightRig(w, d, 10.5);
            }
        }

        function buildVolleyballDiorama() {
            var w = 20, d = 13;
            addPedestal(w, d);

            var floor = new THREE.Mesh(new THREE.BoxGeometry(w, 0.25, d), new THREE.MeshStandardMaterial({ color: 0x26543A, roughness: 0.75 }));
            floor.position.y = 0.12;
            scene.add(floor);

            var playArea = new THREE.Mesh(new THREE.BoxGeometry(14.4, 0.29, 7.6), new THREE.MeshStandardMaterial({ color: 0xC89E65, roughness: 0.55 }));
            playArea.position.y = 0.15;
            scene.add(playArea);

            var y = 0.32, hw = 7.1, hd = 3.75, atk = 2.4;
            scene.add(new THREE.LineSegments(new THREE.BufferGeometry().setFromPoints([
                new THREE.Vector3(-hw, y, -hd), new THREE.Vector3(hw, y, -hd),
                new THREE.Vector3(hw, y, -hd), new THREE.Vector3(hw, y, hd),
                new THREE.Vector3(hw, y, hd), new THREE.Vector3(-hw, y, hd),
                new THREE.Vector3(-hw, y, hd), new THREE.Vector3(-hw, y, -hd),
                new THREE.Vector3(0, y, -hd), new THREE.Vector3(0, y, hd),
                // Attack lines (3m)
                new THREE.Vector3(-atk, y, -hd), new THREE.Vector3(-atk, y, hd),
                new THREE.Vector3(atk, y, -hd), new THREE.Vector3(atk, y, hd)
            ]), matLineWhite));

            // Tall Net Posts, Tensioned Net & Red-White Antennas
            var p1 = new THREE.Mesh(new THREE.CylinderGeometry(0.11, 0.11, 3.2, 8), matSand);
            p1.position.set(0, 1.75, -hd - 0.65);
            var p2 = new THREE.Mesh(new THREE.CylinderGeometry(0.11, 0.11, 3.2, 8), matSand);
            p2.position.set(0, 1.75, hd + 0.65);
            var vNet = new THREE.Mesh(new THREE.PlaneGeometry(hd * 2 + 1.2, 1.25, 16, 4), matNet);
            vNet.rotation.y = Math.PI / 2;
            vNet.position.set(0, 2.55, 0);
            var topBand = new THREE.Mesh(new THREE.BoxGeometry(0.1, 0.12, hd * 2 + 1.2), matWhite);
            topBand.position.set(0, 3.18, 0);

            var matAntenna = new THREE.MeshBasicMaterial({ color: 0xEF4444 });
            var ant1 = new THREE.Mesh(new THREE.CylinderGeometry(0.04, 0.04, 1.4, 6), matAntenna);
            ant1.position.set(0, 3.25, -hd);
            var ant2 = new THREE.Mesh(new THREE.CylinderGeometry(0.04, 0.04, 1.4, 6), matAntenna);
            ant2.position.set(0, 3.25, hd);

            // Referee Stand
            var refStand = new THREE.Mesh(new THREE.BoxGeometry(1.1, 1.9, 1.1), matViolet);
            refStand.position.set(0, 1.1, -hd - 1.55);
            scene.add(p1, p2, vNet, topBand, ant1, ant2, refStand);

            addWireFence(w, d, 3.4);
            addFloodlightRig(w, d, 10.5);
        }

        function buildSwimmingDiorama() {
            var w = 26, d = 16;
            addPedestal(w, d);

            // Poolside Stone Deck
            var deckMat = new THREE.MeshStandardMaterial({ color: 0xD8CCB4, roughness: 0.65 });
            var deckN = new THREE.Mesh(new THREE.BoxGeometry(w, 0.6, 2.6), deckMat);
            deckN.position.set(0, 0.3, -d / 2 + 1.3);
            var deckS = new THREE.Mesh(new THREE.BoxGeometry(w, 0.6, 2.6), deckMat);
            deckS.position.set(0, 0.3, d / 2 - 1.3);
            var deckW = new THREE.Mesh(new THREE.BoxGeometry(2.6, 0.6, d - 5.2), deckMat);
            deckW.position.set(-w / 2 + 1.3, 0.3, 0);
            var deckE = new THREE.Mesh(new THREE.BoxGeometry(2.6, 0.6, d - 5.2), deckMat);
            deckE.position.set(w / 2 - 1.3, 0.3, 0);
            scene.add(deckN, deckS, deckW, deckE);

            // Recessed Tiled Pool Basin
            var basinFloor = new THREE.Mesh(
                new THREE.BoxGeometry(w - 5.2, 0.2, d - 5.2),
                new THREE.MeshStandardMaterial({ color: 0x155E75, roughness: 0.4 })
            );
            basinFloor.position.set(0, -0.55, 0);
            scene.add(basinFloor);

            // Animated Translucent Water Surface (vertex wave geometry)
            var waterGeo = new THREE.PlaneGeometry(w - 5.3, d - 5.3, 28, 16);
            waterGeo.rotateX(-Math.PI / 2);
            var posAttr = waterGeo.attributes.position;
            animatedWaterBaseY = new Float32Array(posAttr.count);
            for (var i = 0; i < posAttr.count; i++) {
                animatedWaterBaseY[i] = posAttr.getY(i);
            }
            animatedWaterGeo = waterGeo;

            var waterMat = new THREE.MeshPhongMaterial({
                color: 0x22B8CF,
                emissive: 0x0B3C49,
                shininess: 120,
                transparent: true,
                opacity: 0.74
            });
            var waterMesh = new THREE.Mesh(waterGeo, waterMat);
            waterMesh.position.set(0, 0.38, 0);
            scene.add(waterMesh);

            // 6 Floating Lane Dividers + Starting Blocks
            var laneCount = 6;
            var poolInnerD = d - 5.4;
            var laneStep = poolInnerD / laneCount;
            for (var l = 0; l < laneCount; l++) {
                var lz = -poolInnerD / 2 + laneStep * (l + 0.5);
                if (l > 0) {
                    var ropeZ = -poolInnerD / 2 + laneStep * l;
                    var divider = new THREE.Mesh(
                        new THREE.CylinderGeometry(0.08, 0.08, w - 5.6, 6),
                        l % 2 === 0 ? matViolet : matWhite
                    );
                    divider.rotation.z = Math.PI / 2;
                    divider.position.set(0, 0.44, ropeZ);
                    scene.add(divider);
                }

                // Starting Block at West End
                var block = new THREE.Mesh(new THREE.BoxGeometry(0.85, 0.65, 0.75), matWhite);
                block.position.set(-w / 2 + 2.1, 0.9, lz);
                addBoxOutline(block, 0x8B5CF6);
                scene.add(block);
            }

            // Poolside Architectural Loungers
            [-7, -2.5, 2.5, 7].forEach(function (lx) {
                var lounger = new THREE.Mesh(new THREE.BoxGeometry(2.0, 0.35, 0.9), matViolet);
                lounger.position.set(lx, 0.78, -d / 2 + 1.1);
                scene.add(lounger);
            });

            if (isIndoor) {
                addIndoorArches(w, d, 8.8);
            } else {
                addFloodlightRig(w, d, 10.5);
            }
        }

        function buildBoxingDiorama() {
            var w = 16, d = 16;
            addPedestal(w, d);

            // Tatami Mat Floor
            var floor = new THREE.Mesh(new THREE.BoxGeometry(w, 0.25, d), new THREE.MeshStandardMaterial({ color: 0x1B3526, roughness: 0.85 }));
            floor.position.y = 0.12;
            scene.add(floor);

            // Elevated Canvas Ring Platform
            var rw = 9.2, rd = 9.2, rh = 1.4;
            var apron = new THREE.Mesh(new THREE.BoxGeometry(rw + 0.4, rh, rd + 0.4), matPedestal);
            apron.position.y = rh / 2 + 0.2;
            addBoxOutline(apron, 0x8B5CF6);
            scene.add(apron);

            var canvasTop = new THREE.Mesh(new THREE.BoxGeometry(rw, 0.2, rd), matSand);
            canvasTop.position.y = rh + 0.26;
            canvasTop.receiveShadow = true;
            scene.add(canvasTop);

            // 4 Padded Corner Posts
            var postH = 2.5;
            var cPts = [
                [-rw / 2 + 0.4, -rd / 2 + 0.4, 0x8B5CF6],
                [rw / 2 - 0.4, -rd / 2 + 0.4, 0xE8DCC4],
                [rw / 2 - 0.4, rd / 2 - 0.4, 0x8B5CF6],
                [-rw / 2 + 0.4, rd / 2 - 0.4, 0xE8DCC4]
            ];
            cPts.forEach(function (cp) {
                var post = new THREE.Mesh(
                    new THREE.CylinderGeometry(0.22, 0.22, postH, 10),
                    new THREE.MeshStandardMaterial({ color: cp[2], roughness: 0.4 })
                );
                post.position.set(cp[0], rh + 0.3 + postH / 2, cp[1]);
                post.castShadow = true;
                scene.add(post);
            });

            // 3 Rows of Tensioned Ring Ropes
            [0.65, 1.35, 2.05].forEach(function (ry, idx) {
                var rMat = new THREE.MeshStandardMaterial({ color: idx === 1 ? 0x8B5CF6 : 0xF5EFE6 });
                var span = rw - 0.8;
                var rN = new THREE.Mesh(new THREE.CylinderGeometry(0.055, 0.055, span, 6), rMat);
                rN.rotation.z = Math.PI / 2;
                rN.position.set(0, rh + 0.3 + ry, -span / 2);
                var rS = rN.clone();
                rS.position.z = span / 2;
                var rW = new THREE.Mesh(new THREE.CylinderGeometry(0.055, 0.055, span, 6), rMat);
                rW.rotation.x = Math.PI / 2;
                rW.position.set(-span / 2, rh + 0.3 + ry, 0);
                var rE = rW.clone();
                rE.position.x = span / 2;
                scene.add(rN, rS, rW, rE);
            });

            // Corner Entry Stairs
            for (var st = 0; st < 3; st++) {
                var step = new THREE.Mesh(new THREE.BoxGeometry(1.4, 0.35, 0.65), matSand);
                step.position.set(-rw / 2 - 0.6 - st * 0.45, 0.35 + (2 - st) * 0.42, rd / 2 - 1.1);
                scene.add(step);
            }

            // Dramatic Overhead Spotlight Truss Rig + Focused Beam Cone
            var truss = new THREE.Mesh(new THREE.BoxGeometry(8.5, 0.4, 8.5), matPedestal);
            truss.position.set(0, 8.2, 0);
            addBoxOutline(truss, 0xA78BFA);
            scene.add(truss);

            var ringSpot = new THREE.SpotLight(0xFFFDF5, 1.35, 45, Math.PI / 4, 0.55);
            ringSpot.position.set(0, 8.0, 0);
            scene.add(ringSpot);
            nightLights.push(ringSpot);

            var coneMat = new THREE.MeshBasicMaterial({
                color: 0xDDD6FE,
                transparent: true,
                opacity: 0.08,
                depthWrite: false,
                side: THREE.DoubleSide
            });
            var beamCone = new THREE.Mesh(new THREE.ConeGeometry(5.6, 6.8, 24, 1, true), coneMat);
            beamCone.position.set(0, 4.7, 0);
            scene.add(beamCone);
        }

        function buildFitnessDiorama() {
            var w = 24, d = 16;
            addPedestal(w, d);

            // EPDM Rubber Gym Floor + Functional Sprint Turf Strip
            var floor = new THREE.Mesh(new THREE.BoxGeometry(w, 0.25, d), new THREE.MeshStandardMaterial({ color: 0x16291E, roughness: 0.85 }));
            floor.position.y = 0.12;
            scene.add(floor);

            var turfStrip = new THREE.Mesh(new THREE.BoxGeometry(w * 0.85, 0.29, 3.2), new THREE.MeshStandardMaterial({ color: 0x2E7D4F, roughness: 0.9 }));
            turfStrip.position.set(0, 0.14, 4.4);
            addBoxOutline(turfStrip, 0xE8DCC4);
            scene.add(turfStrip);

            // 3 Stylized Power / Squat Racks with Loaded Barbells
            [-7, 0, 7].forEach(function (rx) {
                var rackGroup = new THREE.Group();
                rackGroup.position.set(rx, 0.25, -4.2);

                [[-1.1, -0.9], [1.1, -0.9], [-1.1, 0.9], [1.1, 0.9]].forEach(function (p) {
                    var upright = new THREE.Mesh(new THREE.BoxGeometry(0.18, 3.2, 0.18), matSand);
                    upright.position.set(p[0], 1.6, p[1]);
                    rackGroup.add(upright);
                });

                var topBar = new THREE.Mesh(new THREE.BoxGeometry(2.4, 0.16, 1.9), matPedestal);
                topBar.position.set(0, 3.2, 0);
                addBoxOutline(topBar, 0x8B5CF6);
                rackGroup.add(topBar);

                // Olympic Barbell + Violet Bumper Plates
                var barbell = new THREE.Mesh(new THREE.CylinderGeometry(0.05, 0.05, 3.4, 8), matWhite);
                barbell.rotation.z = Math.PI / 2;
                barbell.position.set(0, 1.75, 0.85);
                var plateL = new THREE.Mesh(new THREE.CylinderGeometry(0.45, 0.45, 0.16, 14), matViolet);
                plateL.rotation.z = Math.PI / 2;
                plateL.position.set(-1.35, 1.75, 0.85);
                var plateR = plateL.clone();
                plateR.position.x = 1.35;
                rackGroup.add(barbell, plateL, plateR);

                scene.add(rackGroup);
            });

            // Row of Modern Treadmills
            [-7.5, -4.5, -1.5, 1.5, 4.5].forEach(function (tx) {
                var deck = new THREE.Mesh(new THREE.BoxGeometry(1.3, 0.25, 2.7), matPedestal);
                deck.position.set(tx, 0.4, 0.2);
                var consolePost = new THREE.Mesh(new THREE.BoxGeometry(1.1, 1.45, 0.28), matSand);
                consolePost.position.set(tx, 1.1, -1.0);
                var screen = new THREE.Mesh(new THREE.BoxGeometry(0.9, 0.48, 0.12), matViolet);
                screen.position.set(tx, 1.65, -0.88);
                scene.add(deck, consolePost, screen);
            });

            // Dumbbell Rack
            var dbRack = new THREE.Mesh(new THREE.BoxGeometry(4.8, 1.0, 0.85), matSand);
            dbRack.position.set(8.5, 0.75, 0.2);
            addBoxOutline(dbRack, 0x8B5CF6);
            scene.add(dbRack);

            // Panoramic 2nd-Floor Glass Facade & Violet Ambient Ceiling Strips
            var backGlass = new THREE.Mesh(new THREE.PlaneGeometry(w, 6.5), matGlass);
            backGlass.position.set(0, 3.5, -d / 2);
            scene.add(backGlass);
            addIndoorArches(w, d, 7.2);
        }

        function buildTableTennisDiorama() {
            var w = 22, d = 15;
            addPedestal(w, d);

            // Taraflex Championship Floor
            var floor = new THREE.Mesh(new THREE.BoxGeometry(w, 0.24, d), new THREE.MeshStandardMaterial({ color: 0x264D3B, roughness: 0.65 }));
            floor.position.y = 0.12;
            scene.add(floor);

            // 4 Championship Tables with Nets & Surrounding Barriers
            var tableMat = new THREE.MeshStandardMaterial({ color: 0x1A4B6E, roughness: 0.35 });
            var positions = [[-5.2, -3.4], [5.2, -3.4], [-5.2, 3.4], [5.2, 3.4]];
            positions.forEach(function (pos) {
                var tg = new THREE.Group();
                tg.position.set(pos[0], 0.24, pos[1]);

                var top = new THREE.Mesh(new THREE.BoxGeometry(4.6, 0.18, 2.6), tableMat);
                top.position.y = 1.15;
                top.castShadow = true;
                addBoxOutline(top, 0xF5EFE6);
                tg.add(top);

                // Table Legs
                [[-1.8, -1.0], [1.8, -1.0], [-1.8, 1.0], [1.8, 1.0]].forEach(function (lp) {
                    var leg = new THREE.Mesh(new THREE.CylinderGeometry(0.07, 0.07, 1.1, 6), matSand);
                    leg.position.set(lp[0], 0.55, lp[1]);
                    tg.add(leg);
                });

                // Center Net
                var net = new THREE.Mesh(new THREE.PlaneGeometry(2.8, 0.38, 10, 2), matNet);
                net.rotation.y = Math.PI / 2;
                net.position.set(0, 1.42, 0);
                tg.add(net);

                // Perimeter Tournament Barrier Boards
                var barN = new THREE.Mesh(new THREE.BoxGeometry(6.8, 0.72, 0.12), matPedestal);
                barN.position.set(0, 0.36, -2.55);
                addBoxOutline(barN, 0x8B5CF6);
                var barS = barN.clone();
                barS.position.z = 2.55;
                tg.add(barN, barS);

                scene.add(tg);
            });

            addIndoorArches(w, d, 7.6);
        }

        if (sport === 'futbol') buildFootballDiorama();
        else if (sport === 'basketbol') buildBasketballDiorama();
        else if (sport === 'tenis') buildTennisDiorama();
        else if (sport === 'voleybol') buildVolleyballDiorama();
        else if (sport === 'yuzme') buildSwimmingDiorama();
        else if (sport === 'boks') buildBoxingDiorama();
        else if (sport === 'fitness') buildFitnessDiorama();
        else if (sport === 'masa_tenisi') buildTableTennisDiorama();
        else buildFootballDiorama();

        /* ==================================================================
           4. SPHERICAL 360° ORBIT, ZOOM, CAMERA PRESETS & NIGHT TOGGLE
           ================================================================== */
        var theta = Math.PI * 0.25;
        var phi = 1.02;
        var radius = 34;
        var thetaGoal = theta;
        var phiGoal = phi;
        var radiusGoal = radius;
        var target = new THREE.Vector3(0, 1.2, 0);
        var targetGoal = target.clone();
        var autoRotate = true;
        var isNight = false;

        function setPreset(name) {
            if (name === 'overview') {
                thetaGoal = Math.PI * 0.25;
                phiGoal = 1.0;
                radiusGoal = 34;
                targetGoal.set(0, 1.2, 0);
            } else if (name === 'courtside') {
                thetaGoal = 0.08;
                phiGoal = 1.32;
                radiusGoal = 17.5;
                targetGoal.set(0, 1.6, 0);
            } else if (name === 'top') {
                thetaGoal = 0;
                phiGoal = 0.12;
                radiusGoal = 36;
                targetGoal.set(0, 0, 0);
            }
        }

        function setNightMode(enable) {
            isNight = enable;
            scene.background = null;
            renderer.setClearColor(0x000000, 0);
            if (isNight) {
                ambientLight.intensity = 0.36;
                hemiLight.intensity = 0.28;
                keyLight.intensity = 0.3;
                rimLight.intensity = 1.85;
                nightLights.forEach(function (nl) { nl.intensity = 1.8; });
                nightGlowMats.forEach(function (m) { m.color.setHex(0xC4B5FD); });
            } else {
                ambientLight.intensity = 0.95;
                hemiLight.intensity = 0.72;
                keyLight.intensity = 1.05;
                rimLight.intensity = 0.5;
                nightLights.forEach(function (nl) { nl.intensity = 0; });
                nightGlowMats.forEach(function (m) { m.color.setHex(0x8B5CF6); });
            }
        }

        // Pointer drag orbit & wheel zoom
        var dragging = false;
        var lastX = 0;
        var lastY = 0;

        function onPointerDown(e) {
            dragging = true;
            lastX = e.clientX;
            lastY = e.clientY;
        }
        function onPointerMove(e) {
            if (!dragging) return;
            var dx = e.clientX - lastX;
            var dy = e.clientY - lastY;
            lastX = e.clientX;
            lastY = e.clientY;
            thetaGoal -= dx * 0.0085;
            phiGoal = Math.max(0.12, Math.min(1.42, phiGoal - dy * 0.0075));
        }
        function onPointerUp() {
            dragging = false;
        }
        function onWheel(e) {
            e.preventDefault();
            radiusGoal = Math.max(12, Math.min(58, radiusGoal + e.deltaY * 0.025));
        }
        function onResize() {
            var nw = Math.max(mount.clientWidth || 960, 320);
            var nh = Math.max(mount.clientHeight || 500, 320);
            camera.aspect = nw / nh;
            camera.updateProjectionMatrix();
            renderer.setSize(nw, nh);
        }

        mount.addEventListener('pointerdown', onPointerDown);
        window.addEventListener('pointermove', onPointerMove);
        window.addEventListener('pointerup', onPointerUp);
        mount.addEventListener('wheel', onWheel, { passive: false });
        window.addEventListener('resize', onResize);

        var rafId = 0;
        var clockStart = performance.now();

        function loop(now) {
            rafId = window.requestAnimationFrame(loop);

            if (autoRotate && !dragging) {
                thetaGoal += 0.0032;
            }

            theta += (thetaGoal - theta) * 0.09;
            phi += (phiGoal - phi) * 0.09;
            radius += (radiusGoal - radius) * 0.09;
            target.lerp(targetGoal, 0.09);

            camera.position.set(
                target.x + radius * Math.sin(phi) * Math.sin(theta),
                target.y + radius * Math.cos(phi),
                target.z + radius * Math.sin(phi) * Math.cos(theta)
            );
            camera.lookAt(target);

            // Subtle vertex wave motion for Swimming Pool dioramas
            if (animatedWaterGeo && animatedWaterBaseY) {
                var elapsed = (now - clockStart) * 0.0022;
                var pos = animatedWaterGeo.attributes.position;
                for (var vi = 0; vi < pos.count; vi++) {
                    var vx = pos.getX(vi);
                    var vz = pos.getZ(vi);
                    var wave = Math.sin(vx * 0.45 + elapsed) * 0.055 + Math.cos(vz * 0.55 + elapsed * 1.2) * 0.045;
                    pos.setY(vi, animatedWaterBaseY[vi] + wave);
                }
                pos.needsUpdate = true;
            }

            renderer.render(scene, camera);
        }

        rafId = window.requestAnimationFrame(loop);

        return {
            setPreset: setPreset,
            setNightMode: setNightMode,
            setAutoRotate: function (val) { autoRotate = val; },
            resize: onResize,
            dispose: function () {
                window.cancelAnimationFrame(rafId);
                mount.removeEventListener('pointerdown', onPointerDown);
                window.removeEventListener('pointermove', onPointerMove);
                window.removeEventListener('pointerup', onPointerUp);
                mount.removeEventListener('wheel', onWheel);
                window.removeEventListener('resize', onResize);

                scene.traverse(function (obj) {
                    if (obj.geometry) obj.geometry.dispose();
                    if (obj.material) {
                        if (Array.isArray(obj.material)) {
                            obj.material.forEach(function (m) { m.dispose(); });
                        } else {
                            obj.material.dispose();
                        }
                    }
                });
                renderer.dispose();
                mount.innerHTML = '';
            }
        };
    }

    function initCourtStudioController() {
        var modal = document.getElementById('ls-court-studio-modal');
        if (!modal) return;

        var titleEl = document.getElementById('ls-studio-title');
        var locBadge = document.getElementById('ls-studio-location-badge');
        var sportBadge = document.getElementById('ls-studio-sport-badge');
        var footerName = document.getElementById('ls-studio-footer-name');
        var footerCap = document.getElementById('ls-studio-footer-capacity');
        var footerPrice = document.getElementById('ls-studio-footer-price');
        var closeBtn = document.getElementById('ls-studio-close-btn');
        var lightBtn = document.getElementById('ls-studio-light-btn');
        var autoRotBtn = document.getElementById('ls-studio-autorotate-btn');
        var reserveBtn = document.getElementById('ls-studio-reserve-btn');
        var presetButtons = modal.querySelectorAll('[data-studio-preset]');

        var currentCourt = null;
        var nightState = false;
        var autoRotState = true;

        function closeStudio() {
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
            if (activeSession) {
                activeSession.dispose();
                activeSession = null;
            }
        }

        function openStudio(courtData) {
            if (!courtData) return;
            currentCourt = courtData;
            nightState = false;
            autoRotState = true;

            if (activeSession) {
                activeSession.dispose();
                activeSession = null;
            }

            if (titleEl) titleEl.textContent = courtData.title || '3D Saha İnceleme';
            if (locBadge) locBadge.textContent = courtData.konum_label || 'Spor Kompleksi';
            if (sportBadge) sportBadge.textContent = courtData.spor_label || 'Olimpik Branş';
            if (footerName) footerName.textContent = courtData.title || '—';
            if (footerCap) footerCap.textContent = courtData.kapasite || 'Olimpik Standart';
            if (footerPrice) {
                footerPrice.textContent = courtData.isService || !Number(courtData.saatlik_ucret)
                    ? 'Üyelere Ücretsiz'
                    : (Number(courtData.saatlik_ucret).toLocaleString('tr-TR') + ' ₺ / Saat');
            }

            if (lightBtn) {
                lightBtn.classList.remove('is-active');
                lightBtn.setAttribute('aria-pressed', 'false');
            }
            if (autoRotBtn) {
                autoRotBtn.classList.add('is-active');
                autoRotBtn.setAttribute('aria-pressed', 'true');
            }
            presetButtons.forEach(function (b) {
                b.classList.toggle('is-active', b.getAttribute('data-studio-preset') === 'overview');
            });

            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';

            setTimeout(function () {
                activeSession = createStudioSession(courtData);
                if (activeSession) activeSession.resize();
            }, 60);
        }

        window.lsOpenCourtStudio = openStudio;
        window.lsCloseCourtStudio = closeStudio;

        if (closeBtn) closeBtn.addEventListener('click', closeStudio);

        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeStudio();
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal.classList.contains('is-open')) {
                closeStudio();
            }
        });

        presetButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var preset = btn.getAttribute('data-studio-preset');
                presetButtons.forEach(function (b) { b.classList.remove('is-active'); });
                btn.classList.add('is-active');
                if (activeSession) activeSession.setPreset(preset);
            });
        });

        if (lightBtn) {
            lightBtn.addEventListener('click', function () {
                nightState = !nightState;
                lightBtn.classList.toggle('is-active', nightState);
                lightBtn.setAttribute('aria-pressed', nightState ? 'true' : 'false');
                if (activeSession) activeSession.setNightMode(nightState);
            });
        }

        if (autoRotBtn) {
            autoRotBtn.addEventListener('click', function () {
                autoRotState = !autoRotState;
                autoRotBtn.classList.toggle('is-active', autoRotState);
                autoRotBtn.setAttribute('aria-pressed', autoRotState ? 'true' : 'false');
                if (activeSession) activeSession.setAutoRotate(autoRotState);
            });
        }

        if (reserveBtn) {
            reserveBtn.addEventListener('click', function () {
                var court = currentCourt;
                closeStudio();
                if (!court) return;

                if (typeof window.lsAjax !== 'undefined' && !window.lsAjax.isLoggedIn) {
                    if (typeof window.lsRequireLoginPrompt === 'function') {
                        window.lsRequireLoginPrompt('Bu sahayı rezerve etmek için lütfen üye girişi yapın veya ücretsiz kayıt olun.');
                        return;
                    }
                }

                // On Salonlar page, scroll straight to the booking section & pre-select this court
                var bookingSection = document.getElementById('ls-court-booking-section');
                if (bookingSection && court.id) {
                    var sel = bookingSection.querySelector('[name="target_id"]');
                    if (sel) {
                        sel.value = String(court.id);
                        sel.dispatchEvent(new Event('change'));
                    }
                    bookingSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    return;
                }

                // On Homepage 3D map, focus the booking drawer button directly
                var drawerDate = document.getElementById('ls-drawer-date');
                if (drawerDate) {
                    drawerDate.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    drawerDate.focus();
                } else if (court.permalink) {
                    window.location.href = court.permalink;
                }
            });
        }

        // Bind every "3D İncele" button on Salonlar & Single Salon pages
        document.querySelectorAll('.js-open-court-studio').forEach(function (btn) {
            btn.addEventListener('click', function (ev) {
                ev.preventDefault();
                try {
                    var raw = btn.getAttribute('data-court-json');
                    if (!raw) return;
                    var parsed = JSON.parse(raw);
                    openStudio(parsed);
                } catch (e) {}
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCourtStudioController);
    } else {
        initCourtStudioController();
    }
})();
