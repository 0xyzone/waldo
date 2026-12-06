import * as THREE from 'three';

function initWelcomeScene() {
    const canvas = document.getElementById('waldo-3d-canvas');
    if (!canvas) {
        return;
    }

    const container = canvas.parentElement;
    if (!container) {
        return;
    }

    const isLocal = canvas.dataset.env === 'local';
    const loginMode = canvas.dataset.mode || '';
    const isLoginMode = loginMode === 'login' || loginMode === 'login-full';
    const isLoginFull = loginMode === 'login-full';
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({
            canvas,
            antialias: true,
            alpha: true,
            powerPreference: 'high-performance',
        });
    } catch {
        return;
    }

    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.5));
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.12;
    renderer.setClearColor(0x000000, 0);

    const scene = new THREE.Scene();

    const width = container.clientWidth || window.innerWidth;
    const height = container.clientHeight || window.innerHeight;
    const camera = new THREE.PerspectiveCamera(40, width / Math.max(height, 1), 0.1, 100);
    camera.position.set(0, 0.08, 9.6);

    const isDarkMode = () => document.documentElement.classList.contains('dark');

    // Exact color gradients traced from public/img/logo.png (prod) & public/img/logo-http.png (local)
    const palette = isLocal
        ? {
              topA: new THREE.Color('#3bd8ed'),
              midA: new THREE.Color('#3a98f7'),
              botA: new THREE.Color('#0933fd'),
              topB: new THREE.Color('#29e4e8'),
              midB: new THREE.Color('#2589f5'),
              botB: new THREE.Color('#1751fb'),
              rimColor: new THREE.Color('#7dd3fc'),
              glowColor: new THREE.Color('#38bdf8'),
          }
        : {
              topA: new THREE.Color('#ed4f3b'),
              midA: new THREE.Color('#f79a3b'),
              botA: new THREE.Color('#fdd40a'),
              topB: new THREE.Color('#e82d2a'),
              midB: new THREE.Color('#f26b2a'),
              botB: new THREE.Color('#f7a41a'),
              rimColor: new THREE.Color('#fdba74'),
              glowColor: new THREE.Color('#f97316'),
          };

    const brandGroup = new THREE.Group();
    scene.add(brandGroup);

    const disposables = [];

    // Transform SVG viewBox (960x640) coordinates to Three.js world space centered at (480, 318)
    const SVG_SCALE = 0.0067;
    const RIBBON_HALF_W = 80 * SVG_SCALE;
    const DEPTH = 0.042;

    function toWorld2D(px, py) {
        return new THREE.Vector2((px - 480) * SVG_SCALE, (318 - py) * SVG_SCALE);
    }

    // Generate closed rounded-tip curved capsule 2D perimeter matching SVG quadratic strokes
    function buildRibbonOutline(p0Svg, cSvg, p1Svg, halfWidth = RIBBON_HALF_W, curveSteps = 26, capSteps = 12) {
        const curve = new THREE.QuadraticBezierCurve(
            toWorld2D(p0Svg[0], p0Svg[1]),
            toWorld2D(cSvg[0], cSvg[1]),
            toWorld2D(p1Svg[0], p1Svg[1]),
        );

        const pts = curve.getPoints(curveSteps);
        const tangents = pts.map((_, i) => curve.getTangent(i / curveSteps).normalize());
        const normals = tangents.map((t) => new THREE.Vector2(-t.y, t.x));

        const contour = [];

        for (let i = 0; i <= curveSteps; i++) {
            contour.push(pts[i].clone().addScaledVector(normals[i], halfWidth));
        }

        const endCenter = pts[curveSteps];
        const endStartAngle = Math.atan2(normals[curveSteps].y, normals[curveSteps].x);
        for (let s = 1; s < capSteps; s++) {
            const angle = endStartAngle - (Math.PI * s) / capSteps;
            contour.push(
                new THREE.Vector2(
                    endCenter.x + Math.cos(angle) * halfWidth,
                    endCenter.y + Math.sin(angle) * halfWidth,
                ),
            );
        }

        for (let i = curveSteps; i >= 0; i--) {
            contour.push(pts[i].clone().addScaledVector(normals[i], -halfWidth));
        }

        const startCenter = pts[0];
        const startStartAngle = Math.atan2(-normals[0].y, -normals[0].x);
        for (let s = 1; s < capSteps; s++) {
            const angle = startStartAngle - (Math.PI * s) / capSteps;
            contour.push(
                new THREE.Vector2(
                    startCenter.x + Math.cos(angle) * halfWidth,
                    startCenter.y + Math.sin(angle) * halfWidth,
                ),
            );
        }

        return contour;
    }

    // Attach normalized gradient color & parametric curve progress [0..1] along stroke axis
    function populateRibbonAttributes(geometry, spec) {
        const pos = geometry.attributes.position;
        const colors = new Float32Array(pos.count * 3);
        const curveT = new Float32Array(pos.count);

        const top = spec.variant === 'A' ? palette.topA : palette.topB;
        const mid = spec.variant === 'A' ? palette.midA : palette.midB;
        const bot = spec.variant === 'A' ? palette.botA : palette.botB;
        const temp = new THREE.Color();

        const yTop = (318 - 60) * SVG_SCALE;
        const yBot = (318 - 590) * SVG_SCALE;
        const span = Math.max(yTop - yBot, 0.001);

        const pStart = toWorld2D(spec.p0[0], spec.p0[1]);
        const pEnd = toWorld2D(spec.p1[0], spec.p1[1]);
        const chordX = pEnd.x - pStart.x;
        const chordY = pEnd.y - pStart.y;
        const chordLenSq = Math.max(chordX * chordX + chordY * chordY, 0.0001);

        for (let i = 0; i < pos.count; i++) {
            const px = pos.getX(i);
            const py = pos.getY(i);

            const tCol = THREE.MathUtils.clamp((yTop - py) / span, 0, 1);
            if (tCol < 0.48) {
                temp.copy(top).lerp(mid, tCol / 0.48);
            } else {
                temp.copy(mid).lerp(bot, (tCol - 0.48) / 0.52);
            }
            colors[i * 3] = temp.r;
            colors[i * 3 + 1] = temp.g;
            colors[i * 3 + 2] = temp.b;

            const proj = ((px - pStart.x) * chordX + (py - pStart.y) * chordY) / chordLenSq;
            curveT[i] = THREE.MathUtils.clamp(proj, 0, 1);
        }

        geometry.setAttribute('aBrandColor', new THREE.BufferAttribute(colors, 3));
        geometry.setAttribute('aCurveT', new THREE.BufferAttribute(curveT, 1));
    }

    function createRibbonShaderMaterial(initialGhostAlpha) {
        return new THREE.ShaderMaterial({
            transparent: true,
            depthWrite: false,
            side: THREE.FrontSide,
            uniforms: {
                uStart: { value: 0.0 },
                uEnd: { value: 1.0 },
                uTipGlow: { value: 0.0 },
                uGhostAlpha: { value: initialGhostAlpha },
                uActiveAlpha: { value: 0.9 },
            },
            vertexShader: /* glsl */ `
                attribute vec3 aBrandColor;
                attribute float aCurveT;

                varying vec3 vBrandColor;
                varying float vCurveT;
                varying vec3 vViewNormal;

                void main() {
                    vBrandColor = aBrandColor;
                    vCurveT = aCurveT;
                    vViewNormal = normalize(normalMatrix * normal);
                    gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
                }
            `,
            fragmentShader: /* glsl */ `
                uniform float uStart;
                uniform float uEnd;
                uniform float uTipGlow;
                uniform float uGhostAlpha;
                uniform float uActiveAlpha;

                varying vec3 vBrandColor;
                varying float vCurveT;
                varying vec3 vViewNormal;

                void main() {
                    float edgeIn = smoothstep(uStart - 0.055, uStart + 0.015, vCurveT);
                    float edgeOut = 1.0 - smoothstep(uEnd - 0.015, uEnd + 0.055, vCurveT);
                    float activeMask = clamp(edgeIn * edgeOut, 0.0, 1.0);

                    // Studio shading + crisp rim catchlight
                    float diff = clamp(dot(normalize(vViewNormal), normalize(vec3(0.35, 0.55, 0.8))), 0.0, 1.0);
                    float fresnel = pow(1.0 - clamp(abs(vViewNormal.z), 0.0, 1.0), 2.4);

                    // Luminous leading pen tip while drawing forward
                    float leadTip = exp(-pow((vCurveT - uEnd) * 14.0, 2.0)) * uTipGlow * activeMask;

                    vec3 litColor = vBrandColor * (0.8 + diff * 0.28) + vec3(1.0) * (fresnel * 0.14 + leadTip * 0.34);
                    float finalAlpha = mix(uGhostAlpha, uActiveAlpha, activeMask);

                    gl_FragColor = vec4(litColor, finalAlpha);
                    #include <tonemapping_fragment>
                    #include <colorspace_fragment>
                }
            `,
        });
    }

    function createPerimeterShaderMaterial(initialRimAlpha) {
        return new THREE.ShaderMaterial({
            transparent: true,
            depthWrite: false,
            uniforms: {
                uColor: { value: palette.rimColor.clone() },
                uStart: { value: 0.0 },
                uEnd: { value: 1.0 },
                uBaseAlpha: { value: initialRimAlpha },
            },
            vertexShader: /* glsl */ `
                attribute float aCurveT;
                varying float vCurveT;

                void main() {
                    vCurveT = aCurveT;
                    gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
                }
            `,
            fragmentShader: /* glsl */ `
                uniform vec3 uColor;
                uniform float uStart;
                uniform float uEnd;
                uniform float uBaseAlpha;

                varying float vCurveT;

                void main() {
                    float edgeIn = smoothstep(uStart - 0.055, uStart + 0.015, vCurveT);
                    float edgeOut = 1.0 - smoothstep(uEnd - 0.015, uEnd + 0.055, vCurveT);
                    float mask = clamp(edgeIn * edgeOut, 0.0, 1.0);
                    float alpha = mix(uBaseAlpha * 0.22, uBaseAlpha, mask);

                    gl_FragColor = vec4(uColor, alpha);
                    #include <tonemapping_fragment>
                    #include <colorspace_fragment>
                }
            `,
        });
    }

    // Exact 4 folded ribbon curves from public/img/logo*.png & animated-logo.blade.php
    const ribbonSpecs = [
        { p0: [110, 114], c: [235, 290], p1: [295, 523], variant: 'A', baseZ: 0.14, spread: -1.35 },
        { p0: [295, 523], c: [355, 290], p1: [480, 114], variant: 'B', baseZ: 0.04, spread: -0.45 },
        { p0: [480, 114], c: [605, 290], p1: [665, 523], variant: 'A', baseZ: -0.04, spread: 0.45 },
        { p0: [665, 523], c: [725, 290], p1: [850, 114], variant: 'B', baseZ: -0.14, spread: 1.35 },
    ];

    const initialGhost = isDarkMode() ? 0.12 : 0.14;
    const initialRim = isDarkMode() ? 0.36 : 0.26;

    const ribbonLayers = ribbonSpecs.map((spec, idx) => {
        const outline2d = buildRibbonOutline(spec.p0, spec.c, spec.p1);
        const shape = new THREE.Shape(outline2d);

        const geo = new THREE.ExtrudeGeometry(shape, {
            depth: DEPTH,
            steps: 1,
            curveSegments: 16,
            bevelEnabled: false,
        });
        geo.translate(0, 0, -DEPTH * 0.5);
        geo.computeVertexNormals();
        populateRibbonAttributes(geo, spec);

        const rimPts = outline2d.map((pt) => new THREE.Vector3(pt.x, pt.y, DEPTH * 0.5 + 0.004));
        const rimGeo = new THREE.BufferGeometry().setFromPoints(rimPts);

        const pStart = toWorld2D(spec.p0[0], spec.p0[1]);
        const pEnd = toWorld2D(spec.p1[0], spec.p1[1]);
        const chordX = pEnd.x - pStart.x;
        const chordY = pEnd.y - pStart.y;
        const chordLenSq = Math.max(chordX * chordX + chordY * chordY, 0.0001);
        const rimT = new Float32Array(outline2d.length);
        for (let r = 0; r < outline2d.length; r++) {
            const pt = outline2d[r];
            rimT[r] = THREE.MathUtils.clamp(((pt.x - pStart.x) * chordX + (pt.y - pStart.y) * chordY) / chordLenSq, 0, 1);
        }
        rimGeo.setAttribute('aCurveT', new THREE.BufferAttribute(rimT, 1));

        const ribbonMat = createRibbonShaderMaterial(initialGhost);
        const rimMat = createPerimeterShaderMaterial(initialRim);

        const mesh = new THREE.Mesh(geo, ribbonMat);
        mesh.renderOrder = idx + 1;
        const rimLine = new THREE.LineLoop(rimGeo, rimMat);
        rimLine.renderOrder = idx + 10;

        const layerGroup = new THREE.Group();
        layerGroup.add(mesh, rimLine);
        layerGroup.position.z = spec.baseZ;
        brandGroup.add(layerGroup);

        disposables.push(geo, rimGeo, ribbonMat, rimMat);

        return {
            group: layerGroup,
            ribbonMat,
            rimMat,
            baseZ: spec.baseZ,
            spread: spec.spread,
        };
    });

    // Subtle soft atmospheric brand halo directly behind the folded-W emblem
    const auraGeo = new THREE.PlaneGeometry(8.6, 6.4);
    const auraMat = new THREE.ShaderMaterial({
        transparent: true,
        depthWrite: false,
        blending: isDarkMode() ? THREE.AdditiveBlending : THREE.NormalBlending,
        uniforms: {
            uColor: { value: palette.glowColor.clone() },
            uAlpha: { value: isDarkMode() ? 0.2 : 0.09 },
        },
        vertexShader: /* glsl */ `
            varying vec2 vUv;
            void main() {
                vUv = uv;
                gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
            }
        `,
        fragmentShader: /* glsl */ `
            uniform vec3 uColor;
            uniform float uAlpha;
            varying vec2 vUv;
            void main() {
                float d = distance(vUv, vec2(0.5)) * 2.0;
                float glow = exp(-d * d * 3.6) * uAlpha;
                gl_FragColor = vec4(uColor, glow);
                #include <tonemapping_fragment>
                #include <colorspace_fragment>
            }
        `,
    });
    const auraMesh = new THREE.Mesh(auraGeo, auraMat);
    auraMesh.position.z = -0.65;
    brandGroup.add(auraMesh);

    disposables.push(auraGeo, auraMat);

    const layoutState = { baseX: isLoginMode ? 0 : 2.08, baseScale: isLoginMode ? 0.86 : 0.98, maxScroll: 1 };

    function syncLayoutScale() {
        const w = container.clientWidth || window.innerWidth;
        const h = container.clientHeight || window.innerHeight;
        renderer.setSize(w, h, false);
        camera.aspect = w / Math.max(h, 1);

        if (isLoginFull) {
            if (w >= 1024) {
                layoutState.baseX = 2.05;
                layoutState.baseScale = THREE.MathUtils.clamp(w / 920, 1.42, 1.82);
            } else {
                layoutState.baseX = 0;
                layoutState.baseScale = 1.08;
            }
            layoutState.maxScroll = 1;
        } else if (isLoginMode) {
            layoutState.baseX = 0;
            layoutState.baseScale = w < 640 ? 0.68 : 0.86;
            layoutState.maxScroll = 1;
        } else if (w >= 1024) {
            layoutState.baseX = 2.08;
            layoutState.baseScale = 0.98;
            layoutState.maxScroll = Math.max(document.documentElement.scrollHeight - window.innerHeight, 1);
        } else {
            layoutState.baseX = 0;
            layoutState.baseScale = 0.72;
            layoutState.maxScroll = Math.max(document.documentElement.scrollHeight - window.innerHeight, 1);
        }

        brandGroup.position.x = layoutState.baseX;
        brandGroup.scale.setScalar(layoutState.baseScale);
        camera.updateProjectionMatrix();
    }
    syncLayoutScale();

    const resizeObserver = new ResizeObserver(() => syncLayoutScale());
    resizeObserver.observe(container);

    const themeObserver = new MutationObserver(() => {
        const dark = isDarkMode();
        ribbonLayers.forEach((layer) => {
            layer.ribbonMat.uniforms.uGhostAlpha.value = dark ? 0.12 : 0.14;
            layer.rimMat.uniforms.uBaseAlpha.value = dark ? 0.36 : 0.26;
        });
        auraMat.uniforms.uAlpha.value = dark ? 0.2 : 0.09;
        auraMat.blending = dark ? THREE.AdditiveBlending : THREE.NormalBlending;
        auraMat.needsUpdate = true;

        if (prefersReducedMotion) {
            renderer.render(scene, camera);
        }
    });
    themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

    // Smooth pointer parallax + cached-layout scroll state (zero DOM reflow on scroll)
    const pointerTarget = { x: 0, y: 0 };
    const pointerCurrent = { x: 0, y: 0 };
    let scrollTarget = 0;
    let scrollCurrent = 0;

    const readScrollProgress = () => {
        if (isLoginMode) {
            scrollTarget = 0;
            return;
        }
        scrollTarget = THREE.MathUtils.clamp(window.scrollY / layoutState.maxScroll, 0, 1);
    };
    readScrollProgress();

    const onPointerMove = (e) => {
        pointerTarget.x = (e.clientX / Math.max(window.innerWidth, 1) - 0.5) * 2;
        pointerTarget.y = (e.clientY / Math.max(window.innerHeight, 1) - 0.5) * 2;
    };

    window.addEventListener('pointermove', onPointerMove, { passive: true });
    window.addEventListener('scroll', readScrollProgress, { passive: true });

    let isVisible = true;
    const visObserver = new IntersectionObserver(
        (entries) => {
            isVisible = entries[0]?.isIntersecting ?? true;
        },
        { threshold: 0.01 },
    );
    visObserver.observe(canvas);

    const timer = new THREE.Timer();
    timer.connect(document);

    // Compute coherent 6.8s trace-in / hold / sweep-out timing windows matching <x-animated-logo />
    const STROKE_WINDOWS = [
        [0.0, 0.08],
        [0.055, 0.135],
        [0.11, 0.19],
        [0.165, 0.245],
    ];
    const SWEEP_OUT_WINDOWS = [
        [0.74, 0.81],
        [0.79, 0.86],
        [0.84, 0.91],
        [0.89, 0.96],
    ];

    function smooth01(t) {
        return t * t * (3 - 2 * t);
    }

    function renderFrame(elapsed) {
        // Cohesive whole-sculpture cursor tilt + camera parallax (ribbons never pull apart!)
        const scrollTurn = scrollCurrent * 0.65;
        const ptrYaw = isLoginFull ? 0.42 : 0.24;
        const ptrPitch = isLoginFull ? 0.24 : 0.14;
        const baseYaw = isLoginFull ? -0.14 : -0.14;

        const targetRotY = baseYaw + pointerCurrent.x * ptrYaw + Math.sin(elapsed * 0.42) * 0.06 + scrollTurn;
        const targetRotX = 0.05 + pointerCurrent.y * ptrPitch + Math.cos(elapsed * 0.48) * 0.035 - scrollCurrent * 0.14;
        const targetRotZ = pointerCurrent.x * (isLoginFull ? -0.04 : 0) + Math.sin(scrollCurrent * Math.PI) * -0.05;

        brandGroup.rotation.y = THREE.MathUtils.lerp(brandGroup.rotation.y, targetRotY, 0.09);
        brandGroup.rotation.x = THREE.MathUtils.lerp(brandGroup.rotation.x, targetRotX, 0.09);
        brandGroup.rotation.z = THREE.MathUtils.lerp(brandGroup.rotation.z, targetRotZ, 0.09);

        // Smooth camera parallax responding directly to mouse cursor
        const camShiftX = pointerCurrent.x * (isLoginFull ? 0.68 : 0.14);
        const camShiftY = -pointerCurrent.y * (isLoginFull ? 0.44 : 0.08) + 0.08;
        camera.position.x = THREE.MathUtils.lerp(camera.position.x, camShiftX, 0.08);
        camera.position.y = THREE.MathUtils.lerp(camera.position.y, camShiftY, 0.08);
        camera.lookAt(0, 0, 0);

        auraMesh.quaternion.copy(brandGroup.quaternion).invert();

        const centerMix = isLoginMode ? 0 : THREE.MathUtils.smoothstep(scrollCurrent, 0.0, 0.35);
        const targetX = layoutState.baseX * (1 - centerMix) + pointerCurrent.x * (isLoginFull ? 0.3 : 0);
        const floatY = Math.sin(elapsed * 0.5) * 0.07 - pointerCurrent.y * (isLoginFull ? 0.2 : 0);
        brandGroup.position.x = THREE.MathUtils.lerp(brandGroup.position.x, targetX, 0.08);
        brandGroup.position.y = THREE.MathUtils.lerp(brandGroup.position.y, floatY, 0.08);

        const targetScale = layoutState.baseScale * (1 - centerMix * 0.12);
        brandGroup.scale.setScalar(THREE.MathUtils.lerp(brandGroup.scale.x, targetScale, 0.08));

        // Synchronized Brand Stroke Draw-In / Hold / Sweep-Out Cycle (6.8s loop)
        const cycle = (elapsed % 6.8) / 6.8;

        ribbonLayers.forEach((layer, idx) => {
            const [inStart, inEnd] = STROKE_WINDOWS[idx];
            const [outStart, outEnd] = SWEEP_OUT_WINDOWS[idx];

            let uStart = 0.0;
            let uEnd = 1.0;
            let tipGlow = 0.0;

            if (cycle < inStart) {
                uStart = 0.0;
                uEnd = -0.08;
            } else if (cycle <= inEnd) {
                const t = smooth01((cycle - inStart) / Math.max(inEnd - inStart, 0.001));
                uStart = 0.0;
                uEnd = t;
                tipGlow = Math.sin(t * Math.PI);
            } else if (cycle < outStart) {
                uStart = 0.0;
                uEnd = 1.0;
            } else if (cycle <= outEnd) {
                const t = smooth01((cycle - outStart) / Math.max(outEnd - outStart, 0.001));
                uStart = t;
                uEnd = 1.08;
            } else {
                uStart = 1.08;
                uEnd = 1.08;
            }

            layer.ribbonMat.uniforms.uStart.value = uStart;
            layer.ribbonMat.uniforms.uEnd.value = uEnd;
            layer.ribbonMat.uniforms.uTipGlow.value = tipGlow;
            layer.rimMat.uniforms.uStart.value = uStart;
            layer.rimMat.uniforms.uEnd.value = uEnd;

            // Keep joints 100% locked cleanly (only subtle scroll unfold on homepage scroll)
            const scrollFan = isLoginMode ? 0 : scrollCurrent * 0.45;
            layer.group.position.z = layer.baseZ + layer.spread * scrollFan * 0.32;
            layer.group.position.x = layer.spread * scrollFan * 0.22;
            layer.group.rotation.y = layer.spread * scrollFan * 0.08;
        });

        renderer.render(scene, camera);
    }

    if (prefersReducedMotion) {
        brandGroup.rotation.set(0.05, -0.14, 0);
        renderer.render(scene, camera);
    } else {
        renderer.setAnimationLoop(() => {
            if (!isVisible || document.hidden) {
                return;
            }
            timer.update();
            pointerCurrent.x = THREE.MathUtils.lerp(pointerCurrent.x, pointerTarget.x, 0.07);
            pointerCurrent.y = THREE.MathUtils.lerp(pointerCurrent.y, pointerTarget.y, 0.07);
            scrollCurrent = THREE.MathUtils.lerp(scrollCurrent, scrollTarget, 0.09);
            renderFrame(timer.getElapsed());
        });
    }

    window.addEventListener('beforeunload', () => {
        renderer.setAnimationLoop(null);
        resizeObserver.disconnect();
        themeObserver.disconnect();
        visObserver.disconnect();
        window.removeEventListener('pointermove', onPointerMove);
        window.removeEventListener('scroll', readScrollProgress);
        timer.dispose();
        disposables.forEach((item) => item.dispose?.());
        renderer.dispose();
    });
}

