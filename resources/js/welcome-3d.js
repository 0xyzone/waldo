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

    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.15;
    renderer.setClearColor(0x000000, 0);

    const scene = new THREE.Scene();

    const width = container.clientWidth || window.innerWidth;
    const height = container.clientHeight || window.innerHeight;
    const camera = new THREE.PerspectiveCamera(42, width / Math.max(height, 1), 0.1, 100);
    camera.position.set(0, 0, 9.6);

    const isDarkMode = () => document.documentElement.classList.contains('dark');

    // Environment-synchronized color stops matching Waldo iconography
    const darkPalette = isLocal
        ? [new THREE.Color('#38bdf8'), new THREE.Color('#3b82f6'), new THREE.Color('#a5f3fc')]
        : [new THREE.Color('#ff5e3a'), new THREE.Color('#f97316'), new THREE.Color('#fde047')];

    const lightPalette = isLocal
        ? [new THREE.Color('#0284c7'), new THREE.Color('#1d4ed8'), new THREE.Color('#0ea5e9')]
        : [new THREE.Color('#c2410c'), new THREE.Color('#ea580c'), new THREE.Color('#d97706')];

    const heroGroup = new THREE.Group();
    scene.add(heroGroup);

    const disposables = [];

    // -------------------------------------------------------------------------
    // GPU-Morphed 3-Stage Constellation Particle Field (~4,400 particles)
    // Stage 0 (Hero): Fibonacci Geodesic Sphere + Inclined Triple Halo Ring
    // Stage 1 (Mid Scroll): Torus-Helix Constellation Vortex
    // Stage 2 (Bottom Scroll): Architectural Portal Horizon Ring
    // -------------------------------------------------------------------------
    const COUNT = 4400;
    const posHero = new Float32Array(COUNT * 3);
    const posTorus = new Float32Array(COUNT * 3);
    const posPortal = new Float32Array(COUNT * 3);
    const seeds = new Float32Array(COUNT * 3); // [size, phase, paletteMix]

    const goldenAngle = Math.PI * (3 - Math.sqrt(5));
    const sphereCount = Math.floor(COUNT * 0.62);

    for (let i = 0; i < COUNT; i++) {
        const i3 = i * 3;
        const randA = Math.random();
        const randB = Math.random();
        const randC = Math.random();

        // ---- Target A: Hero Sphere + Inclined Halo ----
        if (i < sphereCount) {
            const t = i / sphereCount;
            const y = 1 - t * 2;
            const radiusAtY = Math.sqrt(Math.max(0, 1 - y * y));
            const theta = goldenAngle * i;
            const shellJitter = 2.15 + (randA - 0.5) * 0.24;

            posHero[i3] = Math.cos(theta) * radiusAtY * shellJitter;
            posHero[i3 + 1] = y * shellJitter;
            posHero[i3 + 2] = Math.sin(theta) * radiusAtY * shellJitter;
        } else {
            const ringIdx = (i - sphereCount) / (COUNT - sphereCount);
            const band = i % 3;
            const ringRadius = 2.75 + band * 0.42 + (randA - 0.5) * 0.2;
            const angle = ringIdx * Math.PI * 2 * (band + 1) + randB * 0.15;

            const rx = Math.cos(angle) * ringRadius;
            const ry = (randC - 0.5) * 0.14;
            const rz = Math.sin(angle) * ringRadius;

            // Tilt orbital halo 26 degrees around Z and 18 degrees around X
            const tiltZ = 0.45;
            const tiltX = 0.32;
            const y1 = ry * Math.cos(tiltZ) - rx * Math.sin(tiltZ);
            const x1 = rx * Math.cos(tiltZ) + ry * Math.sin(tiltZ);
            const z2 = rz * Math.cos(tiltX) - y1 * Math.sin(tiltX);
            const y2 = y1 * Math.cos(tiltX) + rz * Math.sin(tiltX);

            posHero[i3] = x1;
            posHero[i3 + 1] = y2;
            posHero[i3 + 2] = z2;
        }

        // ---- Target B: Mid-Page Torus Vortex ----
        const u = (i / COUNT) * Math.PI * 2 * 13;
        const v = (i / COUNT) * Math.PI * 2 + randA * 0.4;
        const R = 2.55;
        const r = 0.78 + (randB - 0.5) * 0.25;
        const tx = (R + r * Math.cos(v)) * Math.cos(u * 0.16);
        const ty = (R + r * Math.cos(v)) * Math.sin(u * 0.16) * 0.72 + Math.sin(u * 0.32) * 0.45;
        const tz = r * Math.sin(v) + Math.cos(u * 0.16) * 0.4;
        posTorus[i3] = tx;
        posTorus[i3 + 1] = ty;
        posTorus[i3 + 2] = tz;

        // ---- Target C: Closing Architectural Portal Wave Ring ----
        const pAngle = (i / COUNT) * Math.PI * 2 * 5;
        const pRadius = 1.95 + Math.pow(randA, 0.7) * 2.55;
        posPortal[i3] = Math.cos(pAngle) * pRadius;
        posPortal[i3 + 1] = Math.sin(pAngle * 2) * 0.52 + (randB - 0.5) * 0.65;
        posPortal[i3 + 2] = Math.sin(pAngle) * pRadius * 0.62 - 0.4;

        seeds[i3] = 0.55 + Math.pow(randC, 1.8) * 1.65;
        seeds[i3 + 1] = randA * Math.PI * 2;
        seeds[i3 + 2] = i / COUNT;
    }

    const constellationGeo = new THREE.BufferGeometry();
    constellationGeo.setAttribute('position', new THREE.BufferAttribute(posHero, 3));
    constellationGeo.setAttribute('aTorus', new THREE.BufferAttribute(posTorus, 3));
    constellationGeo.setAttribute('aPortal', new THREE.BufferAttribute(posPortal, 3));
    constellationGeo.setAttribute('aSeed', new THREE.BufferAttribute(seeds, 3));

    const getPaletteSet = () => (isDarkMode() ? darkPalette : lightPalette);
    const activeColors = getPaletteSet();

    const constMat = new THREE.ShaderMaterial({
        transparent: true,
        depthWrite: false,
        blending: isDarkMode() ? THREE.AdditiveBlending : THREE.NormalBlending,
        uniforms: {
            uTime: { value: 0 },
            uScroll: { value: 0 },
            uPixelRatio: { value: renderer.getPixelRatio() },
            uPointer: { value: new THREE.Vector2(0, 0) },
            uColorA: { value: activeColors[0].clone() },
            uColorB: { value: activeColors[1].clone() },
            uColorC: { value: activeColors[2].clone() },
            uAlpha: { value: isDarkMode() ? 0.92 : 0.72 },
        },
        vertexShader: /* glsl */ `
            attribute vec3 aTorus;
            attribute vec3 aPortal;
            attribute vec3 aSeed;

            uniform float uTime;
            uniform float uScroll;
            uniform float uPixelRatio;
            uniform vec2 uPointer;

            varying float vMix;
            varying float vTwinkle;
            varying float vDepth;

            void main() {
                float s1 = smoothstep(0.05, 0.52, uScroll);
                float s2 = smoothstep(0.50, 0.96, uScroll);

                vec3 morphed = mix(position, aTorus, s1);
                morphed = mix(morphed, aPortal, s2);

                float phase = aSeed.y;
                float sizeSeed = aSeed.x;

                // Subtle architectural harmonic breathing on GPU
                float breath = sin(uTime * 0.72 + phase + morphed.y * 0.9) * 0.085;
                vec3 radialDir = normalize(morphed + vec3(0.0001));
                morphed += radialDir * breath;

                // Cursor magnetic field deflection in hero & scroll
                vec3 pointerOffset = vec3(uPointer.x * 0.32, -uPointer.y * 0.24, 0.0);
                float distPointer = length(morphed.xy - pointerOffset.xy * 4.0);
                morphed += radialDir * smoothstep(2.6, 0.0, distPointer) * 0.22;

                vec4 mvPosition = modelViewMatrix * vec4(morphed, 1.0);
                gl_Position = projectionMatrix * mvPosition;

                float perspectiveScale = 18.0 / max(-mvPosition.z, 1.5);
                gl_PointSize = sizeSeed * uPixelRatio * perspectiveScale;

                vMix = aSeed.z;
                vTwinkle = 0.68 + 0.32 * sin(uTime * 1.45 + phase * 3.0);
                vDepth = smoothstep(-14.0, -4.5, mvPosition.z);
            }
        `,
        fragmentShader: /* glsl */ `
            uniform vec3 uColorA;
            uniform vec3 uColorB;
            uniform vec3 uColorC;
            uniform float uAlpha;

            varying float vMix;
            varying float vTwinkle;
            varying float vDepth;

            void main() {
                float d = length(gl_PointCoord - vec2(0.5));
                if (d > 0.5) discard;

                // Crisp bright core + atmospheric glow falloff
                float core = exp(-d * 10.5);
                float halo = pow(max(0.0, 1.0 - d * 2.0), 2.8) * 0.55;
                float alpha = (core + halo) * vTwinkle * vDepth * uAlpha;

                vec3 baseColor = vMix < 0.5
                    ? mix(uColorA, uColorB, vMix * 2.0)
                    : mix(uColorB, uColorC, (vMix - 0.5) * 2.0);

                // Warm white-hot starlight tip inside core
                vec3 finalColor = mix(baseColor, vec3(1.0), core * 0.42);

                gl_FragColor = vec4(finalColor, alpha);
                #include <tonemapping_fragment>
                #include <colorspace_fragment>
            }
        `,
    });

    const constellation = new THREE.Points(constellationGeo, constMat);
    heroGroup.add(constellation);

    // Subtle gossamer orbital rings framing the constellation without clutter
    const ringHex = isLocal ? 0x38bdf8 : 0xf97316;
    const ringMatOuter = new THREE.LineBasicMaterial({
        color: ringHex,
        transparent: true,
        opacity: isDarkMode() ? 0.2 : 0.26,
    });
    const ringMatInner = new THREE.LineBasicMaterial({
        color: isDarkMode() ? 0x94a3b8 : 0x475569,
        transparent: true,
        opacity: isDarkMode() ? 0.12 : 0.16,
    });

    function createOrbitLoop(radius, segments, material, rx, ry) {
        const pts = [];
        for (let i = 0; i < segments; i++) {
            const a = (i / segments) * Math.PI * 2;
            pts.push(new THREE.Vector3(Math.cos(a) * radius, Math.sin(a) * radius, 0));
        }
        const geo = new THREE.BufferGeometry().setFromPoints(pts);
        const loop = new THREE.LineLoop(geo, material);
        loop.rotation.set(rx, ry, 0);
        disposables.push(geo);
        return loop;
    }

    const orbitRingA = createOrbitLoop(3.95, 144, ringMatOuter, Math.PI * 0.38, -0.26);
    const orbitRingB = createOrbitLoop(3.15, 128, ringMatInner, -Math.PI * 0.3, 0.34);
    heroGroup.add(orbitRingA, orbitRingB);

    disposables.push(constellationGeo, constMat, ringMatOuter, ringMatInner);

    // Responsive positioning matching split desktop & centered mobile layouts
    const layoutState = { baseX: 2.05, baseScale: 1.0 };

    function syncLayoutScale() {
        const w = container.clientWidth || window.innerWidth;
        const h = container.clientHeight || window.innerHeight;
        renderer.setSize(w, h, false);
        camera.aspect = w / Math.max(h, 1);

        if (w >= 1024) {
            layoutState.baseX = 2.05;
            layoutState.baseScale = 1.0;
        } else {
            layoutState.baseX = 0;
            layoutState.baseScale = 0.72;
        }

        heroGroup.position.x = layoutState.baseX;
        heroGroup.scale.setScalar(layoutState.baseScale);
        camera.updateProjectionMatrix();
    }
    syncLayoutScale();

    const resizeObserver = new ResizeObserver(() => syncLayoutScale());
    resizeObserver.observe(container);

    const themeObserver = new MutationObserver(() => {
        const dark = isDarkMode();
        const cols = getPaletteSet();
        constMat.uniforms.uColorA.value.copy(cols[0]);
        constMat.uniforms.uColorB.value.copy(cols[1]);
        constMat.uniforms.uColorC.value.copy(cols[2]);
        constMat.uniforms.uAlpha.value = dark ? 0.92 : 0.72;
        constMat.blending = dark ? THREE.AdditiveBlending : THREE.NormalBlending;
        constMat.needsUpdate = true;

        ringMatOuter.opacity = dark ? 0.2 : 0.26;
        ringMatInner.color.setHex(dark ? 0x94a3b8 : 0x475569);
        ringMatInner.opacity = dark ? 0.12 : 0.18;

        if (prefersReducedMotion) {
            renderer.render(scene, camera);
        }
    });
    themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

    // Damped pointer parallax + bidirectional scroll state
    const pointerTarget = { x: 0, y: 0 };
    const pointerCurrent = { x: 0, y: 0 };
    let scrollTarget = 0;
    let scrollCurrent = 0;

    const readScrollProgress = () => {
        const maxScroll = Math.max(document.documentElement.scrollHeight - window.innerHeight, 1);
        scrollTarget = THREE.MathUtils.clamp(window.scrollY / maxScroll, 0, 1);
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
        const targetRotY = elapsed * 0.09 + pointerCurrent.x * 0.42 + scrollCurrent * Math.PI * 1.45;
        const targetRotX = Math.sin(elapsed * 0.28) * 0.09 + pointerCurrent.y * 0.24 - scrollCurrent * 0.35;
        const targetRotZ = scrollCurrent * 0.25;

        heroGroup.rotation.y = THREE.MathUtils.lerp(heroGroup.rotation.y, targetRotY, 0.08);
        heroGroup.rotation.x = THREE.MathUtils.lerp(heroGroup.rotation.x, targetRotX, 0.08);
        heroGroup.rotation.z = THREE.MathUtils.lerp(heroGroup.rotation.z, targetRotZ, 0.08);

        // Centered cleanly behind lower sections, glides right back into hero split on scroll-up
        const targetX = layoutState.baseX * (1 - THREE.MathUtils.smoothstep(scrollCurrent, 0.0, 0.42));
        const idleY = Math.sin(elapsed * 0.42) * 0.1;
        heroGroup.position.x = THREE.MathUtils.lerp(heroGroup.position.x, targetX, 0.08);
        heroGroup.position.y = THREE.MathUtils.lerp(heroGroup.position.y, idleY, 0.08);

        const targetScale = layoutState.baseScale * (1 + Math.sin(scrollCurrent * Math.PI) * 0.16);
        heroGroup.scale.setScalar(THREE.MathUtils.lerp(heroGroup.scale.x, targetScale, 0.08));

        const camZ = 9.6 - Math.sin(scrollCurrent * Math.PI) * 1.1;
        camera.position.z = THREE.MathUtils.lerp(camera.position.z, camZ, 0.08);

        orbitRingA.rotation.z = elapsed * 0.08 + scrollCurrent * 1.8;
        orbitRingB.rotation.z = -elapsed * 0.1 - scrollCurrent * 1.4;

        constMat.uniforms.uTime.value = elapsed;
        constMat.uniforms.uScroll.value = scrollCurrent;
        constMat.uniforms.uPointer.value.set(pointerCurrent.x, pointerCurrent.y);

        renderer.render(scene, camera);
    }

    if (prefersReducedMotion) {
        heroGroup.rotation.set(0.14, -0.35, 0);
        renderer.render(scene, camera);
    } else {
        renderer.setAnimationLoop(() => {
            if (!isVisible || document.hidden) {
                return;
            }
            timer.update();
            pointerCurrent.x = THREE.MathUtils.lerp(pointerCurrent.x, pointerTarget.x, 0.06);
            pointerCurrent.y = THREE.MathUtils.lerp(pointerCurrent.y, pointerTarget.y, 0.06);
            scrollCurrent = THREE.MathUtils.lerp(scrollCurrent, scrollTarget, 0.085);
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
