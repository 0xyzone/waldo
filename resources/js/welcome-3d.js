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
    renderer.toneMappingExposure = 1.28;
    renderer.setClearColor(0x000000, 0);

    const scene = new THREE.Scene();

    const width = container.clientWidth || window.innerWidth;
    const height = container.clientHeight || window.innerHeight;
    const camera = new THREE.PerspectiveCamera(42, width / Math.max(height, 1), 0.1, 100);
    camera.position.set(0, 0, 9.4);

    const isDarkMode = () => document.documentElement.classList.contains('dark');

    const darkPalette = isLocal
        ? [new THREE.Color('#38bdf8'), new THREE.Color('#60a5fa'), new THREE.Color('#e0f2fe')]
        : [new THREE.Color('#ff5e3a'), new THREE.Color('#fb923c'), new THREE.Color('#fef08a')];

    const lightPalette = isLocal
        ? [new THREE.Color('#0284c7'), new THREE.Color('#1d4ed8'), new THREE.Color('#0ea5e9')]
        : [new THREE.Color('#c2410c'), new THREE.Color('#ea580c'), new THREE.Color('#f59e0b')];

    const heroGroup = new THREE.Group();
    scene.add(heroGroup);

    const disposables = [];

    // -------------------------------------------------------------------------
    // GPU-Morphed 6,400-Particle Structured Constellation
    // Hero (scroll=0): Dual-Spiral Geodesic Core + Dense Triple Saturnian Disk
    // Mid (scroll=0.5): Sweeping Ribbed Torus Vortex
    // End (scroll=1.0): Concentric Architectural Portal Ring
    // -------------------------------------------------------------------------
    const COUNT = 6400;
    const posHero = new Float32Array(COUNT * 3);
    const posTorus = new Float32Array(COUNT * 3);
    const posPortal = new Float32Array(COUNT * 3);
    const seeds = new Float32Array(COUNT * 3); // [size, phase, colorMix]

    const goldenAngle = Math.PI * (3 - Math.sqrt(5));
    const coreCount = Math.floor(COUNT * 0.52);

    for (let i = 0; i < COUNT; i++) {
        const i3 = i * 3;
        const randA = Math.random();
        const randB = Math.random();
        const randC = Math.random();

        // ---- Target A: Structured Spiral Core + Tilted Orbital Disk ----
        if (i < coreCount) {
            // Layer 6 spiral meridian streams on sphere for clear sculptural form
            const t = i / coreCount;
            const y = 1 - t * 2;
            const rAtY = Math.sqrt(Math.max(0, 1 - y * y));
            const arm = i % 6;
            const theta = goldenAngle * i + arm * ((Math.PI * 2) / 6) + y * 1.45;
            const radialShell = 2.08 + (randA - 0.5) * 0.14;

            posHero[i3] = Math.cos(theta) * rAtY * radialShell;
            posHero[i3 + 1] = y * radialShell;
            posHero[i3 + 2] = Math.sin(theta) * rAtY * radialShell;
        } else {
            const ringFrac = (i - coreCount) / (COUNT - coreCount);
            const band = i % 3;
            const bandRadius = 2.68 + band * 0.48 + (randA - 0.5) * 0.18;
            const spiralArms = 2;
            const angle = ringFrac * Math.PI * 2 * (3 + band) + (i % spiralArms) * Math.PI;

            const rx = Math.cos(angle) * bandRadius;
            const ry = (randC - 0.5) * 0.08 + Math.sin(angle * 3) * 0.05;
            const rz = Math.sin(angle) * bandRadius;

            // Balanced tilt so rings open cleanly across view (never edge-on slash!)
            const tiltX = 0.72;
            const tiltZ = -0.32;
            const y1 = ry * Math.cos(tiltX) - rz * Math.sin(tiltX);
            const z1 = rz * Math.cos(tiltX) + ry * Math.sin(tiltX);
            const x2 = rx * Math.cos(tiltZ) - y1 * Math.sin(tiltZ);
            const y2 = y1 * Math.cos(tiltZ) + rx * Math.sin(tiltZ);

            posHero[i3] = x2;
            posHero[i3 + 1] = y2;
            posHero[i3 + 2] = z1;
        }

        // ---- Target B: Sculpted Torus-Helix Ribbon ----
        const strand = i % 8;
        const u = (i / COUNT) * Math.PI * 2 * 10 + strand * 0.785;
        const v = (i / COUNT) * Math.PI * 2 + (randA - 0.5) * 0.22;
        const R = 2.6;
        const r = 0.72 + (randB - 0.5) * 0.16;
        posTorus[i3] = (R + r * Math.cos(v)) * Math.cos(u * 0.2);
        posTorus[i3 + 1] = (R + r * Math.cos(v)) * Math.sin(u * 0.2) * 0.74 + Math.sin(u * 0.4) * 0.35;
        posTorus[i3 + 2] = r * Math.sin(v) + Math.cos(u * 0.2) * 0.35;

        // ---- Target C: Expanding Portal Mandala ----
        const pRing = i % 5;
        const pAngle = (i / COUNT) * Math.PI * 2 * (4 + pRing);
        const pRadius = 1.65 + pRing * 0.58 + (randA - 0.5) * 0.14;
        posPortal[i3] = Math.cos(pAngle) * pRadius;
        posPortal[i3 + 1] = Math.sin(pAngle * 2) * 0.38 + (randB - 0.5) * 0.25;
        posPortal[i3 + 2] = Math.sin(pAngle) * pRadius * 0.52 - 0.35;

        // Weight 15% of points as bright larger hero nodes, rest crisp pinpoint star dust
        const isHeroNode = randC > 0.85;
        seeds[i3] = isHeroNode ? 1.7 + randA * 1.45 : 0.68 + randA * 0.95;
        seeds[i3 + 1] = randB * Math.PI * 2;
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
            uAlpha: { value: isDarkMode() ? 0.98 : 0.86 },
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

                // Subtle organic wave drift along surface
                float breath = sin(uTime * 0.85 + phase + morphed.y * 1.15) * 0.075;
                vec3 radialDir = normalize(morphed + vec3(0.0001));
                morphed += radialDir * breath;

                // Smooth interactive pointer ripple
                vec2 ptrXY = vec2(uPointer.x * 2.2, -uPointer.y * 1.6);
                float distPointer = length(morphed.xy - ptrXY);
                morphed += radialDir * smoothstep(2.4, 0.0, distPointer) * 0.28;

                vec4 mvPosition = modelViewMatrix * vec4(morphed, 1.0);
                gl_Position = projectionMatrix * mvPosition;

                float perspectiveScale = 76.0 / max(-mvPosition.z, 1.5);
                gl_PointSize = clamp(sizeSeed * uPixelRatio * perspectiveScale, 3.0, 26.0);

                vMix = aSeed.z;
                vTwinkle = 0.72 + 0.28 * sin(uTime * 1.6 + phase * 3.0);
                vDepth = mix(0.45, 1.0, smoothstep(-14.5, -5.5, mvPosition.z));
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

                // Luminous star core + atmospheric radial corona
                float core = exp(-d * 6.8);
                float halo = pow(max(0.0, 1.0 - d * 2.0), 2.1) * 0.72;
                float intensity = min(1.2, core + halo);
                float alpha = intensity * vTwinkle * vDepth * uAlpha;

                vec3 baseColor = vMix < 0.5
                    ? mix(uColorA, uColorB, vMix * 2.0)
                    : mix(uColorB, uColorC, (vMix - 0.5) * 2.0);

                vec3 finalColor = mix(baseColor, vec3(1.0), core * 0.55);

                gl_FragColor = vec4(finalColor, alpha);
                #include <tonemapping_fragment>
                #include <colorspace_fragment>
            }
        `,
    });

    const constellation = new THREE.Points(constellationGeo, constMat);
    heroGroup.add(constellation);

    // Subtle atmospheric backlit radial aura behind core sphere (zero sharp geometry)
    const auraGeo = new THREE.PlaneGeometry(7.2, 7.2);
    const auraMat = new THREE.ShaderMaterial({
        transparent: true,
        depthWrite: false,
        blending: isDarkMode() ? THREE.AdditiveBlending : THREE.NormalBlending,
        uniforms: {
            uColor: { value: activeColors[0].clone() },
            uAlpha: { value: isDarkMode() ? 0.22 : 0.1 },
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
                float glow = exp(-d * d * 3.8) * uAlpha;
                gl_FragColor = vec4(uColor, glow);
                #include <tonemapping_fragment>
                #include <colorspace_fragment>
            }
        `,
    });
    const auraMesh = new THREE.Mesh(auraGeo, auraMat);
    auraMesh.position.z = -1.2;
    heroGroup.add(auraMesh);

    // Delicate inner geodesic wireframe skeleton (ultra-low opacity architectural frame)
    const geoLattice = new THREE.EdgesGeometry(new THREE.IcosahedronGeometry(2.04, 1), 1);
    const latticeMat = new THREE.LineBasicMaterial({
        color: isLocal ? 0x38bdf8 : 0xf97316,
        transparent: true,
        opacity: isDarkMode() ? 0.14 : 0.18,
    });
    const latticeLines = new THREE.LineSegments(geoLattice, latticeMat);
    heroGroup.add(latticeLines);

    // Slim 3D tilted orbital torus ring (zero flat 1px slash artifacts)
    const outerRingGeo = new THREE.TorusGeometry(3.72, 0.009, 6, 140);
    const outerRingMat = new THREE.MeshBasicMaterial({
        color: isLocal ? 0x38bdf8 : 0xf97316,
        transparent: true,
        opacity: isDarkMode() ? 0.28 : 0.3,
    });
    const outerRing = new THREE.Mesh(outerRingGeo, outerRingMat);
    outerRing.rotation.set(0.95, 0.16, -0.32);
    heroGroup.add(outerRing);

    disposables.push(
        constellationGeo,
        constMat,
        auraGeo,
        auraMat,
        geoLattice,
        latticeMat,
        outerRingGeo,
        outerRingMat,
    );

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
        constMat.uniforms.uAlpha.value = dark ? 0.98 : 0.86;
        constMat.blending = dark ? THREE.AdditiveBlending : THREE.NormalBlending;
        constMat.needsUpdate = true;

        auraMat.uniforms.uColor.value.copy(cols[0]);
        auraMat.uniforms.uAlpha.value = dark ? 0.22 : 0.1;
        auraMat.blending = dark ? THREE.AdditiveBlending : THREE.NormalBlending;
        auraMat.needsUpdate = true;

        latticeMat.opacity = dark ? 0.14 : 0.18;
        outerRingMat.opacity = dark ? 0.24 : 0.28;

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
        const targetRotY = elapsed * 0.11 + pointerCurrent.x * 0.44 + scrollCurrent * Math.PI * 1.5;
        const targetRotX = Math.sin(elapsed * 0.3) * 0.1 + pointerCurrent.y * 0.26 - scrollCurrent * 0.38;
        const targetRotZ = scrollCurrent * 0.24;

        heroGroup.rotation.y = THREE.MathUtils.lerp(heroGroup.rotation.y, targetRotY, 0.08);
        heroGroup.rotation.x = THREE.MathUtils.lerp(heroGroup.rotation.x, targetRotX, 0.08);
        heroGroup.rotation.z = THREE.MathUtils.lerp(heroGroup.rotation.z, targetRotZ, 0.08);

        // Counter-rotate aura & outer ring cleanly
        auraMesh.quaternion.copy(heroGroup.quaternion).invert();

        const latticeScale = 1 - THREE.MathUtils.smoothstep(scrollCurrent, 0.05, 0.45) * 0.65;
        latticeLines.scale.setScalar(Math.max(0.01, latticeScale));
        latticeMat.opacity = (isDarkMode() ? 0.14 : 0.18) * latticeScale;
        latticeLines.rotation.y = -elapsed * 0.08;

        const targetX = layoutState.baseX * (1 - THREE.MathUtils.smoothstep(scrollCurrent, 0.0, 0.42));
        const idleY = Math.sin(elapsed * 0.44) * 0.1;
        heroGroup.position.x = THREE.MathUtils.lerp(heroGroup.position.x, targetX, 0.08);
        heroGroup.position.y = THREE.MathUtils.lerp(heroGroup.position.y, idleY, 0.08);

        const targetScale = layoutState.baseScale * (1 + Math.sin(scrollCurrent * Math.PI) * 0.16);
        heroGroup.scale.setScalar(THREE.MathUtils.lerp(heroGroup.scale.x, targetScale, 0.08));

        const camZ = 9.4 - Math.sin(scrollCurrent * Math.PI) * 1.0;
        camera.position.z = THREE.MathUtils.lerp(camera.position.z, camZ, 0.08);

        outerRing.rotation.z = -0.32 + elapsed * 0.06 + scrollCurrent * 1.4;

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
