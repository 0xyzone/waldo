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
    camera.position.set(0, 0.15, 9.6);

    const isDarkMode = () => document.documentElement.classList.contains('dark');

    // Environment-synchronized palettes matching public/img/logo.png & logo-http.png
    const palette = isLocal
        ? {
              top: new THREE.Color('#3bd8ed'),
              mid: new THREE.Color('#3a98f7'),
              bot: new THREE.Color('#0933fd'),
              accentLight: 0x38bdf8,
              fillLight: 0x2563eb,
              wireHex: 0x38bdf8,
              particleRgb: new THREE.Color('#38bdf8'),
          }
        : {
              top: new THREE.Color('#ed4f3b'),
              mid: new THREE.Color('#f79a3b'),
              bot: new THREE.Color('#fdd40a'),
              accentLight: 0xf97316,
              fillLight: 0xfacc15,
              wireHex: 0xf97316,
              particleRgb: new THREE.Color('#fb923c'),
          };

    // Sculptural 3-point lighting rig
    const ambientLight = new THREE.AmbientLight(0xffffff, isDarkMode() ? 0.65 : 0.95);
    const keyLight = new THREE.DirectionalLight(0xffffff, 2.4);
    keyLight.position.set(4.5, 6, 7);
    const rimLight = new THREE.PointLight(palette.accentLight, 55, 22, 2);
    rimLight.position.set(-4.5, 2.5, 4.5);
    const bottomBounce = new THREE.PointLight(palette.fillLight, 40, 20, 2);
    bottomBounce.position.set(3.5, -3.5, 4);
    scene.add(ambientLight, keyLight, rimLight, bottomBounce);

    const heroGroup = new THREE.Group();
    scene.add(heroGroup);

    // Apply vertical color gradient along ribbon Y coordinate
    function applyVerticalGradient(geometry) {
        const pos = geometry.attributes.position;
        const colors = new Float32Array(pos.count * 3);
        const temp = new THREE.Color();

        for (let i = 0; i < pos.count; i++) {
            const y = pos.getY(i);
            const t = THREE.MathUtils.clamp((1.95 - y) / 3.9, 0, 1);
            if (t < 0.5) {
                temp.copy(palette.top).lerp(palette.mid, t * 2);
            } else {
                temp.copy(palette.mid).lerp(palette.bot, (t - 0.5) * 2);
            }
            colors[i * 3] = temp.r;
            colors[i * 3 + 1] = temp.g;
            colors[i * 3 + 2] = temp.b;
        }

        geometry.setAttribute('color', new THREE.BufferAttribute(colors, 3));
    }

    const ribbonMaterial = new THREE.MeshPhysicalMaterial({
        vertexColors: true,
        metalness: 0.18,
        roughness: 0.16,
        clearcoat: 1.0,
        clearcoatRoughness: 0.12,
        sheen: 0.35,
        sheenRoughness: 0.3,
    });

    // Build true 3D interwoven 4-ribbon folded W matching public/img/logo*.png
    const wSpecs = [
        [
            new THREE.Vector3(-2.85, 1.55, -0.32),
            new THREE.Vector3(-2.05, 0.18, 0.14),
            new THREE.Vector3(-1.42, -1.42, 0.34),
        ],
        [
            new THREE.Vector3(-1.42, -1.42, -0.26),
            new THREE.Vector3(-0.78, 0.18, 0.24),
            new THREE.Vector3(0.0, 1.55, 0.32),
        ],
        [
            new THREE.Vector3(0.0, 1.55, -0.32),
            new THREE.Vector3(0.78, 0.18, 0.24),
            new THREE.Vector3(1.42, -1.42, -0.26),
        ],
        [
            new THREE.Vector3(1.42, -1.42, 0.34),
            new THREE.Vector3(2.05, 0.18, 0.14),
            new THREE.Vector3(2.85, 1.55, -0.32),
        ],
    ];

    const disposables = [];

    const ribbonMeshes = wSpecs.map((pts) => {
        const curve = new THREE.CatmullRomCurve3(pts, false, 'catmullrom', 0.45);
        const tubeGeo = new THREE.TubeGeometry(curve, 72, 0.46, 28, false);
        applyVerticalGradient(tubeGeo);

        const capGeo = new THREE.SphereGeometry(0.46, 24, 24);
        const startCapGeo = capGeo.clone();
        startCapGeo.translate(pts[0].x, pts[0].y, pts[0].z);
        applyVerticalGradient(startCapGeo);

        const endCapGeo = capGeo.clone();
        const last = pts[pts.length - 1];
        endCapGeo.translate(last.x, last.y, last.z);
        applyVerticalGradient(endCapGeo);
        capGeo.dispose();

        const ribbonGroup = new THREE.Group();
        const tubeMesh = new THREE.Mesh(tubeGeo, ribbonMaterial);
        const capA = new THREE.Mesh(startCapGeo, ribbonMaterial);
        const capB = new THREE.Mesh(endCapGeo, ribbonMaterial);
        ribbonGroup.add(tubeMesh, capA, capB);
        heroGroup.add(ribbonGroup);

        disposables.push(tubeGeo, startCapGeo, endCapGeo);
        return ribbonGroup;
    });

    // Architectural orbital wire rings framing the sculpture
    const ringMatA = new THREE.LineBasicMaterial({
        color: palette.wireHex,
        transparent: true,
        opacity: isDarkMode() ? 0.24 : 0.3,
    });
    const ringMatB = new THREE.LineBasicMaterial({
        color: isDarkMode() ? 0x94a3b8 : 0x475569,
        transparent: true,
        opacity: isDarkMode() ? 0.14 : 0.18,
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

    const orbitOuter = createOrbitLoop(4.35, 128, ringMatA, Math.PI * 0.38, -0.25);
    const orbitInner = createOrbitLoop(3.55, 112, ringMatB, -Math.PI * 0.32, 0.35);
    heroGroup.add(orbitOuter, orbitInner);

    // Subtle soft glowing spatial dust field using custom anti-aliased shader
    const particleCount = 160;
    const pPositions = new Float32Array(particleCount * 3);
    const pScales = new Float32Array(particleCount);
    for (let i = 0; i < particleCount; i++) {
        pPositions[i * 3] = (Math.random() - 0.5) * 16;
        pPositions[i * 3 + 1] = (Math.random() - 0.5) * 10;
        pPositions[i * 3 + 2] = (Math.random() - 0.5) * 8 - 1.5;
        pScales[i] = 0.6 + Math.random() * 1.4;
    }

    const particleGeo = new THREE.BufferGeometry();
    particleGeo.setAttribute('position', new THREE.BufferAttribute(pPositions, 3));
    particleGeo.setAttribute('aScale', new THREE.BufferAttribute(pScales, 1));

    const particleMat = new THREE.ShaderMaterial({
        transparent: true,
        depthWrite: false,
        blending: THREE.AdditiveBlending,
        uniforms: {
            uTime: { value: 0 },
            uPixelRatio: { value: renderer.getPixelRatio() },
            uColor: { value: palette.particleRgb },
            uAlpha: { value: isDarkMode() ? 0.55 : 0.32 },
        },
        vertexShader: /* glsl */ `
            attribute float aScale;
            uniform float uTime;
            uniform float uPixelRatio;
            void main() {
                vec3 p = position;
                p.y += sin(uTime * 0.45 + p.x * 0.7) * 0.18;
                vec4 mv = modelViewMatrix * vec4(p, 1.0);
                gl_Position = projectionMatrix * mv;
                gl_PointSize = aScale * 18.0 * uPixelRatio * (1.0 / -mv.z);
            }
        `,
        fragmentShader: /* glsl */ `
            uniform vec3 uColor;
            uniform float uAlpha;
            void main() {
                float d = distance(gl_PointCoord, vec2(0.5));
                if (d > 0.5) discard;
                float strength = pow(1.0 - d * 2.0, 2.2);
                gl_FragColor = vec4(uColor, strength * uAlpha);
            }
        `,
    });

    const particles = new THREE.Points(particleGeo, particleMat);
    scene.add(particles);
    disposables.push(particleGeo, particleMat, ribbonMaterial, ringMatA, ringMatB);

    // Responsive positioning for split vs centered layout
    function syncLayoutScale() {
        const w = container.clientWidth || window.innerWidth;
        const h = container.clientHeight || window.innerHeight;
        renderer.setSize(w, h, false);
        camera.aspect = w / Math.max(h, 1);

        if (w >= 1024) {
            heroGroup.position.set(2.15, 0.05, 0);
            heroGroup.scale.setScalar(0.95);
        } else {
            heroGroup.position.set(0, -0.35, -0.8);
            heroGroup.scale.setScalar(0.72);
        }

        camera.updateProjectionMatrix();
    }
    syncLayoutScale();

    const resizeObserver = new ResizeObserver(() => syncLayoutScale());
    resizeObserver.observe(container);

    // Theme observer for dark/light transitions
    const themeObserver = new MutationObserver(() => {
        const dark = isDarkMode();
        ambientLight.intensity = dark ? 0.65 : 0.95;
        ringMatA.opacity = dark ? 0.24 : 0.34;
        ringMatB.color.setHex(dark ? 0x94a3b8 : 0x475569);
        ringMatB.opacity = dark ? 0.14 : 0.2;
        particleMat.uniforms.uAlpha.value = dark ? 0.55 : 0.28;
        if (prefersReducedMotion) {
            renderer.render(scene, camera);
        }
    });
    themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

    // Damped pointer parallax
    const pointerTarget = { x: 0, y: 0 };
    const pointerCurrent = { x: 0, y: 0 };
    const onPointerMove = (e) => {
        pointerTarget.x = (e.clientX / Math.max(window.innerWidth, 1) - 0.5) * 2;
        pointerTarget.y = (e.clientY / Math.max(window.innerHeight, 1) - 0.5) * 2;
    };
    window.addEventListener('pointermove', onPointerMove, { passive: true });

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
        const baseY = Math.sin(elapsed * 0.42) * 0.14;
        const targetRotY = pointerCurrent.x * 0.34 + Math.sin(elapsed * 0.28) * 0.16;
        const targetRotX = pointerCurrent.y * 0.18 + Math.cos(elapsed * 0.34) * 0.08;

        heroGroup.rotation.y = THREE.MathUtils.lerp(heroGroup.rotation.y, targetRotY, 0.08);
        heroGroup.rotation.x = THREE.MathUtils.lerp(heroGroup.rotation.x, targetRotX, 0.08);
        heroGroup.position.y += (baseY - heroGroup.position.y) * 0.05;

        ribbonMeshes.forEach((mesh, idx) => {
            mesh.position.z = Math.sin(elapsed * 1.15 - idx * 0.65) * 0.09;
        });

        orbitOuter.rotation.z = elapsed * 0.08;
        orbitInner.rotation.z = -elapsed * 0.11;
        particles.rotation.y = elapsed * 0.03;
        particleMat.uniforms.uTime.value = elapsed;

        renderer.render(scene, camera);
    }

    if (prefersReducedMotion) {
        heroGroup.rotation.set(0.08, -0.22, 0);
        renderer.render(scene, camera);
    } else {
        renderer.setAnimationLoop(() => {
            if (!isVisible) {
                return;
            }
            timer.update();
            pointerCurrent.x = THREE.MathUtils.lerp(pointerCurrent.x, pointerTarget.x, 0.06);
            pointerCurrent.y = THREE.MathUtils.lerp(pointerCurrent.y, pointerTarget.y, 0.06);
            renderFrame(timer.getElapsed());
        });
    }

    window.addEventListener('beforeunload', () => {
        renderer.setAnimationLoop(null);
        resizeObserver.disconnect();
        themeObserver.disconnect();
        visObserver.disconnect();
        window.removeEventListener('pointermove', onPointerMove);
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
