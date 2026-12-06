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
              rimHex: 0x7dd3fc,
              glowColor: new THREE.Color('#38bdf8'),
              lightHex: 0x38bdf8,
          }
        : {
              topA: new THREE.Color('#ed4f3b'),
              midA: new THREE.Color('#f79a3b'),
              botA: new THREE.Color('#fdd40a'),
              topB: new THREE.Color('#e82d2a'),
              midB: new THREE.Color('#f26b2a'),
              botB: new THREE.Color('#f7a41a'),
              rimHex: 0xfdba74,
              glowColor: new THREE.Color('#f97316'),
              lightHex: 0xf97316,
          };

    // Clean studio lighting tuned for wafer-thin translucent silk/glass ribbons
    const ambientLight = new THREE.AmbientLight(0xffffff, isDarkMode() ? 0.92 : 1.08);
    const keyLight = new THREE.DirectionalLight(0xffffff, 1.55);
    keyLight.position.set(3.5, 5.5, 8);
    const accentLight = new THREE.DirectionalLight(palette.lightHex, 1.15);
    accentLight.position.set(-4.5, -2.5, 5);
    scene.add(ambientLight, keyLight, accentLight);

    const brandGroup = new THREE.Group();
    scene.add(brandGroup);

    const disposables = [];

    // Transform SVG viewBox (960x640) coordinates to Three.js world space centered at (480, 318)
    const SVG_SCALE = 0.0067;
    const RIBBON_HALF_W = 80 * SVG_SCALE;
    const DEPTH = 0.042; // Wafer-thin architectural sheet (zero chunky bevels, zero balloons)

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

        // Left rail forward
        for (let i = 0; i <= curveSteps; i++) {
            contour.push(pts[i].clone().addScaledVector(normals[i], halfWidth));
        }

        // Smooth semicircular cap around end point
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

        // Right rail backward
        for (let i = curveSteps; i >= 0; i--) {
            contour.push(pts[i].clone().addScaledVector(normals[i], -halfWidth));
        }

        // Smooth semicircular cap around start point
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

    // Map exact top->bottom gradient stops matching animated-logo.blade.php SVG viewBox (y: 60..590)
    function applyBrandVerticalGradient(geometry, variant) {
        const pos = geometry.attributes.position;
        const colors = new Float32Array(pos.count * 3);
        const top = variant === 'A' ? palette.topA : palette.topB;
        const mid = variant === 'A' ? palette.midA : palette.midB;
        const bot = variant === 'A' ? palette.botA : palette.botB;
        const temp = new THREE.Color();

        const yTop = (318 - 60) * SVG_SCALE;
        const yBot = (318 - 590) * SVG_SCALE;
        const span = Math.max(yTop - yBot, 0.001);

        for (let i = 0; i < pos.count; i++) {
            const y = pos.getY(i);
            const t = THREE.MathUtils.clamp((yTop - y) / span, 0, 1);
            if (t < 0.48) {
                temp.copy(top).lerp(mid, t / 0.48);
            } else {
                temp.copy(mid).lerp(bot, (t - 0.48) / 0.52);
            }
            colors[i * 3] = temp.r;
            colors[i * 3 + 1] = temp.g;
            colors[i * 3 + 2] = temp.b;
        }

        geometry.setAttribute('color', new THREE.BufferAttribute(colors, 3));
    }

    // Translucent wafer-thin glass-silk ribbon material allowing folded intersections to glow through
    const ribbonMaterial = new THREE.MeshPhysicalMaterial({
        vertexColors: true,
        transparent: true,
        opacity: isDarkMode() ? 0.88 : 0.9,
        metalness: 0.05,
        roughness: 0.18,
        clearcoat: 0.85,
        clearcoatRoughness: 0.12,
        depthWrite: false,
    });

    const perimeterMat = new THREE.LineBasicMaterial({
        color: palette.rimHex,
        transparent: true,
        opacity: isDarkMode() ? 0.34 : 0.25,
    });

    // Exact 4 folded ribbon curves from public/img/logo*.png & animated-logo.blade.php
    const ribbonSpecs = [
        { p0: [110, 114], c: [235, 290], p1: [295, 523], variant: 'A', baseZ: 0.14, baseRotY: -0.025, spread: -1.35 },
        { p0: [295, 523], c: [355, 290], p1: [480, 114], variant: 'B', baseZ: 0.04, baseRotY: 0.02, spread: -0.45 },
        { p0: [480, 114], c: [605, 290], p1: [665, 523], variant: 'A', baseZ: -0.04, baseRotY: -0.02, spread: 0.45 },
        { p0: [665, 523], c: [725, 290], p1: [850, 114], variant: 'B', baseZ: -0.14, baseRotY: 0.025, spread: 1.35 },
    ];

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
        applyBrandVerticalGradient(geo, spec.variant);

        const rimPts = outline2d.map((pt) => new THREE.Vector3(pt.x, pt.y, DEPTH * 0.5 + 0.004));
        const rimGeo = new THREE.BufferGeometry().setFromPoints(rimPts);

        const mesh = new THREE.Mesh(geo, ribbonMaterial);
        mesh.renderOrder = idx + 1;
        const rimLine = new THREE.LineLoop(rimGeo, perimeterMat);
        rimLine.renderOrder = idx + 10;

        const layerGroup = new THREE.Group();
        layerGroup.add(mesh, rimLine);
        layerGroup.position.z = spec.baseZ;
        layerGroup.rotation.y = spec.baseRotY;
        brandGroup.add(layerGroup);

        disposables.push(geo, rimGeo);

        return {
            group: layerGroup,
            baseZ: spec.baseZ,
            baseRotY: spec.baseRotY,
            spread: spec.spread,
        };
    });

    // Subtle soft atmospheric brand halo directly behind the folded-W emblem (zero stars/universe)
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

    disposables.push(ribbonMaterial, perimeterMat, auraGeo, auraMat);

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
        ambientLight.intensity = dark ? 0.92 : 1.08;
        ribbonMaterial.opacity = dark ? 0.88 : 0.9;
        perimeterMat.opacity = dark ? 0.34 : 0.25;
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

    function renderFrame(elapsed) {
        // Cursor-reactive spatial tilt + scroll choreography
        const scrollTurn = scrollCurrent * 0.65;
        const ptrYaw = isLoginFull ? 0.46 : 0.24;
        const ptrPitch = isLoginFull ? 0.28 : 0.14;
        const baseYaw = isLoginFull ? -0.18 : -0.14;

        const targetRotY = baseYaw + pointerCurrent.x * ptrYaw + Math.sin(elapsed * 0.45) * 0.07 + scrollTurn;
        const targetRotX = 0.06 + pointerCurrent.y * ptrPitch + Math.cos(elapsed * 0.52) * 0.04 - scrollCurrent * 0.14;
        const targetRotZ = pointerCurrent.x * (isLoginFull ? -0.06 : 0) + Math.sin(scrollCurrent * Math.PI) * -0.05;

        brandGroup.rotation.y = THREE.MathUtils.lerp(brandGroup.rotation.y, targetRotY, 0.09);
        brandGroup.rotation.x = THREE.MathUtils.lerp(brandGroup.rotation.x, targetRotX, 0.09);
        brandGroup.rotation.z = THREE.MathUtils.lerp(brandGroup.rotation.z, targetRotZ, 0.09);

        // Smooth camera parallax sway responding directly to cursor on login showcase
        const camShiftX = pointerCurrent.x * (isLoginFull ? 0.72 : 0.14);
        const camShiftY = -pointerCurrent.y * (isLoginFull ? 0.48 : 0.08) + 0.08;
        camera.position.x = THREE.MathUtils.lerp(camera.position.x, camShiftX, 0.08);
        camera.position.y = THREE.MathUtils.lerp(camera.position.y, camShiftY, 0.08);
        camera.lookAt(0, 0, 0);

        // Keep halo aligned facing camera cleanly behind W ribbons
        auraMesh.quaternion.copy(brandGroup.quaternion).invert();

        // Center horizontally into architectural backdrop when scrolled below Hero on homepage
        const centerMix = isLoginMode ? 0 : THREE.MathUtils.smoothstep(scrollCurrent, 0.0, 0.35);
        const targetX = layoutState.baseX * (1 - centerMix) + pointerCurrent.x * (isLoginFull ? 0.34 : 0);
        const floatY = Math.sin(elapsed * 0.55) * 0.08 - pointerCurrent.y * (isLoginFull ? 0.24 : 0);
        brandGroup.position.x = THREE.MathUtils.lerp(brandGroup.position.x, targetX, 0.08);
        brandGroup.position.y = THREE.MathUtils.lerp(brandGroup.position.y, floatY, 0.08);

        const targetScale = layoutState.baseScale * (1 - centerMix * 0.12);
        brandGroup.scale.setScalar(THREE.MathUtils.lerp(brandGroup.scale.x, targetScale, 0.08));

        // Periodic sequential 4-ribbon fold wave every 5.8s + cursor ribbon parallax
        const cyclePhase = (elapsed % 5.8) / 5.8;
        let maxWave = 0;

        ribbonLayers.forEach((layer, idx) => {
            const breatheZ = Math.sin(elapsed * 1.15 - idx * 0.72) * 0.045;
            const scrollFan = scrollCurrent * 0.45;
            const waveStart = idx * 0.08;
            const waveLocal = THREE.MathUtils.clamp((cyclePhase - waveStart) / 0.18, 0, 1);
            const wavePulse = cyclePhase < 0.45 ? Math.sin(waveLocal * Math.PI) : 0;
            if (wavePulse > maxWave) {
                maxWave = wavePulse;
            }

            const cursorSpread = (idx - 1.5) * pointerCurrent.x * (isLoginFull ? 0.14 : 0.03);
            layer.group.position.z = layer.baseZ + breatheZ + layer.spread * scrollFan * 0.32 + wavePulse * 0.34;
            layer.group.position.x = layer.spread * scrollFan * 0.22 + cursorSpread;
            layer.group.rotation.y = layer.baseRotY + layer.spread * scrollFan * 0.08 + wavePulse * 0.14;
            layer.group.rotation.x = pointerCurrent.y * (idx - 1.5) * (isLoginFull ? 0.05 : 0.015) + wavePulse * 0.08;
            layer.group.scale.setScalar(1 + wavePulse * 0.05);
        });

        const baseRimOp = isDarkMode() ? 0.34 : 0.25;
        perimeterMat.opacity = baseRimOp + maxWave * 0.38;

        renderer.render(scene, camera);
    }

    if (prefersReducedMotion) {
        brandGroup.rotation.set(0.06, -0.14, 0);
        renderer.render(scene, camera);
    } else {
        renderer.setAnimationLoop(() => {
            if (!isVisible || document.hidden) {
                return;
            }
            timer.update();
            pointerCurrent.x = THREE.MathUtils.lerp(pointerCurrent.x, pointerTarget.x, 0.06);
            pointerCurrent.y = THREE.MathUtils.lerp(pointerCurrent.y, pointerTarget.y, 0.06);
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

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initWelcomeScene);
} else {
    initWelcomeScene();
}
