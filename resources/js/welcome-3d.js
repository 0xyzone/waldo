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
    renderer.toneMappingExposure = 1.18;
    renderer.setClearColor(0x000000, 0);

    const scene = new THREE.Scene();

    const width = container.clientWidth || window.innerWidth;
    const height = container.clientHeight || window.innerHeight;
    const camera = new THREE.PerspectiveCamera(40, width / Math.max(height, 1), 0.1, 100);
    camera.position.set(0, 0.1, 9.8);

    const isDarkMode = () => document.documentElement.classList.contains('dark');

    // Environment-synchronized architectural color palettes
    const palette = isLocal
        ? {
              top: new THREE.Color('#3bd8ed'),
              mid: new THREE.Color('#2563eb'),
              bot: new THREE.Color('#0ea5e9'),
              edgeHex: 0x7dd3fc,
              accentLight: 0x38bdf8,
              fillLight: 0x1d4ed8,
              wireHex: 0x38bdf8,
              particleRgb: new THREE.Color('#38bdf8'),
          }
        : {
              top: new THREE.Color('#ff5e3a'),
              mid: new THREE.Color('#f97316'),
              bot: new THREE.Color('#facc15'),
              edgeHex: 0xfdba74,
              accentLight: 0xf97316,
              fillLight: 0xfacc15,
              wireHex: 0xf97316,
              particleRgb: new THREE.Color('#fb923c'),
          };

    // High-contrast architectural 3-point lighting to sharpen flat prism facets
    const ambientLight = new THREE.AmbientLight(0xffffff, isDarkMode() ? 0.52 : 0.85);
    const keyLight = new THREE.DirectionalLight(0xffffff, 2.8);
    keyLight.position.set(5, 7, 6);
    const rimLight = new THREE.DirectionalLight(palette.accentLight, 2.2);
    rimLight.position.set(-6, -2, 4);
    const fillPoint = new THREE.PointLight(palette.fillLight, 38, 22, 2);
    fillPoint.position.set(3.5, -3.5, 4.2);
    scene.add(ambientLight, keyLight, rimLight, fillPoint);

    const heroGroup = new THREE.Group();
    scene.add(heroGroup);

    const disposables = [];

    function applyVerticalGradient(geometry) {
        const pos = geometry.attributes.position;
        const colors = new Float32Array(pos.count * 3);
        const temp = new THREE.Color();

        for (let i = 0; i < pos.count; i++) {
            const y = pos.getY(i);
            const t = THREE.MathUtils.clamp((1.65 - y) / 3.3, 0, 1);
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

    // Build sharp faceted chamfered blade extruded from 4 angular corners (zero tubes/spheres)
    function createFacetedBladeGeometry(corners) {
        const shape = new THREE.Shape();
        shape.moveTo(corners[0][0], corners[0][1]);
        for (let i = 1; i < corners.length; i++) {
            shape.lineTo(corners[i][0], corners[i][1]);
        }
        shape.closePath();

        const geometry = new THREE.ExtrudeGeometry(shape, {
            depth: 0.16,
            steps: 1,
            bevelEnabled: true,
            bevelThickness: 0.065,
            bevelSize: 0.055,
            bevelSegments: 1,
        });

        geometry.translate(0, 0, -0.08);
        geometry.computeVertexNormals();
        applyVerticalGradient(geometry);
        return geometry;
    }

    const bladeMaterial = new THREE.MeshPhysicalMaterial({
        vertexColors: true,
        flatShading: true,
        metalness: 0.42,
        roughness: 0.14,
        clearcoat: 1.0,
        clearcoatRoughness: 0.08,
        reflectivity: 0.95,
    });

    const bladeEdgeMaterial = new THREE.LineBasicMaterial({
        color: palette.edgeHex,
        transparent: true,
        opacity: isDarkMode() ? 0.72 : 0.45,
    });

    // Dark obsidian inner-structural core framing
    const innerCoreMaterial = new THREE.MeshStandardMaterial({
        color: isDarkMode() ? 0x090c14 : 0x1e293b,
        metalness: 0.78,
        roughness: 0.28,
        flatShading: true,
    });

    // 4 interwoven razor-cut prism blades forming the folded W silhouette
    const bladeDefs = [
        {
            corners: [[-2.9, 1.55], [-2.12, 1.55], [-1.08, -1.45], [-1.86, -1.45]],
            zBase: 0.24,
            rotY: -0.08,
            spreadDir: -1.5,
        },
        {
            corners: [[-1.82, -1.45], [-1.04, -1.45], [0.36, 1.55], [-0.42, 1.55]],
            zBase: -0.18,
            rotY: 0.08,
            spreadDir: -0.5,
        },
        {
            corners: [[-0.36, 1.55], [0.42, 1.55], [1.82, -1.45], [1.04, -1.45]],
            zBase: 0.18,
            rotY: -0.08,
            spreadDir: 0.5,
        },
        {
            corners: [[1.08, -1.45], [1.86, -1.45], [2.9, 1.55], [2.12, 1.55]],
            zBase: -0.24,
            rotY: 0.08,
            spreadDir: 1.5,
        },
    ];

    const bladeUnits = bladeDefs.map((def) => {
        const bladeGeo = createFacetedBladeGeometry(def.corners);
        const edgeGeo = new THREE.EdgesGeometry(bladeGeo, 18);

        // Recessed shadow backing fin for knife-edge architectural depth
        const spineGeo = createFacetedBladeGeometry(def.corners);
        spineGeo.scale(0.96, 0.96, 0.55);

        const group = new THREE.Group();
        const mesh = new THREE.Mesh(bladeGeo, bladeMaterial);
        const edgeLines = new THREE.LineSegments(edgeGeo, bladeEdgeMaterial);
        const spineMesh = new THREE.Mesh(spineGeo, innerCoreMaterial);
        spineMesh.position.z = -0.11;

        group.add(mesh, edgeLines, spineMesh);
        group.position.z = def.zBase;
        group.rotation.y = def.rotY;
        heroGroup.add(group);

        disposables.push(bladeGeo, edgeGeo, spineGeo);
        return {
            group,
            baseZ: def.zBase,
            baseRotY: def.rotY,
            spreadDir: def.spreadDir,
        };
    });

    // Precision architectural polygon reticle frames
    const frameMatPrimary = new THREE.LineBasicMaterial({
        color: palette.wireHex,
        transparent: true,
        opacity: isDarkMode() ? 0.28 : 0.35,
    });
    const frameMatSecondary = new THREE.LineBasicMaterial({
        color: isDarkMode() ? 0x94a3b8 : 0x475569,
        transparent: true,
        opacity: isDarkMode() ? 0.16 : 0.22,
    });

    function createPolygonFrame(radius, sides, material, rx, ry) {
        const pts = [];
        for (let i = 0; i <= sides; i++) {
            const a = (i / sides) * Math.PI * 2;
            pts.push(new THREE.Vector3(Math.cos(a) * radius, Math.sin(a) * radius, 0));
        }
        const geo = new THREE.BufferGeometry().setFromPoints(pts);
        const line = new THREE.Line(geo, material);
        line.rotation.set(rx, ry, 0);
        disposables.push(geo);
        return line;
    }

    const reticleHexOuter = createPolygonFrame(4.3, 6, frameMatPrimary, Math.PI * 0.36, -0.22);
    const reticleOctInner = createPolygonFrame(3.45, 8, frameMatSecondary, -Math.PI * 0.3, 0.28);
    heroGroup.add(reticleHexOuter, reticleOctInner);

    // Instanced floating micro crystal octahedron shards (single draw call)
    const shardGeo = new THREE.OctahedronGeometry(0.085, 0);
    const shardMat = new THREE.MeshStandardMaterial({
        color: palette.accentLight,
        metalness: 0.7,
        roughness: 0.2,
        flatShading: true,
    });
    const shardCount = 18;
    const shards = new THREE.InstancedMesh(shardGeo, shardMat, shardCount);
    const shardDummy = new THREE.Object3D();
    const shardMeta = [];
    for (let i = 0; i < shardCount; i++) {
        const angle = (i / shardCount) * Math.PI * 2;
        const radius = 2.9 + (i % 3) * 0.75;
        const yOff = ((i % 5) - 2) * 0.65;
        shardMeta.push({ angle, radius, yOff, speed: 0.18 + (i % 4) * 0.06, scale: 0.65 + (i % 3) * 0.4 });
        shardDummy.position.set(Math.cos(angle) * radius, yOff, Math.sin(angle) * radius * 0.55);
        shardDummy.updateMatrix();
        shards.setMatrixAt(i, shardDummy.matrix);
    }
    shards.instanceMatrix.needsUpdate = true;
    heroGroup.add(shards);

    // Subtle crisp point cloud field with circular shader falloff
    const particleCount = 130;
    const pPositions = new Float32Array(particleCount * 3);
    const pScales = new Float32Array(particleCount);
    for (let i = 0; i < particleCount; i++) {
        pPositions[i * 3] = (Math.random() - 0.5) * 16;
        pPositions[i * 3 + 1] = (Math.random() - 0.5) * 10;
        pPositions[i * 3 + 2] = (Math.random() - 0.5) * 7 - 1.8;
        pScales[i] = 0.5 + Math.random() * 1.1;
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
            uAlpha: { value: isDarkMode() ? 0.45 : 0.24 },
        },
        vertexShader: /* glsl */ `
            attribute float aScale;
            uniform float uTime;
            uniform float uPixelRatio;
            void main() {
                vec3 p = position;
                p.y += sin(uTime * 0.35 + p.x * 0.6) * 0.14;
                vec4 mv = modelViewMatrix * vec4(p, 1.0);
                gl_Position = projectionMatrix * mv;
                gl_PointSize = aScale * 14.0 * uPixelRatio * (1.0 / -mv.z);
            }
        `,
        fragmentShader: /* glsl */ `
            uniform vec3 uColor;
            uniform float uAlpha;
            void main() {
                float d = distance(gl_PointCoord, vec2(0.5));
                if (d > 0.5) discard;
                float strength = pow(1.0 - d * 2.0, 2.4);
                gl_FragColor = vec4(uColor, strength * uAlpha);
            }
        `,
    });

    const particles = new THREE.Points(particleGeo, particleMat);
    scene.add(particles);

    disposables.push(
        shardGeo,
        shardMat,
        particleGeo,
        particleMat,
        bladeMaterial,
        bladeEdgeMaterial,
        innerCoreMaterial,
        frameMatPrimary,
        frameMatSecondary,
    );

    const layoutState = { baseX: 2.15, baseScale: 0.96 };

    function syncLayoutScale() {
        const w = container.clientWidth || window.innerWidth;
        const h = container.clientHeight || window.innerHeight;
        renderer.setSize(w, h, false);
        camera.aspect = w / Math.max(h, 1);

        if (w >= 1024) {
            layoutState.baseX = 2.15;
            layoutState.baseScale = 0.96;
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
        ambientLight.intensity = dark ? 0.52 : 0.85;
        bladeEdgeMaterial.opacity = dark ? 0.72 : 0.45;
        innerCoreMaterial.color.setHex(dark ? 0x090c14 : 0x1e293b);
        frameMatPrimary.opacity = dark ? 0.28 : 0.35;
        frameMatSecondary.color.setHex(dark ? 0x94a3b8 : 0x475569);
        frameMatSecondary.opacity = dark ? 0.16 : 0.22;
        particleMat.uniforms.uAlpha.value = dark ? 0.45 : 0.22;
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
        // Bidirectional scroll scrub: unfolds blades apart, pitches sculpture, & sweeps reticle depth
        const scrollDepth = scrollCurrent * 2.2;
        const heroLift = Math.min(scrollCurrent * 4.5, 1.4);

        const idleFloatY = Math.sin(elapsed * 0.48) * 0.1;
        const targetRotY = pointerCurrent.x * 0.38 + Math.sin(elapsed * 0.32) * 0.14 + scrollCurrent * Math.PI * 1.15;
        const targetRotX = pointerCurrent.y * 0.2 + Math.cos(elapsed * 0.38) * 0.06 - scrollCurrent * 0.45;
        const targetRotZ = -scrollCurrent * 0.22;

        heroGroup.rotation.y = THREE.MathUtils.lerp(heroGroup.rotation.y, targetRotY, 0.09);
        heroGroup.rotation.x = THREE.MathUtils.lerp(heroGroup.rotation.x, targetRotX, 0.09);
        heroGroup.rotation.z = THREE.MathUtils.lerp(heroGroup.rotation.z, targetRotZ, 0.09);

        const targetX = layoutState.baseX - scrollCurrent * (layoutState.baseX > 0 ? 1.55 : 0);
        const targetScale = layoutState.baseScale * (1 - scrollCurrent * 0.18);
        heroGroup.position.x = THREE.MathUtils.lerp(heroGroup.position.x, targetX, 0.08);
        heroGroup.position.y = THREE.MathUtils.lerp(heroGroup.position.y, idleFloatY - heroLift * 0.15, 0.08);
        heroGroup.scale.setScalar(THREE.MathUtils.lerp(heroGroup.scale.x, targetScale, 0.08));

        // Camera glides closer briefly mid-scroll, then pulls back cleanly
        const camZ = 9.8 + Math.sin(scrollCurrent * Math.PI) * -1.15;
        camera.position.z = THREE.MathUtils.lerp(camera.position.z, camZ, 0.08);

        bladeUnits.forEach((unit, idx) => {
            const harmonic = Math.sin(elapsed * 1.05 - idx * 0.72) * 0.07;
            unit.group.position.z = unit.baseZ + harmonic + unit.spreadDir * scrollDepth * 0.42;
            unit.group.position.x = unit.spreadDir * heroLift * 0.36;
            unit.group.rotation.y = unit.baseRotY + unit.spreadDir * scrollDepth * 0.18;
            unit.group.rotation.z = unit.spreadDir * scrollCurrent * -0.12;
        });

        reticleHexOuter.rotation.z = elapsed * 0.09 + scrollCurrent * 1.4;
        reticleOctInner.rotation.z = -elapsed * 0.12 - scrollCurrent * 1.1;

        for (let i = 0; i < shardCount; i++) {
            const m = shardMeta[i];
            const theta = m.angle + elapsed * m.speed + scrollCurrent * 1.6;
            const spread = m.radius + scrollDepth * 0.55;
            shardDummy.position.set(
                Math.cos(theta) * spread,
                m.yOff + Math.sin(elapsed * 0.9 + i) * 0.18,
                Math.sin(theta) * spread * 0.5,
            );
            shardDummy.rotation.set(elapsed * 0.7 + i, elapsed * 0.9, scrollCurrent * 2);
            shardDummy.scale.setScalar(m.scale);
            shardDummy.updateMatrix();
            shards.setMatrixAt(i, shardDummy.matrix);
        }
        shards.instanceMatrix.needsUpdate = true;

        particles.rotation.y = elapsed * 0.025 + scrollCurrent * 0.35;
        particleMat.uniforms.uTime.value = elapsed;

        renderer.render(scene, camera);
    }

    if (prefersReducedMotion) {
        heroGroup.rotation.set(0.08, -0.26, 0);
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

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initWelcomeScene);
} else {
    initWelcomeScene();
}