function initEmployeeProfileScene() {
    const canvas = document.getElementById('employee-3d-canvas');
    if (!canvas || canvas.dataset.initialized === '1') {
        return;
    }
    canvas.dataset.initialized = '1';

    const container = canvas.parentElement;
    if (!container) {
        return;
    }

    const isLocal = canvas.dataset.env === 'local';
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({
            canvas,
            antialias: true,
            alpha: true,
            powerPreference: 'high-performance',
        });
    } catch {
        return;
    }

    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.5));
    renderer.setClearColor(0x000000, 0);

    const scene = new THREE.Scene();
    const width = container.clientWidth || window.innerWidth;
    const height = container.clientHeight || window.innerHeight;
    const camera = new THREE.PerspectiveCamera(42, width / Math.max(height, 1), 0.1, 100);
    camera.position.set(0, 0, 8.5);

    const isDarkMode = () => document.documentElement.classList.contains('dark');
    const accentHex = isLocal ? '#38bdf8' : '#f97316';
    const secondaryHex = isLocal ? '#2563eb' : '#fb923c';

    const disposables = [];
    const group = new THREE.Group();
    group.position.set(width < 768 ? 0.6 : 2.3, 0.25, 0);
    scene.add(group);

    // Ambient particle constellation
    const count = 140;
    const positions = new Float32Array(count * 3);
    for (let i = 0; i < count; i++) {
        positions[i * 3] = (Math.random() - 0.5) * 14;
        positions[i * 3 + 1] = (Math.random() - 0.5) * 9;
        positions[i * 3 + 2] = (Math.random() - 0.5) * 6;
    }
    const particleGeo = new THREE.BufferGeometry();
    particleGeo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    const particleMat = new THREE.PointsMaterial({
        color: new THREE.Color(accentHex),
        size: 0.045,
        transparent: true,
        opacity: isDarkMode() ? 0.55 : 0.35,
        depthWrite: false,
    });
    const particles = new THREE.Points(particleGeo, particleMat);
    scene.add(particles);
    disposables.push(particleGeo, particleMat);

    // Subtle orbital wireframe rings
    const ringGeo1 = new THREE.TorusGeometry(2.35, 0.012, 12, 120);
    const ringMat1 = new THREE.MeshBasicMaterial({
        color: new THREE.Color(accentHex),
        transparent: true,
        opacity: isDarkMode() ? 0.22 : 0.16,
    });
    const ring1 = new THREE.Mesh(ringGeo1, ringMat1);
    ring1.rotation.set(0.65, 0.35, 0.2);
    group.add(ring1);
    disposables.push(ringGeo1, ringMat1);

    const ringGeo2 = new THREE.TorusGeometry(1.65, 0.01, 12, 96);
    const ringMat2 = new THREE.MeshBasicMaterial({
        color: new THREE.Color(secondaryHex),
        transparent: true,
        opacity: isDarkMode() ? 0.16 : 0.12,
    });
    const ring2 = new THREE.Mesh(ringGeo2, ringMat2);
    ring2.rotation.set(-0.55, 0.75, -0.3);
    group.add(ring2);
    disposables.push(ringGeo2, ringMat2);

    const pointerTarget = { x: 0, y: 0 };
    const pointerCurrent = { x: 0, y: 0 };
    let scrollY = window.scrollY || 0;

    const onPointerMove = (e) => {
        pointerTarget.x = (e.clientX / Math.max(window.innerWidth, 1) - 0.5) * 2;
        pointerTarget.y = (e.clientY / Math.max(window.innerHeight, 1) - 0.5) * 2;
    };
    const onScroll = () => {
        scrollY = window.scrollY || 0;
    };

    window.addEventListener('pointermove', onPointerMove, { passive: true });
    window.addEventListener('scroll', onScroll, { passive: true });

    const themeObserver = new MutationObserver(() => {
        const dark = isDarkMode();
        particleMat.opacity = dark ? 0.55 : 0.35;
        ringMat1.opacity = dark ? 0.22 : 0.16;
        ringMat2.opacity = dark ? 0.16 : 0.12;
    });
    themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

    const resizeObserver = new ResizeObserver(() => {
        const w = container.clientWidth || window.innerWidth;
        const h = container.clientHeight || window.innerHeight;
        camera.aspect = w / Math.max(h, 1);
        camera.updateProjectionMatrix();
        renderer.setSize(w, h, false);
        group.position.x = w < 768 ? 0.6 : 2.3;
    });
    resizeObserver.observe(container);
    renderer.setSize(width, height, false);

    const timer = new THREE.Timer();
    timer.connect(document);

    if (prefersReducedMotion) {
        renderer.render(scene, camera);
    } else {
        renderer.setAnimationLoop(() => {
            if (document.hidden) {
                return;
            }
            timer.update();
            const t = timer.getElapsed();
            pointerCurrent.x = THREE.MathUtils.lerp(pointerCurrent.x, pointerTarget.x, 0.05);
            pointerCurrent.y = THREE.MathUtils.lerp(pointerCurrent.y, pointerTarget.y, 0.05);

            group.rotation.y = t * 0.08 + pointerCurrent.x * 0.18;
            group.rotation.x = pointerCurrent.y * 0.12 + Math.min(scrollY / 1200, 0.35);
            ring1.rotation.z = t * 0.05;
            ring2.rotation.z = -t * 0.07;
            particles.rotation.y = t * 0.02 + pointerCurrent.x * 0.06;
            particles.position.y = -Math.min(scrollY * 0.0012, 0.8);

            renderer.render(scene, camera);
        });
    }

    window.addEventListener('beforeunload', () => {
        renderer.setAnimationLoop(null);
        resizeObserver.disconnect();
        themeObserver.disconnect();
        window.removeEventListener('pointermove', onPointerMove);
        window.removeEventListener('scroll', onScroll);
        timer.dispose();
        disposables.forEach((d) => d.dispose?.());
        renderer.dispose();
    });
}

function bootThreeScenes() {
    initWelcomeScene();
    initEmployeeProfileScene();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootThreeScenes);
} else {
    bootThreeScenes();
}
