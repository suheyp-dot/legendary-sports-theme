/**
 * Legendary Sports — Interactive 2D-to-3D Three.js Architectural Facility Map
 * (`assets/js/facility-map-3d.js`)
 *
 * - Clean Unobstructed 3D View (Zero Permanent Labels; Single Cursor-Following Hover Tooltip)
 * - True-to-Hex Neutral White Day Lighting (Zero Green/Cyan Washout)
 * - Exact Distinct Matte Sport Materials (Striped Green Turf, Blue Hard-Court Tennis,
 *   Terracotta Volleyball, Turquoise Pools, Honey Maple Basketball + Burnt Orange Key,
 *   Navy Boxing Ring w/ Red & Blue Pads, Dark Asphalt Parking w/ Miniature 3D Cars)
 * - `#8B5CF6` strictly reserved for hover/selection trim glow & night rim lighting
 * - Transparent WebGL Canvas + Smooth Manual Orbit/Zoom + Drawer Scroll Isolation
 */
(function () {
    'use strict';

    var initialized = false;

    function bootFacilityMap3D() {
        if (initialized) return;
        var mount = document.getElementById('ls-3d-canvas-container');
        if (!mount) return;
        if (typeof window.THREE === 'undefined') {
            setTimeout(bootFacilityMap3D, 120);
            return;
        }
        initialized = true;

        var THREE = window.THREE;
        var mapData = window.lsMapData || {
            ajaxUrl: '/wp-admin/admin-ajax.php',
            nonce: '',
            isLoggedIn: false,
            loginUrl: '/giris-yap/',
            dashboardUrl: '/uye-paneli/',
            todayDate: new Date().toISOString().slice(0, 10),
            tomorrowDate: new Date(Date.now() + 86400000).toISOString().slice(0, 10),
            timeSlots: [
                '08:00 - 09:00', '09:00 - 10:00', '10:00 - 11:00', '11:00 - 12:00',
                '12:00 - 13:00', '13:00 - 14:00', '14:00 - 15:00', '15:00 - 16:00',
                '16:00 - 17:00', '17:00 - 18:00', '18:00 - 19:00', '19:00 - 20:00',
                '20:00 - 21:00', '21:00 - 22:00'
            ],
            courts: [],
            trainers: []
        };

        var stageEl = mount.parentElement;
        if (stageEl && stageEl.clientHeight < 400) {
            stageEl.style.minHeight = '620px';
            stageEl.style.height = '650px';
        }
        mount.style.minHeight = '620px';
        mount.style.width = '100%';

        var width = Math.max(mount.clientWidth || (stageEl ? stageEl.clientWidth : 0) || 1080, 320);
        var height = Math.max(mount.clientHeight || (stageEl ? stageEl.clientHeight : 0) || 620, 520);

        /* ==================================================================
           1. SCENE, CAMERA & TRANSPARENT SOFT-SHADOW WEBGL RENDERER
           ================================================================== */
        var scene = new THREE.Scene();
        scene.background = null;

        var camera = new THREE.PerspectiveCamera(42, width / height, 0.5, 650);

        var camTargetCurrent = new THREE.Vector3(0, 0, 0);
        var camTargetGoal = new THREE.Vector3(0, 0, 0);
        var orbitThetaCur = 0;
        var orbitThetaGoal = 0;
        var orbitPhiCur = 0.14;
        var orbitPhiGoal = 0.14;
        var orbitRadiusCur = 98;
        var orbitRadiusGoal = 98;

        var renderer;
        try {
            renderer = new THREE.WebGLRenderer({
                antialias: true,
                alpha: true,
                powerPreference: 'high-performance'
            });
            renderer.setSize(width, height);
            renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
            renderer.setClearColor(0x000000, 0);
            renderer.shadowMap.enabled = true;
            renderer.shadowMap.type = THREE.PCFSoftShadowMap;
            mount.innerHTML = '';
            mount.appendChild(renderer.domElement);
        } catch (err) {
            return;
        }

        /* ==================================================================
           2. NEUTRAL PURE-WHITE DAY LIGHTING & NIGHT FLOODLIGHT SYSTEM
           ================================================================== */
        var ambientLight = new THREE.AmbientLight(0xffffff, 0.75);
        scene.add(ambientLight);

        var hemiLight = new THREE.HemisphereLight(0xffffff, 0x333333, 0.35);
        hemiLight.position.set(0, 80, 0);
        scene.add(hemiLight);

        var dirLight = new THREE.DirectionalLight(0xffffff, 0.85);
        dirLight.position.set(40, 82, 36);
        dirLight.castShadow = true;
        dirLight.shadow.mapSize.width = 1024;
        dirLight.shadow.mapSize.height = 1024;
        dirLight.shadow.camera.near = 10;
        dirLight.shadow.camera.far = 220;
        dirLight.shadow.camera.left = -56;
        dirLight.shadow.camera.right = 56;
        dirLight.shadow.camera.top = 56;
        dirLight.shadow.camera.bottom = -56;
        dirLight.shadow.bias = -0.0005;
        scene.add(dirLight);

        var violetRimLight = new THREE.PointLight(0x8B5CF6, 0, 150);
        violetRimLight.position.set(22, 24, 0);
        scene.add(violetRimLight);

        var floodLights = [];
        var floodLampMeshes = [];
        var floodBeamMeshes = [];
        var violetLedStrips = [];
        var isNightMode = false;

        /* ==================================================================
           3. BASE ARCHITECTURAL CAMPUS SLAB, WALKWAY & TREES
           ================================================================== */
        var matGround = new THREE.MeshStandardMaterial({
            color: 0x1D2E24,
            roughness: 0.9,
            metalness: 0.04
        });
        var baseMesh = new THREE.Mesh(new THREE.BoxGeometry(96, 1.2, 64), matGround);
        baseMesh.position.set(0, -0.65, 0);
        baseMesh.receiveShadow = true;
        scene.add(baseMesh);

        var gridHelper = new THREE.GridHelper(96, 48, 0x4A5A50, 0x26382E);
        gridHelper.position.y = 0.02;
        scene.add(gridHelper);

        var walkwayMesh = new THREE.Mesh(
            new THREE.BoxGeometry(3.4, 0.14, 56),
            new THREE.MeshStandardMaterial({ color: 0xD9D2C5, roughness: 0.85, metalness: 0.04 })
        );
        walkwayMesh.position.set(1.2, 0.07, 0);
        walkwayMesh.receiveShadow = true;
        scene.add(walkwayMesh);

        var matWhiteLine = new THREE.LineBasicMaterial({ color: 0xFFFFFF });
        var matSandFrame = new THREE.MeshStandardMaterial({ color: 0xE8DCC4, roughness: 0.8, metalness: 0.05 });
        var matGoalWhite = new THREE.MeshStandardMaterial({ color: 0xFFFFFF, roughness: 0.65, metalness: 0.05 });
        var matNetTranslucent = new THREE.MeshBasicMaterial({
            color: 0xFFFFFF,
            wireframe: true,
            transparent: true,
            opacity: 0.52
        });
        var matFenceWire = new THREE.MeshBasicMaterial({
            color: 0xCCCCCC,
            wireframe: true,
            transparent: true,
            opacity: 0.28
        });

        function addArchitecturalOutline(mesh, hexColor) {
            var edges = new THREE.EdgesGeometry(mesh.geometry);
            var line = new THREE.LineSegments(
                edges,
                new THREE.LineBasicMaterial({ color: hexColor || 0xE8DCC4, transparent: true, opacity: 0.72 })
            );
            mesh.add(line);
            return line;
        }

        function createStripedTurfTexture() {
            var canvas = document.createElement('canvas');
            canvas.width = 512;
            canvas.height = 256;
            var ctx = canvas.getContext('2d');
            var stripeCount = 12;
            var sw = canvas.width / stripeCount;
            for (var i = 0; i < stripeCount; i++) {
                ctx.fillStyle = (i % 2 === 0) ? '#27AE60' : '#2ECC71';
                ctx.fillRect(i * sw, 0, sw + 1, canvas.height);
            }
            var tex = new THREE.CanvasTexture(canvas);
            tex.wrapS = THREE.ClampToEdgeWrapping;
            tex.wrapT = THREE.ClampToEdgeWrapping;
            return tex;
        }
        var footballTurfTexture = createStripedTurfTexture();

        function addArchitecturalTree(parent, x, z, scale) {
            var s = scale || 1;
            var treeGroup = new THREE.Group();
            treeGroup.position.set(x, 0, z);

            var planter = new THREE.Mesh(new THREE.CylinderGeometry(0.95 * s, 1.05 * s, 0.35, 8), matSandFrame);
            planter.position.y = 0.18;
            treeGroup.add(planter);

            var trunk = new THREE.Mesh(
                new THREE.CylinderGeometry(0.18 * s, 0.24 * s, 1.4 * s, 6),
                new THREE.MeshStandardMaterial({ color: 0x6E4E37, roughness: 0.9, metalness: 0.02 })
            );
            trunk.position.y = 0.85 * s;
            trunk.castShadow = true;
            treeGroup.add(trunk);

            var cone1 = new THREE.Mesh(
                new THREE.ConeGeometry(1.15 * s, 2.5 * s, 7),
                new THREE.MeshStandardMaterial({ color: 0x2E7D32, roughness: 0.85, metalness: 0.02 })
            );
            cone1.position.y = 2.4 * s;
            cone1.castShadow = true;
            treeGroup.add(cone1);

            var cone2 = new THREE.Mesh(
                new THREE.ConeGeometry(0.85 * s, 1.9 * s, 7),
                new THREE.MeshStandardMaterial({ color: 0x388E3C, roughness: 0.85, metalness: 0.02 })
            );
            cone2.position.y = 3.55 * s;
            cone2.castShadow = true;
            treeGroup.add(cone2);

            parent.add(treeGroup);
        }

        var groupOutdoor = new THREE.Group();
        var groupFloor1 = new THREE.Group();
        var groupFloor2 = new THREE.Group();
        var groupRoof = new THREE.Group();

        scene.add(groupOutdoor);
        scene.add(groupFloor1);
        scene.add(groupFloor2);
        scene.add(groupRoof);

        [
            [-41, -24, 1.15], [-41, -12, 1.0], [-41, 2, 1.2], [-41, 16, 1.05], [-41, 26, 1.1],
            [-14, -24, 1.1], [-1, -24, 1.05], [-1, 25, 1.15], [43, -24, 1.1], [43, 0, 1.0], [43, 24, 1.15],
            [-36, 25, 0.95], [-10, 26, 1.0], [18, -25, 0.95], [32, 25, 1.05]
        ].forEach(function (t) {
            addArchitecturalTree(groupOutdoor, t[0], t[1], t[2]);
        });

        /* ==================================================================
           4. SPORTS PROPS & TRUE-TO-HEX COURT SURFACE DETAILS
           ================================================================== */
        function addPerimeterFence(parent, w, d, baseY, fenceH) {
            var h = fenceH || 2.5;
            var hw = w / 2 + 0.25;
            var hd = d / 2 + 0.25;
            var yCenter = baseY + h / 2;

            var north = new THREE.Mesh(new THREE.PlaneGeometry(w + 0.5, h, Math.max(4, Math.round(w / 2)), 3), matFenceWire);
            north.position.set(0, yCenter, -hd);
            var south = new THREE.Mesh(new THREE.PlaneGeometry(w + 0.5, h, Math.max(4, Math.round(w / 2)), 3), matFenceWire);
            south.position.set(0, yCenter, hd);
            var west = new THREE.Mesh(new THREE.PlaneGeometry(d + 0.5, h, Math.max(4, Math.round(d / 2)), 3), matFenceWire);
            west.rotation.y = Math.PI / 2;
            west.position.set(-hw, yCenter, 0);
            var east = new THREE.Mesh(new THREE.PlaneGeometry(d + 0.5, h, Math.max(4, Math.round(d / 2)), 3), matFenceWire);
            east.rotation.y = Math.PI / 2;
            east.position.set(hw, yCenter, 0);
            parent.add(north, south, west, east);

            [[-hw, -hd], [hw, -hd], [-hw, hd], [hw, hd]].forEach(function (pt) {
                var post = new THREE.Mesh(new THREE.CylinderGeometry(0.08, 0.08, h + 0.2, 6), matSandFrame);
                post.position.set(pt[0], yCenter, pt[1]);
                parent.add(post);
            });
        }

        function addFootballGoals(parent, w, baseY) {
            var goalX = (w * 0.86) / 2;
            var goalW = 3.2, goalH = 1.35, goalDepth = 0.85;

            [-1, 1].forEach(function (side) {
                var gGroup = new THREE.Group();
                gGroup.position.set(side * goalX, baseY, 0);

                var postGeo = new THREE.CylinderGeometry(0.07, 0.07, goalH, 6);
                var p1 = new THREE.Mesh(postGeo, matGoalWhite);
                p1.position.set(0, goalH / 2, -goalW / 2);
                var p2 = new THREE.Mesh(postGeo, matGoalWhite);
                p2.position.set(0, goalH / 2, goalW / 2);
                var bar = new THREE.Mesh(new THREE.CylinderGeometry(0.07, 0.07, goalW + 0.14, 6), matGoalWhite);
                bar.rotation.x = Math.PI / 2;
                bar.position.set(0, goalH, 0);

                var netBox = new THREE.Mesh(new THREE.BoxGeometry(goalDepth, goalH, goalW, 2, 2, 4), matNetTranslucent);
                netBox.position.set(side * (goalDepth / 2), goalH / 2, 0);
                gGroup.add(p1, p2, bar, netBox);
                parent.add(gGroup);
            });
        }

        function addCenterNet(parent, d, baseY, netHeight) {
            var nh = netHeight || 1.1;
            var span = d * 0.86;
            var pGeo = new THREE.CylinderGeometry(0.08, 0.08, nh + 0.2, 6);
            var p1 = new THREE.Mesh(pGeo, matSandFrame);
            p1.position.set(0, baseY + nh / 2, -span / 2);
            var p2 = new THREE.Mesh(pGeo, matSandFrame);
            p2.position.set(0, baseY + nh / 2, span / 2);

            var netMesh = new THREE.Mesh(new THREE.PlaneGeometry(span, nh * 0.72, 10, 3), matNetTranslucent);
            netMesh.rotation.y = Math.PI / 2;
            netMesh.position.set(0, baseY + nh * 0.62, 0);

            var topTape = new THREE.Mesh(new THREE.BoxGeometry(0.08, 0.1, span), matGoalWhite);
            topTape.position.set(0, baseY + nh, 0);
            parent.add(p1, p2, netMesh, topTape);
        }

        function addBasketballHoops(parent, w, baseY) {
            var hoopX = (w * 0.84) / 2;
            var matRim = new THREE.MeshStandardMaterial({ color: 0xEA580C, roughness: 0.4, metalness: 0.2 });
            var matBoard = new THREE.MeshBasicMaterial({ color: 0xFFFFFF, transparent: true, opacity: 0.72 });

            [-1, 1].forEach(function (side) {
                var hGroup = new THREE.Group();
                hGroup.position.set(side * hoopX, baseY, 0);
                var pole = new THREE.Mesh(new THREE.CylinderGeometry(0.1, 0.12, 2.2, 6), matSandFrame);
                pole.position.set(side * 0.35, 1.1, 0);
                var board = new THREE.Mesh(new THREE.BoxGeometry(0.12, 1.05, 1.75), matBoard);
                board.position.set(0, 1.95, 0);
                var rim = new THREE.Mesh(new THREE.TorusGeometry(0.32, 0.05, 6, 14), matRim);
                rim.rotation.x = Math.PI / 2;
                rim.position.set(-side * 0.38, 1.68, 0);
                hGroup.add(pole, board, rim);
                parent.add(hGroup);
            });
        }

        function addBoxingRingStructure(parent, w, d, baseY) {
            var rw = w * 0.68, rd = d * 0.68, platH = 0.55;
            var platform = new THREE.Mesh(
                new THREE.BoxGeometry(rw, platH, rd),
                new THREE.MeshStandardMaterial({ color: 0x2C3E50, roughness: 0.85, metalness: 0.05 })
            );
            platform.position.y = baseY + platH / 2;
            addArchitecturalOutline(platform, 0xFFFFFF);
            parent.add(platform);

            var postH = 1.45;
            [
                [-rw / 2 + 0.15, -rd / 2 + 0.15, 0xE74C3C],
                [rw / 2 - 0.15, -rd / 2 + 0.15, 0xFFFFFF],
                [rw / 2 - 0.15, rd / 2 - 0.15, 0x3498DB],
                [-rw / 2 + 0.15, rd / 2 - 0.15, 0xFFFFFF]
            ].forEach(function (c) {
                var post = new THREE.Mesh(
                    new THREE.CylinderGeometry(0.16, 0.16, postH, 8),
                    new THREE.MeshStandardMaterial({ color: c[2], roughness: 0.6, metalness: 0.05 })
                );
                post.position.set(c[0], baseY + platH + postH / 2, c[1]);
                parent.add(post);
            });

            var ropeMat = new THREE.LineBasicMaterial({ color: 0xFFFFFF });
            [0.38, 0.78, 1.18].forEach(function (ry) {
                var y = baseY + platH + ry;
                var rPts = [
                    new THREE.Vector3(-rw / 2 + 0.15, y, -rd / 2 + 0.15),
                    new THREE.Vector3(rw / 2 - 0.15, y, -rd / 2 + 0.15),
                    new THREE.Vector3(rw / 2 - 0.15, y, rd / 2 - 0.15),
                    new THREE.Vector3(-rw / 2 + 0.15, y, rd / 2 - 0.15),
                    new THREE.Vector3(-rw / 2 + 0.15, y, -rd / 2 + 0.15)
                ];
                parent.add(new THREE.Line(new THREE.BufferGeometry().setFromPoints(rPts), ropeMat));
            });
        }

        function addFloor2Furniture(parent, w, d, baseY, type) {
            if (type === 'masa_tenisi') {
                var tableMat = new THREE.MeshStandardMaterial({ color: 0x2980B9, roughness: 0.6, metalness: 0.05 });
                for (var r = -1; r <= 1; r++) {
                    for (var c = -1; c <= 1; c += 2) {
                        var tMesh = new THREE.Mesh(new THREE.BoxGeometry(2.6, 0.45, 4.2), tableMat);
                        tMesh.position.set(c * 2.4, baseY + 0.25, r * 5.6);
                        addArchitecturalOutline(tMesh, 0xFFFFFF);
                        var net = new THREE.Mesh(new THREE.BoxGeometry(2.65, 0.18, 0.08), matGoalWhite);
                        net.position.set(0, 0.3, 0);
                        tMesh.add(net);
                        parent.add(tMesh);
                    }
                }
            } else if (type === 'fitness') {
                var rackMat = new THREE.MeshStandardMaterial({ color: 0x222629, roughness: 0.75, metalness: 0.15 });
                for (var i = -2; i <= 2; i++) {
                    var unit = new THREE.Mesh(new THREE.BoxGeometry(1.9, 1.1, 1.4), rackMat);
                    unit.position.set(-4.2, baseY + 0.55, i * 3.2);
                    addArchitecturalOutline(unit, 0xE8DCC4);
                    parent.add(unit);
                }
                var sprintStrip = new THREE.Mesh(
                    new THREE.BoxGeometry(3.2, 0.1, d * 0.82),
                    new THREE.MeshStandardMaterial({ color: 0x27AE60, roughness: 0.85, metalness: 0.02 })
                );
                sprintStrip.position.set(3.4, baseY + 0.06, 0);
                addArchitecturalOutline(sprintStrip, 0xFFFFFF);
                parent.add(sprintStrip);
            } else if (type === 'kafe') {
                var counter = new THREE.Mesh(
                    new THREE.BoxGeometry(w * 0.68, 0.85, 1.5),
                    new THREE.MeshStandardMaterial({ color: 0x8D5B34, roughness: 0.7, metalness: 0.05 })
                );
                counter.position.set(0, baseY + 0.45, -3.2);
                addArchitecturalOutline(counter, 0xF5EFE6);
                parent.add(counter);

                [-3.4, 0, 3.4].forEach(function (tx) {
                    var tbl = new THREE.Mesh(
                        new THREE.CylinderGeometry(0.95, 0.95, 0.55, 12),
                        new THREE.MeshStandardMaterial({ color: 0xF5EFE6, roughness: 0.65, metalness: 0.05 })
                    );
                    tbl.position.set(tx, baseY + 0.3, 2.2);
                    addArchitecturalOutline(tbl, 0x8D5B34);
                    parent.add(tbl);
                });
            } else if (type === 'idare') {
                var deskMat = new THREE.MeshStandardMaterial({ color: 0x8D6E63, roughness: 0.75, metalness: 0.05 });
                [-3.2, 3.2].forEach(function (dx) {
                    var desk = new THREE.Mesh(new THREE.BoxGeometry(3.4, 0.65, 1.6), deskMat);
                    desk.position.set(dx, baseY + 0.35, 0);
                    addArchitecturalOutline(desk, 0x4E342E);
                    parent.add(desk);
                });
            }
        }

        function addStadiumFloodlightPole(parent, x, z, aimX, aimZ) {
            var poleH = 11.5;
            var poleGroup = new THREE.Group();
            poleGroup.position.set(x, 0, z);

            var pole = new THREE.Mesh(new THREE.CylinderGeometry(0.14, 0.22, poleH, 8), matSandFrame);
            pole.position.y = poleH / 2;
            pole.castShadow = true;
            poleGroup.add(pole);

            var lampMat = new THREE.MeshBasicMaterial({ color: 0xE8DCC4 });
            var lampHead = new THREE.Mesh(new THREE.BoxGeometry(1.4, 0.45, 0.75), lampMat);
            lampHead.position.set(0, poleH, 0);
            lampHead.lookAt(aimX - x, 0, aimZ - z);
            poleGroup.add(lampHead);
            floodLampMeshes.push(lampHead);

            var beamMat = new THREE.MeshBasicMaterial({
                color: 0xFFFDF0,
                transparent: true,
                opacity: 0.0,
                depthWrite: false,
                side: THREE.DoubleSide
            });
            var beam = new THREE.Mesh(new THREE.ConeGeometry(5.5, 11.5, 12, 1, true), beamMat);
            beam.position.set((aimX - x) * 0.2, poleH * 0.5, (aimZ - z) * 0.2);
            poleGroup.add(beam);
            floodBeamMeshes.push(beam);

            var ptLight = new THREE.PointLight(0xFFF3D6, 0, 58);
            ptLight.position.set(x, poleH + 1.5, z);
            scene.add(ptLight);
            floodLights.push(ptLight);

            parent.add(poleGroup);
        }

        addStadiumFloodlightPole(groupOutdoor, -36.5, -21.5, -25, -14);
        addStadiumFloodlightPole(groupOutdoor, -13.5, -21.5, -25, -14);
        addStadiumFloodlightPole(groupOutdoor, -36.5, 10.5, -25, 3);
        addStadiumFloodlightPole(groupOutdoor, -2.5, -21.5, -8, -10);

        function addCourtMarkings(parentMesh, w, d, h, type) {
            var y = (h / 2) + 0.06;
            var pts = [];
            var hw = (w * 0.86) / 2;
            var hd = (d * 0.84) / 2;

            if (type === 'basketbol') {
                // Burnt Orange-Red painted key zones (#C85A17)
                var keyPaintMat = new THREE.MeshStandardMaterial({ color: 0xC85A17, roughness: 0.82, metalness: 0.05 });
                var keyL = new THREE.Mesh(new THREE.BoxGeometry(hw * 0.34, 0.04, hd * 0.92), keyPaintMat);
                keyL.position.set(-hw + (hw * 0.17), y - 0.02, 0);
                var keyR = new THREE.Mesh(new THREE.BoxGeometry(hw * 0.34, 0.04, hd * 0.92), keyPaintMat);
                keyR.position.set(hw - (hw * 0.17), y - 0.02, 0);
                parentMesh.add(keyL, keyR);
            } else if (type === 'tenis') {
                // Classic Deep Tournament Hard-Court Blue (#1E6091) inside green apron
                var blueCourt = new THREE.Mesh(
                    new THREE.BoxGeometry(w * 0.86, 0.05, d * 0.84),
                    new THREE.MeshStandardMaterial({ color: 0x1E6091, roughness: 0.85, metalness: 0.05 })
                );
                blueCourt.position.set(0, y - 0.03, 0);
                parentMesh.add(blueCourt);
            } else if (type === 'voleybol') {
                // Warm Terracotta/Sand Inner Court (#E59866) inside darker clay apron (#D97742)
                var innerVol = new THREE.Mesh(
                    new THREE.BoxGeometry(w * 0.84, 0.05, d * 0.82),
                    new THREE.MeshStandardMaterial({ color: 0xE59866, roughness: 0.85, metalness: 0.05 })
                );
                innerVol.position.set(0, y - 0.03, 0);
                parentMesh.add(innerVol);
            } else if (type === 'yuzme') {
                // Crisp White Tiled Pool Deck Border around Bright Turquoise Water (#00B4D8)
                var deckMat = new THREE.MeshStandardMaterial({ color: 0xF5EFE6, roughness: 0.78, metalness: 0.04 });
                var bN = new THREE.Mesh(new THREE.BoxGeometry(w, 0.08, 0.75), deckMat);
                bN.position.set(0, y - 0.01, -d / 2 + 0.375);
                var bS = bN.clone();
                bS.position.z = d / 2 - 0.375;
                var bW = new THREE.Mesh(new THREE.BoxGeometry(0.75, 0.08, d), deckMat);
                bW.position.set(-w / 2 + 0.375, y - 0.01, 0);
                var bE = bW.clone();
                bE.position.x = w / 2 - 0.375;
                parentMesh.add(bN, bS, bW, bE);
            }

            pts.push(new THREE.Vector3(-hw, y, -hd), new THREE.Vector3(hw, y, -hd));
            pts.push(new THREE.Vector3(hw, y, -hd), new THREE.Vector3(hw, y, hd));
            pts.push(new THREE.Vector3(hw, y, hd), new THREE.Vector3(-hw, y, hd));
            pts.push(new THREE.Vector3(-hw, y, hd), new THREE.Vector3(-hw, y, -hd));
            pts.push(new THREE.Vector3(0, y, -hd), new THREE.Vector3(0, y, hd));

            if (type === 'futbol' || type === 'basketbol') {
                var bw = hw * 0.34, bd = hd * 0.52;
                pts.push(new THREE.Vector3(-hw, y, -bd), new THREE.Vector3(-hw + bw, y, -bd));
                pts.push(new THREE.Vector3(-hw + bw, y, -bd), new THREE.Vector3(-hw + bw, y, bd));
                pts.push(new THREE.Vector3(-hw + bw, y, bd), new THREE.Vector3(-hw, y, bd));
                pts.push(new THREE.Vector3(hw, y, -bd), new THREE.Vector3(hw - bw, y, -bd));
                pts.push(new THREE.Vector3(hw - bw, y, -bd), new THREE.Vector3(hw - bw, y, bd));
                pts.push(new THREE.Vector3(hw - bw, y, bd), new THREE.Vector3(hw, y, bd));

                var cr = Math.min(hw, hd) * 0.28;
                for (var s = 0; s < 16; s++) {
                    var a1 = (s / 16) * Math.PI * 2;
                    var a2 = ((s + 1) / 16) * Math.PI * 2;
                    pts.push(
                        new THREE.Vector3(Math.cos(a1) * cr, y, Math.sin(a1) * cr),
                        new THREE.Vector3(Math.cos(a2) * cr, y, Math.sin(a2) * cr)
                    );
                }
            } else if (type === 'tenis' || type === 'voleybol') {
                var sw = hw * 0.55;
                pts.push(new THREE.Vector3(-sw, y, -hd), new THREE.Vector3(-sw, y, hd));
                pts.push(new THREE.Vector3(sw, y, -hd), new THREE.Vector3(sw, y, hd));
                pts.push(new THREE.Vector3(-sw, y, 0), new THREE.Vector3(sw, y, 0));
            } else if (type === 'yuzme') {
                for (var l = -3; l <= 3; l++) {
                    if (l === 0) continue;
                    var lz = (hd / 4) * l;
                    pts.push(new THREE.Vector3(-hw * 0.92, y, lz), new THREE.Vector3(hw * 0.92, y, lz));
                }
            } else if (type === 'otopark') {
                for (var p = -6; p <= 6; p++) {
                    var px = (hw / 7) * p;
                    pts.push(new THREE.Vector3(px, y, -hd), new THREE.Vector3(px, y, -hd * 0.22));
                    pts.push(new THREE.Vector3(px, y, hd * 0.22), new THREE.Vector3(px, y, hd));
                }
                var carSlots = [
                    [-11.2, -hd * 0.6, 0xF5EFE6],
                    [-6.8, -hd * 0.6, 0x2980B9],
                    [-2.4, -hd * 0.6, 0xE74C3C],
                    [4.2, -hd * 0.6, 0xF39C12],
                    [10.8, -hd * 0.6, 0xBDC3C7],
                    [-9.0, hd * 0.6, 0xECF0F1],
                    [-0.2, hd * 0.6, 0x27AE60],
                    [6.4, hd * 0.6, 0x5D6D7E]
                ];
                carSlots.forEach(function (car) {
                    var cg = new THREE.Group();
                    cg.position.set(car[0], y, car[1]);
                    var body = new THREE.Mesh(
                        new THREE.BoxGeometry(1.45, 0.55, 2.75),
                        new THREE.MeshStandardMaterial({ color: car[2], roughness: 0.45, metalness: 0.15 })
                    );
                    body.position.y = 0.32;
                    var cabin = new THREE.Mesh(
                        new THREE.BoxGeometry(1.18, 0.42, 1.45),
                        new THREE.MeshStandardMaterial({ color: 0x1E272E, roughness: 0.3 })
                    );
                    cabin.position.set(0, 0.72, -0.1);
                    cg.add(body, cabin);
                    parentMesh.add(cg);
                });
                [-10, -5, 0, 5, 10].forEach(function (ex) {
                    var ev = new THREE.Mesh(new THREE.BoxGeometry(0.4, 0.85, 0.4), new THREE.MeshStandardMaterial({ color: 0x2ECC71, roughness: 0.6 }));
                    ev.position.set(ex, y + 0.42, -hd - 0.35);
                    parentMesh.add(ev);
                });
            }

            parentMesh.add(new THREE.LineSegments(new THREE.BufferGeometry().setFromPoints(pts), matWhiteLine));
        }

        /* ==================================================================
           5. NEUTRAL ARCHITECTURAL BUILDING ENVELOPE (ZERO GREEN WASH)
           ================================================================== */
        var floor2FadeMaterials = [];
        var roofFadeMaterials = [];

        function buildFloorEnvelope(targetGroup, baseY, floorHeight, trackArray, includeInteriorGlass) {
            var bw = 36.8, bd = 44.8, cx = 22.5, cz = 0;

            var glassMat = new THREE.MeshStandardMaterial({
                color: 0xFFFFFF,
                roughness: 0.15,
                metalness: 0.1,
                transparent: true,
                opacity: 0.14,
                side: THREE.DoubleSide,
                depthWrite: false
            });
            if (trackArray) trackArray.push({ mat: glassMat, baseOpacity: 0.14 });

            var wallNorth = new THREE.Mesh(new THREE.PlaneGeometry(bw, floorHeight), glassMat);
            wallNorth.position.set(cx, baseY + floorHeight / 2, cz - bd / 2);
            var wallSouth = new THREE.Mesh(new THREE.PlaneGeometry(bw, floorHeight), glassMat);
            wallSouth.position.set(cx, baseY + floorHeight / 2, cz + bd / 2);
            var wallWest = new THREE.Mesh(new THREE.PlaneGeometry(bd, floorHeight), glassMat);
            wallWest.rotation.y = Math.PI / 2;
            wallWest.position.set(cx - bw / 2, baseY + floorHeight / 2, cz);
            var wallEast = new THREE.Mesh(new THREE.PlaneGeometry(bd, floorHeight), glassMat);
            wallEast.rotation.y = Math.PI / 2;
            wallEast.position.set(cx + bw / 2, baseY + floorHeight / 2, cz);
            targetGroup.add(wallNorth, wallSouth, wallWest, wallEast);

            var colMat = new THREE.MeshStandardMaterial({ color: 0xE8DCC4, roughness: 0.78, metalness: 0.05, transparent: true, opacity: 0.92 });
            if (trackArray) trackArray.push({ mat: colMat, baseOpacity: 0.92 });

            var colGeo = new THREE.BoxGeometry(0.65, floorHeight, 0.65);
            [
                [cx - bw / 2, cz - bd / 2], [cx, cz - bd / 2], [cx + bw / 2, cz - bd / 2],
                [cx - bw / 2, cz], [cx + bw / 2, cz],
                [cx - bw / 2, cz + bd / 2], [cx, cz + bd / 2], [cx + bw / 2, cz + bd / 2]
            ].forEach(function (cp) {
                var col = new THREE.Mesh(colGeo, colMat);
                col.position.set(cp[0], baseY + floorHeight / 2, cp[1]);
                col.castShadow = true;
                targetGroup.add(col);
            });

            // Subtle neutral warm sand rim strip in Day Mode (turns Violet in Night Mode)
            var ledMat = new THREE.MeshBasicMaterial({ color: 0xE8DCC4, transparent: true, opacity: 0.75 });
            if (trackArray) trackArray.push({ mat: ledMat, baseOpacity: 0.75 });
            violetLedStrips.push(ledMat);

            var rimN = new THREE.Mesh(new THREE.BoxGeometry(bw + 0.4, 0.2, 0.2), ledMat);
            rimN.position.set(cx, baseY + floorHeight, cz - bd / 2);
            var rimS = new THREE.Mesh(new THREE.BoxGeometry(bw + 0.4, 0.2, 0.2), ledMat);
            rimS.position.set(cx, baseY + floorHeight, cz + bd / 2);
            var rimW = new THREE.Mesh(new THREE.BoxGeometry(0.2, 0.2, bd + 0.4), ledMat);
            rimW.position.set(cx - bw / 2, baseY + floorHeight, cz);
            var rimE = new THREE.Mesh(new THREE.BoxGeometry(0.2, 0.2, bd + 0.4), ledMat);
            rimE.position.set(cx + bw / 2, baseY + floorHeight, cz);
            targetGroup.add(rimN, rimS, rimW, rimE);

            if (includeInteriorGlass) {
                var divider = new THREE.Mesh(new THREE.BoxGeometry(0.2, 2.2, bd * 0.92), glassMat);
                divider.position.set(22.2, baseY + 1.1, cz);
                targetGroup.add(divider);
            }
        }

        // Neutral Dark Architectural Slate Slabs (Zero Green Cast)
        var floor1Slab = new THREE.Mesh(
            new THREE.BoxGeometry(36.8, 0.45, 44.8),
            new THREE.MeshStandardMaterial({ color: 0x262B2F, roughness: 0.88, metalness: 0.05 })
        );
        floor1Slab.position.set(22.5, 0.22, 0);
        floor1Slab.receiveShadow = true;
        addArchitecturalOutline(floor1Slab, 0xE8DCC4);
        groupFloor1.add(floor1Slab);
        buildFloorEnvelope(groupFloor1, 0.45, 6.4, null, true);

        var floor2SlabMat = new THREE.MeshStandardMaterial({ color: 0x2B3036, roughness: 0.85, metalness: 0.05, transparent: true, opacity: 0.96 });
        floor2FadeMaterials.push({ mat: floor2SlabMat, baseOpacity: 0.96 });

        var floor2Slab = new THREE.Mesh(new THREE.BoxGeometry(36.8, 0.5, 44.8), floor2SlabMat);
        floor2Slab.position.set(22.5, 7.1, 0);
        floor2Slab.receiveShadow = true;
        addArchitecturalOutline(floor2Slab, 0xE8DCC4);
        groupFloor2.add(floor2Slab);
        buildFloorEnvelope(groupFloor2, 7.35, 6.1, floor2FadeMaterials, false);

        // Ultra-Clean Neutral Translucent Roof Canopy (Does NOT wash out Floor 2 rooms)
        var roofMainMat = new THREE.MeshStandardMaterial({ color: 0xFFFFFF, roughness: 0.2, metalness: 0.05, transparent: true, opacity: 0.1, depthWrite: false });
        roofFadeMaterials.push({ mat: roofMainMat, baseOpacity: 0.1 });

        var roofCanopy = new THREE.Mesh(new THREE.BoxGeometry(38.4, 0.45, 46.4), roofMainMat);
        roofCanopy.position.set(22.5, 13.7, 0);
        addArchitecturalOutline(roofCanopy, 0xE8DCC4);
        groupRoof.add(roofCanopy);

        /* ==================================================================
           6. PROCEDURAL COURT ZONES (EXACT TRUE-TO-HEX SPORT PALETTE)
           ================================================================== */
        var zoneSpecs = [
            // OUTDOOR AREA
            { code: 'acik_futbol', shortTitle: 'Açık Futbol Sahası (Pro Hibrit Çim)', matchSlug: 'acik-futbol-sahasi', matchKeyword: 'açık futbol', konum_tipi: 'acik', spor_dali: 'futbol', x: -25, y: 0.45, z: -14, w: 21, h: 0.8, d: 13.5, color: 0x27AE60, stripedTurf: true, fence: true, group: groupOutdoor },
            { code: 'acik_tenis', shortTitle: 'Açık Tenis Kortu (Grand Slam Akrilik)', matchSlug: 'acik-tenis-kortu', matchKeyword: 'açık tenis', konum_tipi: 'acik', spor_dali: 'tenis', x: -8, y: 0.45, z: -16, w: 9.5, h: 0.8, d: 9.5, color: 0x1E4D33, fence: true, group: groupOutdoor },
            { code: 'acik_voleybol', shortTitle: 'Açık Voleybol Sahası (Olimpik Sentetik & Kum)', matchSlug: 'acik-voleybol-sahasi', matchKeyword: 'açık voleybol', konum_tipi: 'acik', spor_dali: 'voleybol', x: -8, y: 0.45, z: -3.5, w: 9.5, h: 0.8, d: 9.5, color: 0xD97742, fence: true, group: groupOutdoor },
            { code: 'acik_yuzme', shortTitle: 'Açık Olimpik Yüzme Havuzu (Isıtmalı 50m)', matchSlug: 'acik-olimpik-yuzme-havuzu', matchKeyword: 'açık olimpik yüzme', konum_tipi: 'acik', spor_dali: 'yuzme', x: -25, y: 0.45, z: 3.5, w: 21, h: 0.8, d: 11.5, color: 0x00B4D8, isWater: true, group: groupOutdoor },
            { code: 'acik_otopark', shortTitle: 'Otopark (250 Araç & EV)', konum_tipi: 'acik', spor_dali: 'otopark', isService: true, serviceDesc: '250 araç kapasiteli plaka tanımalı akıllı açık otopark ve 12 adet yüksek hızlı elektrikli araç şarj ünitesi.', x: -19, y: 0.35, z: 18.5, w: 33, h: 0.6, d: 9.5, color: 0x2D3436, group: groupOutdoor },

            // FLOOR 1 (KAPALI SALONLAR)
            { code: 'kat1_futbol', shortTitle: 'Kapalı Futbol Sahası (1. Kat İklimlendirmeli Arena)', matchSlug: 'kapali-futbol-sahasi', matchKeyword: 'kapalı futbol', konum_tipi: 'kat_1', spor_dali: 'futbol', indexInBranch: 0, x: 13.5, y: 0.95, z: -14.5, w: 14.5, h: 1.0, d: 11.5, color: 0x27AE60, stripedTurf: true, group: groupFloor1 },
            { code: 'kat1_basket_a', shortTitle: 'Kapalı Basketbol Sahası A (FIBA Ana Parke)', matchSlug: 'kapali-basketbol-sahasi-a', matchKeyword: 'basketbol sahası a', konum_tipi: 'kat_1', spor_dali: 'basketbol', indexInBranch: 0, x: 31.5, y: 0.95, z: -15.5, w: 13, h: 1.0, d: 9.5, color: 0xD4A373, group: groupFloor1 },
            { code: 'kat1_basket_b', shortTitle: 'Kapalı Basketbol Sahası B (Performans & 3x3 Parkesi)', matchSlug: 'kapali-basketbol-sahasi-b', matchKeyword: 'basketbol sahası b', konum_tipi: 'kat_1', spor_dali: 'basketbol', indexInBranch: 1, x: 31.5, y: 0.95, z: -3.0, w: 13, h: 1.0, d: 9.5, color: 0xD4A373, group: groupFloor1 },
            { code: 'kat1_tenis', shortTitle: 'Kapalı Tenis Kortu (1. Kat Akustik Kort)', matchSlug: 'kapali-tenis-kortu', matchKeyword: 'kapalı tenis', konum_tipi: 'kat_1', spor_dali: 'tenis', indexInBranch: 0, x: 13.5, y: 0.95, z: -0.5, w: 14.5, h: 1.0, d: 9.5, color: 0x1E4D33, group: groupFloor1 },
            { code: 'kat1_boks', shortTitle: 'Profesyonel Boks Ringi & Dövüş Sanatları Stüdyosu', matchSlug: 'profesyonel-boks-ringi', matchKeyword: 'boks ringi', konum_tipi: 'kat_1', spor_dali: 'boks', indexInBranch: 0, x: 12, y: 0.95, z: 14, w: 10.5, h: 1.0, d: 10.5, color: 0x2C3E50, group: groupFloor1 },
            { code: 'kat1_yuzme', shortTitle: 'Kapalı Yarı Olimpik Yüzme Havuzu (1. Kat Termal Konfor)', matchSlug: 'kapali-yari-olimpik-yuzme-havuzu', matchKeyword: 'kapalı yarı olimpik', konum_tipi: 'kat_1', spor_dali: 'yuzme', indexInBranch: 0, x: 29, y: 0.95, z: 14, w: 17, h: 1.0, d: 10.5, color: 0x00B4D8, isWater: true, group: groupFloor1 },

            // FLOOR 2 (FITNESS & KULÜP — CLEAN NEUTRAL/WOOD/RUBBER FLOORS)
            { code: 'kat2_fitness', shortTitle: 'Panoramik Fitness & Gym Salonu (2. Kat VIP Performans)', matchSlug: 'panoramik-fitness-gym-salonu', matchKeyword: 'panoramik fitness', konum_tipi: 'kat_2', spor_dali: 'fitness', indexInBranch: 0, x: 14.5, y: 7.85, z: -8.5, w: 16.5, h: 1.0, d: 19.5, color: 0x383E42, group: groupFloor2 },
            { code: 'kat2_masatenisi', shortTitle: 'Turnuva Masa Tenisi Alanı (2. Kat Kulüp Salonu)', matchSlug: 'turnuva-masa-tenisi-alani', matchKeyword: 'masa tenisi', konum_tipi: 'kat_2', spor_dali: 'masa_tenisi', indexInBranch: 0, x: 31.5, y: 7.85, z: -8.5, w: 12, h: 1.0, d: 19.5, color: 0x4A5568, group: groupFloor2 },
            { code: 'kat2_idare', shortTitle: '2. Kat Yönetim / İdare', konum_tipi: 'kat_2', spor_dali: 'idare', isService: true, serviceDesc: 'Kulüp yönetim merkezi, sporcu performans ölçüm laboratuvarı (InBody 970) ve üyelik ilişkileri ofisi.', x: 13.5, y: 7.85, z: 13, w: 14.5, h: 1.0, d: 11.5, color: 0xE8DCC4, group: groupFloor2 },
            { code: 'kat2_kafe', shortTitle: '2. Kat Legendary Kafe', konum_tipi: 'kat_2', spor_dali: 'kafe', isService: true, serviceDesc: 'Panoramik açık kampüs manzaralı sporcu vitamin barı, protein shake istasyonu ve sağlıklı makro mutfağı.', x: 30, y: 7.85, z: 13, w: 15, h: 1.0, d: 11.5, color: 0xB88655, group: groupFloor2 }
        ];

        function matchWordPressCourt(spec) {
            if (spec.isService) {
                return {
                    id: 0,
                    title: spec.shortTitle,
                    konum_tipi: spec.konum_tipi,
                    konum_label: spec.konum_tipi === 'acik' ? 'Açık Alan Kampüsü' : 'Ana Bina — 2. Kat (Fitness & Kulüp)',
                    spor_dali: spec.spor_dali,
                    spor_label: 'Tesis Olanağı',
                    saatlik_ucret: 0,
                    kapasite: 'Tüm Üyelere Açık',
                    zemin_tipi: 'VIP Mimari Alan',
                    ozellikler: [spec.serviceDesc],
                    isService: true
                };
            }

            // 1. Primary: Exact server-resolved DB court mapping by zone code (`lsMapData.zoneCourts`).
            if (mapData.zoneCourts && mapData.zoneCourts[spec.code] && Number(mapData.zoneCourts[spec.code].id) > 0) {
                return mapData.zoneCourts[spec.code];
            }

            var allCourts = mapData.courts || [];
            var candidates = allCourts.filter(function (c) {
                return c.konum_tipi === spec.konum_tipi && c.spor_dali === spec.spor_dali;
            });

            // 2. Secondary: Match exact title, slug, or canonical keyword within same floor + sport.
            if (candidates.length > 0) {
                var targetTitle = String(spec.shortTitle || '').toLocaleLowerCase('tr-TR');
                var targetSlug = String(spec.matchSlug || '').toLowerCase();
                var targetKw = String(spec.matchKeyword || '').toLocaleLowerCase('tr-TR');

                var exact = candidates.find(function (c) {
                    var ct = String(c.title || '').toLocaleLowerCase('tr-TR');
                    var cs = String(c.slug || '').toLowerCase();
                    return ct === targetTitle || (targetSlug && cs.indexOf(targetSlug) !== -1) || (targetKw && ct.indexOf(targetKw) !== -1);
                });
                if (exact) {
                    return exact;
                }

                var idx = spec.indexInBranch || 0;
                return candidates[Math.min(idx, candidates.length - 1)];
            }

            return {
                id: 0,
                title: spec.shortTitle,
                konum_tipi: spec.konum_tipi,
                konum_label: spec.konum_tipi === 'acik' ? 'Açık Alan Kampüsü' : (spec.konum_tipi === 'kat_1' ? 'Ana Bina — 1. Kat' : 'Ana Bina — 2. Kat'),
                spor_dali: spec.spor_dali,
                spor_label: spec.spor_dali.toUpperCase(),
                saatlik_ucret: 1400,
                kapasite: 'Olimpik Standart',
                zemin_tipi: 'Profesyonel Zemin',
                ozellikler: ['7/24 Online Rezervasyon']
            };
        }

        // Single Lightweight Hover Tooltip (Hidden by default; ZERO permanent pins!)
        var labelsContainer = document.getElementById('ls-3d-labels-container');
        var hoverTooltip = null;
        var tooltipNameEl = null;
        var tooltipPriceEl = null;
        if (labelsContainer) {
            labelsContainer.innerHTML =
                '<div id="ls-map3d-hover-tooltip" class="ls-map3d-tooltip" aria-hidden="true">' +
                '<span class="ls-map3d-tooltip__name"></span>' +
                '<span class="ls-map3d-tooltip__price"></span>' +
                '</div>';
            hoverTooltip = document.getElementById('ls-map3d-hover-tooltip');
            tooltipNameEl = hoverTooltip.querySelector('.ls-map3d-tooltip__name');
            tooltipPriceEl = hoverTooltip.querySelector('.ls-map3d-tooltip__price');
        }

        var interactiveMeshes = [];

        zoneSpecs.forEach(function (spec) {
            var wpCourt = matchWordPressCourt(spec);
            var isFloor2 = (spec.konum_tipi === 'kat_2');

            var matOptions = {
                color: spec.stripedTurf ? 0xFFFFFF : spec.color,
                map: spec.stripedTurf ? footballTurfTexture : null,
                roughness: spec.isWater ? 0.25 : 0.85,
                metalness: 0.05,
                emissive: 0x000000,
                emissiveIntensity: 0,
                transparent: isFloor2 || Boolean(spec.isWater),
                opacity: spec.isWater ? 0.88 : 1
            };

            var mat = new THREE.MeshStandardMaterial(matOptions);
            if (isFloor2) {
                floor2FadeMaterials.push({ mat: mat, baseOpacity: 1 });
            }

            var mesh = new THREE.Mesh(new THREE.BoxGeometry(spec.w, spec.h, spec.d), mat);
            mesh.position.set(spec.x, spec.y, spec.z);
            mesh.castShadow = true;
            mesh.receiveShadow = true;

            addArchitecturalOutline(mesh, spec.isService ? 0xCCCCCC : 0xFFFFFF);
            addCourtMarkings(mesh, spec.w, spec.d, spec.h, spec.spor_dali);

            // #8B5CF6 Hover/Selection Glowing Border Trim (invisible until hovered/selected)
            var hoverTrimMat = new THREE.MeshBasicMaterial({
                color: 0x8B5CF6,
                transparent: true,
                opacity: 0
            });
            var hoverTrim = new THREE.Mesh(new THREE.BoxGeometry(spec.w + 0.5, 0.24, spec.d + 0.5), hoverTrimMat);
            hoverTrim.position.y = -spec.h / 2 + 0.14;
            mesh.add(hoverTrim);

            var surfaceY = spec.h / 2;
            if (spec.fence) {
                addPerimeterFence(mesh, spec.w, spec.d, surfaceY, spec.spor_dali === 'futbol' ? 3.0 : 2.3);
            }
            if (spec.spor_dali === 'futbol') addFootballGoals(mesh, spec.w, surfaceY);
            else if (spec.spor_dali === 'tenis') addCenterNet(mesh, spec.d, surfaceY, 0.95);
            else if (spec.spor_dali === 'voleybol') addCenterNet(mesh, spec.d, surfaceY, 1.55);
            else if (spec.spor_dali === 'basketbol') addBasketballHoops(mesh, spec.w, surfaceY);
            else if (spec.spor_dali === 'boks') addBoxingRingStructure(mesh, spec.w, spec.d, surfaceY);
            else if (spec.spor_dali === 'masa_tenisi' || spec.spor_dali === 'fitness' || spec.spor_dali === 'kafe' || spec.spor_dali === 'idare') {
                addFloor2Furniture(mesh, spec.w, spec.d, surfaceY, spec.spor_dali);
            }

            mesh.userData = {
                spec: spec,
                court: wpCourt,
                baseY: spec.y,
                hoverTrimMat: hoverTrimMat
            };

            spec.group.add(mesh);
            interactiveMeshes.push(mesh);
        });

        /* ==================================================================
           7. FLOOR SWITCHING, CAMERA PRESETS & HOVER/SELECT STATE
           ================================================================== */
        var activeViewMode = '2d';
        var floor2YGoal = 0;
        var roofYGoal = 0;
        var floor2AlphaGoal = 1;
        var roofAlphaGoal = 1;
        var floor2AlphaCur = 1;
        var roofAlphaCur = 1;
        var hoveredMesh = null;
        var selectedMesh = null;

        function hideHoverTooltip() {
            if (hoverTooltip) {
                hoverTooltip.classList.remove('is-visible');
            }
        }

        function setFloorView(mode) {
            activeViewMode = mode;
            hideHoverTooltip();

            document.querySelectorAll('[data-map3d-view]').forEach(function (btn) {
                var isMatch = btn.getAttribute('data-map3d-view') === mode;
                btn.classList.toggle('is-active', isMatch);
                btn.setAttribute('aria-pressed', isMatch ? 'true' : 'false');
            });

            if (mode === '2d') {
                camTargetGoal.set(0, 0, 0);
                orbitThetaGoal = 0;
                orbitPhiGoal = 0.14;
                orbitRadiusGoal = 98;
                floor2YGoal = 0;
                roofYGoal = 0;
                floor2AlphaGoal = 1;
                roofAlphaGoal = 1;
            } else if (mode === 'acik') {
                camTargetGoal.set(-20, 0.5, 2);
                orbitThetaGoal = -0.15;
                orbitPhiGoal = 0.72;
                orbitRadiusGoal = 58;
                floor2YGoal = 0;
                roofYGoal = 0;
                floor2AlphaGoal = 1;
                roofAlphaGoal = 1;
            } else if (mode === 'kat_1') {
                camTargetGoal.set(22, 1.2, 0);
                orbitThetaGoal = 0.12;
                orbitPhiGoal = 0.74;
                orbitRadiusGoal = 60;
                floor2YGoal = 34;
                roofYGoal = 44;
                floor2AlphaGoal = 0;
                roofAlphaGoal = 0;
            } else if (mode === 'kat_2') {
                camTargetGoal.set(22, 7.8, 0);
                orbitThetaGoal = 0.12;
                orbitPhiGoal = 0.74;
                orbitRadiusGoal = 60;
                floor2YGoal = 0;
                roofYGoal = 36;
                floor2AlphaGoal = 1;
                roofAlphaGoal = 0;
            }
        }

        function focusAndSelectMesh(mesh) {
            if (!mesh) return;
            selectedMesh = mesh;
            hideHoverTooltip();

            var spec = mesh.userData.spec;
            if (spec.konum_tipi === 'kat_1') {
                activeViewMode = 'kat_1';
                floor2YGoal = 34;
                roofYGoal = 44;
                floor2AlphaGoal = 0;
                roofAlphaGoal = 0;
            } else if (spec.konum_tipi === 'kat_2') {
                activeViewMode = 'kat_2';
                floor2YGoal = 0;
                roofYGoal = 36;
                floor2AlphaGoal = 1;
                roofAlphaGoal = 0;
            } else {
                activeViewMode = 'acik';
                floor2YGoal = 0;
                roofYGoal = 0;
                floor2AlphaGoal = 1;
                roofAlphaGoal = 1;
            }

            document.querySelectorAll('[data-map3d-view]').forEach(function (b) {
                b.classList.toggle('is-active', b.getAttribute('data-map3d-view') === activeViewMode);
            });

            var worldPos = new THREE.Vector3();
            mesh.getWorldPosition(worldPos);
            camTargetGoal.set(worldPos.x + 3.5, worldPos.y, worldPos.z);
            orbitThetaGoal = -0.22;
            orbitPhiGoal = 0.82;
            orbitRadiusGoal = 38;

            openSideDrawer(mesh.userData.court, spec);
        }

        /* ==================================================================
           8. ORBIT, ZOOM, HOVER TOOLTIP & DRAWER ISOLATION
           ================================================================== */
        var drawer = document.getElementById('ls-map3d-drawer');
        var drawerClose = document.getElementById('ls-map3d-drawer-close');
        var drawerPhoto = document.getElementById('ls-drawer-photo');
        var drawerTitle = document.getElementById('ls-drawer-title');
        var drawerKonum = document.getElementById('ls-drawer-konum');
        var drawerPrice = document.getElementById('ls-drawer-price');
        var drawerCap = document.getElementById('ls-drawer-capacity');
        var drawerTrainers = document.getElementById('ls-drawer-trainers');
        var drawerDateInput = document.getElementById('ls-drawer-date');
        var drawerSlotsGrid = document.getElementById('ls-drawer-slots');
        var drawerBookBtn = document.getElementById('ls-drawer-book-btn');
        var drawerStudioBtn = document.getElementById('ls-drawer-studio-btn');
        var drawerBookingWrap = document.getElementById('ls-drawer-booking-section');
        var drawerServiceNotice = document.getElementById('ls-drawer-service-notice');

        if (drawer) {
            ['wheel', 'touchstart', 'touchmove', 'pointerdown', 'pointermove', 'mousedown'].forEach(function (evtName) {
                drawer.addEventListener(evtName, function (e) {
                    e.stopPropagation();
                }, { passive: true });
            });
            drawer.addEventListener('pointerenter', function () {
                hoveredMesh = null;
                hideHoverTooltip();
            });
        }

        var raycaster = new THREE.Raycaster();
        var pointer = new THREE.Vector2();
        var isDragging = false;
        var dragStart = { x: 0, y: 0 };
        var movedDistance = 0;

        function getVisibleInteractiveTargets() {
            return interactiveMeshes.filter(function (m) {
                var kt = m.userData.spec.konum_tipi;
                if (activeViewMode === 'kat_1' && kt === 'kat_2') return false;
                if ((activeViewMode === 'kat_2' || activeViewMode === '2d') && kt === 'kat_1') return false;
                return true;
            });
        }

        mount.addEventListener('pointerdown', function (e) {
            if (drawer && drawer.contains(e.target)) return;
            isDragging = true;
            movedDistance = 0;
            dragStart.x = e.clientX;
            dragStart.y = e.clientY;
            hideHoverTooltip();
        });

        mount.addEventListener('pointerleave', function () {
            hoveredMesh = null;
            hideHoverTooltip();
        });

        mount.addEventListener('wheel', function (e) {
            if (drawer && drawer.contains(e.target)) return;
            e.preventDefault();
            orbitRadiusGoal = Math.max(24, Math.min(130, orbitRadiusGoal + e.deltaY * 0.055));
        }, { passive: false });

        window.addEventListener('pointermove', function (e) {
            if (drawer && drawer.contains(e.target)) {
                hoveredMesh = null;
                hideHoverTooltip();
                return;
            }

            if (isDragging) {
                var dx = e.clientX - dragStart.x;
                var dy = e.clientY - dragStart.y;
                movedDistance += Math.abs(dx) + Math.abs(dy);
                dragStart.x = e.clientX;
                dragStart.y = e.clientY;

                orbitThetaGoal -= dx * 0.0075;
                orbitPhiGoal = Math.max(0.08, Math.min(1.32, orbitPhiGoal - dy * 0.0065));
                return;
            }

            var rect = renderer.domElement.getBoundingClientRect();
            if (e.clientX >= rect.left && e.clientX <= rect.right && e.clientY >= rect.top && e.clientY <= rect.bottom) {
                pointer.x = ((e.clientX - rect.left) / rect.width) * 2 - 1;
                pointer.y = -((e.clientY - rect.top) / rect.height) * 2 + 1;
                raycaster.setFromCamera(pointer, camera);
                var hits = raycaster.intersectObjects(getVisibleInteractiveTargets(), false);
                hoveredMesh = hits.length > 0 ? hits[0].object : null;
                mount.style.cursor = hoveredMesh ? 'pointer' : 'grab';

                if (hoveredMesh && hoverTooltip) {
                    var court = hoveredMesh.userData.court;
                    var spec = hoveredMesh.userData.spec;
                    if (tooltipNameEl) tooltipNameEl.textContent = (court && court.title) ? court.title : spec.shortTitle;
                    if (tooltipPriceEl) {
                        tooltipPriceEl.textContent = (court && !court.isService && Number(court.saatlik_ucret))
                            ? (Number(court.saatlik_ucret).toLocaleString('tr-TR') + ' ₺ / Saat • Tıkla & İncele')
                            : 'Tesis Olanağı • Detay için tıkla';
                    }
                    var localX = e.clientX - rect.left + 14;
                    var localY = e.clientY - rect.top - 16;
                    var clampedX = Math.min(rect.width - 230, Math.max(12, localX));
                    var clampedY = Math.min(rect.height - 64, Math.max(12, localY));
                    hoverTooltip.style.transform = 'translate3d(' + Math.round(clampedX) + 'px, ' + Math.round(clampedY) + 'px, 0)';
                    hoverTooltip.classList.add('is-visible');
                } else {
                    hideHoverTooltip();
                }
            } else {
                hoveredMesh = null;
                hideHoverTooltip();
            }
        });

        window.addEventListener('pointerup', function (e) {
            if (!isDragging) return;
            isDragging = false;
            if (drawer && drawer.contains(e.target)) return;

            if (movedDistance < 8) {
                var rect = renderer.domElement.getBoundingClientRect();
                if (e.clientX < rect.left || e.clientX > rect.right || e.clientY < rect.top || e.clientY > rect.bottom) {
                    return;
                }
                pointer.x = ((e.clientX - rect.left) / rect.width) * 2 - 1;
                pointer.y = -((e.clientY - rect.top) / rect.height) * 2 + 1;

                raycaster.setFromCamera(pointer, camera);
                var intersects = raycaster.intersectObjects(getVisibleInteractiveTargets(), false);
                if (intersects.length > 0) {
                    focusAndSelectMesh(intersects[0].object);
                }
            }
        });

        /* ==================================================================
           9. TOOLBAR CONTROLS & DAY/NIGHT MODE TOGGLE
           ================================================================== */
        document.querySelectorAll('[data-map3d-view]').forEach(function (btn) {
            btn.addEventListener('click', function (ev) {
                ev.preventDefault();
                var view = btn.getAttribute('data-map3d-view');
                setFloorView(view);
                if (view === '2d') {
                    closeSideDrawer();
                }
            });
        });

        var dayNightBtn = document.getElementById('ls-map3d-daynight-toggle');
        if (dayNightBtn) {
            dayNightBtn.addEventListener('click', function (ev) {
                ev.preventDefault();
                isNightMode = !isNightMode;
                dayNightBtn.setAttribute('aria-pressed', isNightMode ? 'true' : 'false');
                dayNightBtn.classList.toggle('is-active', isNightMode);
                var labelSpan = dayNightBtn.querySelector('.js-daynight-label');
                if (labelSpan) {
                    labelSpan.textContent = isNightMode ? 'Gece Modu (Projektör Açık)' : 'Gündüz / Gece Modu';
                }

                scene.background = null;
                renderer.setClearColor(0x000000, 0);

                if (isNightMode) {
                    ambientLight.intensity = 0.28;
                    hemiLight.intensity = 0.18;
                    dirLight.intensity = 0.22;
                    violetRimLight.intensity = 1.65;
                    floodLights.forEach(function (fl) { fl.intensity = 1.55; });
                    floodLampMeshes.forEach(function (lm) { lm.material.color.setHex(0xFFFFFF); });
                    floodBeamMeshes.forEach(function (bm) { bm.material.opacity = 0.14; });
                    violetLedStrips.forEach(function (st) { st.color.setHex(0x8B5CF6); });
                } else {
                    ambientLight.intensity = 0.75;
                    hemiLight.intensity = 0.35;
                    dirLight.intensity = 0.85;
                    violetRimLight.intensity = 0;
                    floodLights.forEach(function (fl) { fl.intensity = 0; });
                    floodLampMeshes.forEach(function (lm) { lm.material.color.setHex(0xE8DCC4); });
                    floodBeamMeshes.forEach(function (bm) { bm.material.opacity = 0.0; });
                    violetLedStrips.forEach(function (st) { st.color.setHex(0xE8DCC4); });
                }
            });
        }

        /* ==================================================================
           10. LIVE GLASSMORPHISM DRAWER & DEDICATED 3D STUDIO LAUNCHER
           ================================================================== */
        var activeCourtData = null;
        var activeTrainerId = 0;
        var activeSelectedSlot = '19:00 - 20:00';

        function closeSideDrawer() {
            if (drawer) drawer.classList.remove('is-open');
            document.body.classList.remove('ls-map3d-drawer-open');
            selectedMesh = null;
        }

        if (drawerClose) {
            drawerClose.addEventListener('click', function (ev) {
                ev.preventDefault();
                ev.stopPropagation();
                closeSideDrawer();
            });
        }

        if (drawerStudioBtn) {
            drawerStudioBtn.addEventListener('click', function (ev) {
                ev.preventDefault();
                ev.stopPropagation();
                if (activeCourtData && typeof window.lsOpenCourtStudio === 'function') {
                    window.lsOpenCourtStudio(activeCourtData);
                }
            });
        }

        function openSideDrawer(court, spec) {
            if (!drawer || !court) return;
            activeCourtData = court;

            if (drawerPhoto) {
                var amenities = mapData.amenityImages || {};
                var resolvedImg = court.image || '';
                if (!resolvedImg) {
                    if (court.spor_dali === 'otopark' && amenities.otopark) resolvedImg = amenities.otopark;
                    else if (court.spor_dali === 'kafe' && amenities.kafe) resolvedImg = amenities.kafe;
                    else if (amenities.hero) resolvedImg = amenities.hero;
                }
                if (resolvedImg) {
                    drawerPhoto.src = resolvedImg;
                    drawerPhoto.alt = court.title || 'Spor alanı görseli';
                }
            }

            if (drawerTitle) drawerTitle.textContent = court.title;
            if (drawerKonum) drawerKonum.textContent = court.konum_label;
            if (drawerPrice) {
                drawerPrice.textContent = court.isService
                    ? 'Üyelere Ücretsiz'
                    : (Number(court.saatlik_ucret).toLocaleString('tr-TR') + ' ₺ / Saat');
            }
            if (drawerCap) drawerCap.textContent = court.kapasite;

            if (drawerStudioBtn) {
                drawerStudioBtn.style.display = court.isService ? 'none' : 'inline-flex';
            }

            var branchTrainers = (mapData.trainers || []).filter(function (t) {
                return t.spor_dali === court.spor_dali;
            });
            if (!branchTrainers.length && mapData.trainers && mapData.trainers.length) {
                branchTrainers = [mapData.trainers[0]];
            }
            activeTrainerId = branchTrainers.length ? branchTrainers[0].id : 0;

            if (drawerTrainers) {
                if (court.isService) {
                    drawerTrainers.innerHTML = '<p style="font-size:0.85rem;color:var(--ls-secondary);">' + (spec.serviceDesc || '') + '</p>';
                } else {
                    drawerTrainers.innerHTML = branchTrainers.map(function (tr) {
                        var thumbHtml = tr.image
                            ? '<img src="' + tr.image + '" alt="' + tr.title + '" class="ls-drawer-trainer-thumb" loading="lazy">'
                            : '';
                        return (
                            '<div class="ls-glass-panel" style="padding:0.6rem 0.8rem;display:flex;align-items:center;justify-content:space-between;gap:0.6rem;">' +
                            '<div class="ls-flex" style="align-items:center;gap:0.65rem;">' +
                            thumbHtml +
                            '<div class="ls-flex-col">' +
                            '<strong style="font-size:0.86rem;color:var(--ls-text-light);">' + tr.title + '</strong>' +
                            '<span style="font-size:0.74rem;color:var(--ls-text-muted);">' + tr.spor_label + ' Uzmanı (' + tr.deneyim_yili + ' Yıl)</span>' +
                            '</div>' +
                            '</div>' +
                            '<a href="' + tr.permalink + '" class="ls-btn ls-btn--outline ls-btn--sm" style="padding:0.35rem 0.7rem;font-size:0.74rem;">Profil</a>' +
                            '</div>'
                        );
                    }).join('');
                }
            }

            if (court.isService) {
                if (drawerBookingWrap) drawerBookingWrap.style.display = 'none';
                if (drawerServiceNotice) drawerServiceNotice.style.display = 'block';
            } else {
                if (drawerBookingWrap) drawerBookingWrap.style.display = 'flex';
                if (drawerServiceNotice) drawerServiceNotice.style.display = 'none';
                fetchLiveDrawerSlots();
            }

            drawer.scrollTop = 0;
            drawer.classList.add('is-open');
            document.body.classList.add('ls-map3d-drawer-open');
        }

        function fetchLiveDrawerSlots() {
            if (!activeCourtData || !drawerSlotsGrid) return;
            var dateVal = drawerDateInput ? drawerDateInput.value : mapData.tomorrowDate;

            var fd = new FormData();
            fd.append('action', 'ls_get_booked_slots');
            fd.append('nonce', mapData.nonce);
            fd.append('booking_type', 'salon');
            fd.append('target_id', String(activeCourtData.id));
            fd.append('trainer_id', '0');
            fd.append('booking_date', dateVal);

            fetch(mapData.ajaxUrl, {
                method: 'POST',
                body: fd
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                var booked = (res && res.success && res.data.booked_slots) ? res.data.booked_slots : [];
                renderDrawerSlots(booked);
            })
            .catch(function () {
                renderDrawerSlots([]);
            });
        }

        function renderDrawerSlots(bookedSlots) {
            if (!drawerSlotsGrid) return;
            var slots = mapData.timeSlots || [];
            drawerSlotsGrid.innerHTML = '';

            slots.forEach(function (slot) {
                var isBooked = bookedSlots.indexOf(slot) !== -1;
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'ls-slot-btn' + (isBooked ? ' is-booked' : (slot === activeSelectedSlot ? ' is-selected' : ''));
                btn.disabled = isBooked;
                btn.innerHTML =
                    '<span>' + slot + '</span>' +
                    '<small style="font-size:0.7rem;opacity:0.85;">' + (isBooked ? 'Dolu' : 'Müsait') + '</small>';

                btn.addEventListener('click', function (ev) {
                    ev.stopPropagation();
                    if (isBooked) return;
                    activeSelectedSlot = slot;
                    drawerSlotsGrid.querySelectorAll('.ls-slot-btn').forEach(function (b) {
                        b.classList.remove('is-selected');
                    });
                    btn.classList.add('is-selected');
                });

                drawerSlotsGrid.appendChild(btn);
            });
        }

        if (drawerDateInput) {
            drawerDateInput.addEventListener('change', fetchLiveDrawerSlots);
        }

        if (drawerBookBtn) {
            drawerBookBtn.addEventListener('click', function (ev) {
                ev.preventDefault();
                ev.stopPropagation();
                if (!activeCourtData || !activeCourtData.id) return;

                // Mandatory login enforcement for 3D Facility Map bookings.
                if (!mapData.isLoggedIn) {
                    if (typeof window.lsRequireLoginPrompt === 'function') {
                        window.lsRequireLoginPrompt('3D haritadan saha rezervasyonu yapmak için lütfen üye girişi yapın veya ücretsiz kayıt olun.');
                    } else if (window.lsShowToast) {
                        window.lsShowToast('Bu işlem için üye girişi yapmanız gerekmektedir.', 'info');
                        setTimeout(function () {
                            window.location.href = mapData.loginUrl + '?redirect_to=' + encodeURIComponent(window.location.href);
                        }, 900);
                    }
                    return;
                }

                if (!activeSelectedSlot) {
                    if (window.lsShowToast) {
                        window.lsShowToast('Lütfen listeden müsait bir saat dilimi seçin.', 'error');
                    }
                    return;
                }

                var origText = drawerBookBtn.textContent;
                drawerBookBtn.disabled = true;
                drawerBookBtn.textContent = 'Rezervasyon Kaydediliyor...';

                var fd = new FormData();
                fd.append('action', 'ls_create_booking');
                fd.append('nonce', mapData.nonce);
                fd.append('booking_type', 'salon');
                fd.append('target_id', String(activeCourtData.id));
                fd.append('trainer_id', String(activeTrainerId));
                fd.append('booking_date', drawerDateInput ? drawerDateInput.value : mapData.tomorrowDate);
                fd.append('time_slot', activeSelectedSlot);

                fetch(mapData.ajaxUrl, {
                    method: 'POST',
                    body: fd
                })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    drawerBookBtn.disabled = false;
                    drawerBookBtn.textContent = origText;

                    if (res && res.success) {
                        if (window.lsShowToast) {
                            window.lsShowToast(res.data.message, 'success');
                        }
                        if (typeof window.lsTriggerOsNotification === 'function') {
                            window.lsTriggerOsNotification('Legendary Sports Rezervasyon Onayı', res.data.message, false);
                        }
                        fetchLiveDrawerSlots();
                    } else {
                        if (window.lsShowToast) {
                            window.lsShowToast((res && res.data && res.data.message) || 'Rezervasyon yapılamadı.', 'error');
                        }
                    }
                })
                .catch(function () {
                    drawerBookBtn.disabled = false;
                    drawerBookBtn.textContent = origText;
                    if (window.lsShowToast) {
                        window.lsShowToast('Sunucu bağlantı hatası.', 'error');
                    }
                });
            });
        }

        /* ==================================================================
           11. ANIMATION LOOP (SPHERICAL ORBIT + HOVER ELEVATION & VIOLET GLOW)
           ================================================================== */
        function handleResize() {
            var nw = Math.max(mount.clientWidth || (stageEl ? stageEl.clientWidth : 0) || 1080, 320);
            var nh = Math.max(mount.clientHeight || (stageEl ? stageEl.clientHeight : 0) || 620, 520);
            camera.aspect = nw / nh;
            camera.updateProjectionMatrix();
            renderer.setSize(nw, nh);
        }

        window.addEventListener('resize', handleResize);
        setTimeout(handleResize, 150);

        function animate() {
            window.requestAnimationFrame(animate);

            orbitThetaCur += (orbitThetaGoal - orbitThetaCur) * 0.095;
            orbitPhiCur += (orbitPhiGoal - orbitPhiCur) * 0.095;
            orbitRadiusCur += (orbitRadiusGoal - orbitRadiusCur) * 0.095;
            camTargetCurrent.lerp(camTargetGoal, 0.095);

            camera.position.set(
                camTargetCurrent.x + orbitRadiusCur * Math.sin(orbitPhiCur) * Math.sin(orbitThetaCur),
                camTargetCurrent.y + orbitRadiusCur * Math.cos(orbitPhiCur),
                camTargetCurrent.z + orbitRadiusCur * Math.sin(orbitPhiCur) * Math.cos(orbitThetaCur)
            );
            camera.lookAt(camTargetCurrent);

            groupFloor2.position.y += (floor2YGoal - groupFloor2.position.y) * 0.09;
            groupRoof.position.y += (roofYGoal - groupRoof.position.y) * 0.09;

            floor2AlphaCur += (floor2AlphaGoal - floor2AlphaCur) * 0.1;
            roofAlphaCur += (roofAlphaGoal - roofAlphaCur) * 0.1;

            groupFloor2.visible = floor2AlphaCur > 0.03;
            groupRoof.visible = roofAlphaCur > 0.03;

            floor2FadeMaterials.forEach(function (item) {
                item.mat.opacity = item.baseOpacity * floor2AlphaCur;
            });
            roofFadeMaterials.forEach(function (item) {
                item.mat.opacity = item.baseOpacity * roofAlphaCur;
            });

            // Smooth Hover/Selection Elevation + #8B5CF6 Trim & Subtle Emissive ONLY on Hover/Click
            interactiveMeshes.forEach(function (mesh) {
                var isHov = (mesh === hoveredMesh);
                var isSel = (mesh === selectedMesh);
                var targetY = mesh.userData.baseY + (isHov || isSel ? 0.45 : 0);
                mesh.position.y += (targetY - mesh.position.y) * 0.16;

                var targetTrimOpacity = isSel ? 0.95 : (isHov ? 0.8 : 0);
                mesh.userData.hoverTrimMat.opacity += (targetTrimOpacity - mesh.userData.hoverTrimMat.opacity) * 0.18;

                if (mesh.material && mesh.material.emissive) {
                    if (isSel || isHov) {
                        mesh.material.emissive.setHex(0x8B5CF6);
                        var goalIntensity = isSel ? 0.28 : 0.16;
                        mesh.material.emissiveIntensity += (goalIntensity - mesh.material.emissiveIntensity) * 0.18;
                    } else {
                        mesh.material.emissiveIntensity += (0 - mesh.material.emissiveIntensity) * 0.18;
                        if (mesh.material.emissiveIntensity < 0.005) {
                            mesh.material.emissive.setHex(0x000000);
                            mesh.material.emissiveIntensity = 0;
                        }
                    }
                }
            });

            renderer.render(scene, camera);
        }

        animate();
    }

    document.addEventListener('DOMContentLoaded', bootFacilityMap3D);
    if (document.readyState === 'interactive' || document.readyState === 'complete') {
        bootFacilityMap3D();
    }
})();
