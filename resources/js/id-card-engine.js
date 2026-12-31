import JSZip from 'jszip';
import QRCode from 'qrcode';
import { Html5Qrcode, Html5QrcodeSupportedFormats } from 'html5-qrcode';

const imageCache = new Map();
const loadedFontKeys = new Set();

function loadImage(url) {
    if (!url || typeof url !== 'string') {
        return Promise.resolve(null);
    }

    if (imageCache.has(url)) {
        return imageCache.get(url);
    }

    const promise = new Promise((resolve) => {
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => resolve(img);
        img.onerror = () => resolve(null);
        img.src = url;
    });

    imageCache.set(url, promise);
    return promise;
}

async function ensureFontsLoaded(layers = [], availableFonts = []) {
    if (typeof document === 'undefined' || !document.fonts) {
        return;
    }

    const loadPromises = [];

    for (const font of availableFonts) {
        if (!font || !font.url || !font.family) {
            continue;
        }
        const cacheKey = `${font.family}::${font.weight || '400'}::${font.style || 'normal'}::${font.url}`;
        if (loadedFontKeys.has(cacheKey)) {
            continue;
        }
        loadedFontKeys.add(cacheKey);
        try {
            const face = new FontFace(font.family, `url("${font.url}")`, {
                weight: String(font.weight || '400'),
                style: String(font.style || 'normal'),
            });
            loadPromises.push(
                face
                    .load()
                    .then((loadedFace) => {
                        document.fonts.add(loadedFace);
                    })
                    .catch(() => null)
            );
        } catch {
            // Ignore malformed custom font descriptors
        }
    }

    if (loadPromises.length > 0) {
        await Promise.all(loadPromises);
    }

    const fontQueries = [];
    for (const layer of layers || []) {
        if (!layer || (layer.type !== 'text' && layer.type !== 'variable')) {
            continue;
        }
        if (layer.fontFamily) {
            const weight = layer.fontWeight || '600';
            const style = layer.fontStyle || 'normal';
            const size = Math.max(12, Number(layer.fontSize || 20));
            fontQueries.push(document.fonts.load(`${style} ${weight} ${size}px "${layer.fontFamily}"`).catch(() => null));
        }
        if (Array.isArray(layer.richTokens)) {
            for (const tok of layer.richTokens) {
                if (!tok) continue;
                const fFamily = tok.fontFamily || layer.fontFamily;
                if (!fFamily) continue;
                const fWeight = tok.weight || (tok.bold ? '700' : (layer.fontWeight || '600'));
                const fStyle = tok.italic ? 'italic' : (layer.fontStyle || 'normal');
                const fSize = Math.max(12, Number(tok.fontSize || layer.fontSize || 20));
                fontQueries.push(document.fonts.load(`${fStyle} ${fWeight} ${fSize}px "${fFamily}"`).catch(() => null));
            }
        }
    }

    if (fontQueries.length > 0) {
        await Promise.all(fontQueries);
    }

    await document.fonts.ready.catch(() => null);
}

function drawRoundedRectPath(ctx, x, y, w, h, radius) {
    const r = Math.max(0, Math.min(Number(radius || 0), Math.min(w, h) / 2));
    ctx.beginPath();
    if (r === 0) {
        ctx.rect(x, y, w, h);
        return;
    }
    ctx.moveTo(x + r, y);
    ctx.lineTo(x + w - r, y);
    ctx.quadraticCurveTo(x + w, y, x + w, y + r);
    ctx.lineTo(x + w, y + h - r);
    ctx.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
    ctx.lineTo(x + r, y + h);
    ctx.quadraticCurveTo(x, y + h, x, y + h - r);
    ctx.lineTo(x, y + r);
    ctx.quadraticCurveTo(x, y, x + r, y);
    ctx.closePath();
}

function buildCanvasGradient(ctx, x, y, w, h, gradientConfig) {
    const stops = Array.isArray(gradientConfig?.stops) && gradientConfig.stops.length > 0
        ? gradientConfig.stops
        : [
            { offset: 0, color: '#0f172a' },
            { offset: 1, color: '#334155' },
        ];

    let grad;
    if (gradientConfig?.type === 'radial') {
        const cx = x + w / 2;
        const cy = y + h / 2;
        const r = Math.max(w, h) * 0.72;
        grad = ctx.createRadialGradient(cx, cy, 0, cx, cy, r);
    } else {
        const angleDeg = Number(gradientConfig?.angle ?? 135);
        const angleRad = ((angleDeg - 90) * Math.PI) / 180;
        const cx = x + w / 2;
        const cy = y + h / 2;
        const halfLen = (Math.abs(w * Math.cos(angleRad)) + Math.abs(h * Math.sin(angleRad))) / 2;
        const dx = Math.cos(angleRad) * halfLen;
        const dy = Math.sin(angleRad) * halfLen;
        grad = ctx.createLinearGradient(cx - dx, cy - dy, cx + dx, cy + dy);
    }

    const sorted = [...stops].sort((a, b) => Number(a.offset ?? 0) - Number(b.offset ?? 0));
    for (const stop of sorted) {
        const offset = Math.max(0, Math.min(1, Number(stop.offset ?? 0)));
        try {
            grad.addColorStop(offset, String(stop.color || '#0f172a'));
        } catch {
            grad.addColorStop(offset, '#0f172a');
        }
    }

    return grad;
}

function drawImageFitted(ctx, img, x, y, w, h, fit = 'cover') {
    if (!img || !img.naturalWidth || !img.naturalHeight) {
        return;
    }

    if (fit === 'stretch') {
        ctx.drawImage(img, x, y, w, h);
        return;
    }

    const imgRatio = img.naturalWidth / img.naturalHeight;
    const boxRatio = w / h;

    let drawW = w;
    let drawH = h;
    let drawX = x;
    let drawY = y;

    if (fit === 'contain') {
        if (imgRatio > boxRatio) {
            drawW = w;
            drawH = w / imgRatio;
            drawY = y + (h - drawH) / 2;
        } else {
            drawH = h;
            drawW = h * imgRatio;
            drawX = x + (w - drawW) / 2;
        }
        ctx.drawImage(img, drawX, drawY, drawW, drawH);
        return;
    }

    // cover
    if (imgRatio > boxRatio) {
        const srcH = img.naturalHeight;
        const srcW = srcH * boxRatio;
        const srcX = (img.naturalWidth - srcW) / 2;
        ctx.drawImage(img, srcX, 0, srcW, srcH, x, y, w, h);
    } else {
        const srcW = img.naturalWidth;
        const srcH = srcW / boxRatio;
        const srcY = (img.naturalHeight - srcH) / 2;
        ctx.drawImage(img, 0, srcY, srcW, srcH, x, y, w, h);
    }
}

function applyTextTransform(value, transform = 'none') {
    const str = String(value ?? '');
    if (transform === 'uppercase') {
        return str.toUpperCase();
    }
    if (transform === 'lowercase') {
        return str.toLowerCase();
    }
    if (transform === 'titlecase') {
        return str.replace(/\b\w/g, (ch) => ch.toUpperCase());
    }
    return str;
}

function measureTrackedTextWidth(ctx, text, letterSpacing = 0) {
    if (!text) {
        return 0;
    }
    if (!letterSpacing) {
        return ctx.measureText(text).width;
    }
    let total = 0;
    for (let i = 0; i < text.length; i++) {
        total += ctx.measureText(text[i]).width;
        if (i < text.length - 1) {
            total += letterSpacing;
        }
    }
    return total;
}

function buildNormalizedTextRuns(layer, textValue) {
    const transform = layer.textTransform || 'none';
    const baseFamily = layer.fontFamily || 'Plus Jakarta Sans';
    const baseWeight = String(layer.fontWeight || '600');
    const baseStyle = layer.fontStyle || 'normal';
    const baseSize = Math.max(8, Number(layer.fontSize || 20));
    const baseColor = layer.color || '#0f172a';
    const baseUnderline = Boolean(layer.underline);
    const baseStrike = Boolean(layer.strike);

    const rawRuns = Array.isArray(layer.richTokens) && layer.richTokens.length > 0 && layer.type === 'text'
        ? layer.richTokens
        : [{ text: String(textValue ?? '') }];

    const runs = [];
    for (const tok of rawRuns) {
        if (!tok || tok.text === undefined || tok.text === null) {
            continue;
        }
        const rawText = String(tok.text).replace(/\r\n/g, '\n');
        if (rawText === '') {
            continue;
        }
        const weight = tok.weight
            ? String(tok.weight)
            : (tok.bold === true ? '700' : (tok.bold === false ? '400' : baseWeight));

        runs.push({
            text: applyTextTransform(rawText, transform),
            fontFamily: tok.fontFamily || baseFamily,
            fontWeight: weight,
            fontStyle: tok.italic === true ? 'italic' : (tok.italic === false ? 'normal' : baseStyle),
            fontSize: Math.max(8, Number(tok.fontSize || baseSize)),
            color: tok.color || baseColor,
            underline: tok.underline !== undefined ? Boolean(tok.underline) : baseUnderline,
            strike: tok.strike !== undefined ? Boolean(tok.strike) : baseStrike,
            bgColor: tok.bgColor || null,
        });
    }

    return runs;
}

function layoutRichLines(ctx, runs, maxWidth, letterSpacing, lineHeightRatio, shouldWrap, scaleFactor) {
    const atoms = [];

    for (const run of runs) {
        const parts = run.text.split(/(\n|[ \t]+)/);
        for (const part of parts) {
            if (part === '') {
                continue;
            }
            if (part === '\n') {
                atoms.push({ kind: 'newline', run });
            } else if (/^[ \t]+$/.test(part)) {
                atoms.push({ kind: 'space', text: ' ', run });
            } else {
                atoms.push({ kind: 'word', text: part, run });
            }
        }
    }

    const lines = [];
    let currentLine = { atoms: [], width: 0, isParagraphEnd: false };

    const setRunFont = (run) => {
        const scaledSize = Math.max(6, run.fontSize * scaleFactor);
        ctx.font = `${run.fontStyle} ${run.fontWeight} ${scaledSize}px "${run.fontFamily}", sans-serif`;
        return scaledSize;
    };

    const pushLine = (isParagraphEnd) => {
        while (currentLine.atoms.length > 0 && currentLine.atoms[currentLine.atoms.length - 1].kind === 'space') {
            const popped = currentLine.atoms.pop();
            currentLine.width = Math.max(0, currentLine.width - popped.width);
        }
        let maxFontSize = 0;
        for (const item of currentLine.atoms) {
            if (item.scaledSize > maxFontSize) {
                maxFontSize = item.scaledSize;
            }
        }
        if (maxFontSize === 0) {
            maxFontSize = Math.max(6, (runs[0]?.fontSize || 18) * scaleFactor);
        }
        currentLine.maxFontSize = maxFontSize;
        currentLine.lineHeightPx = maxFontSize * lineHeightRatio;
        currentLine.isParagraphEnd = isParagraphEnd;
        lines.push(currentLine);
        currentLine = { atoms: [], width: 0, isParagraphEnd: false };
    };

    for (const atom of atoms) {
        if (atom.kind === 'newline') {
            pushLine(true);
            continue;
        }

        const scaledSize = setRunFont(atom.run);
        const atomW = measureTrackedTextWidth(ctx, atom.text, letterSpacing);

        if (atom.kind === 'space') {
            if (currentLine.atoms.length === 0) {
                continue;
            }
            if (!shouldWrap || currentLine.width + atomW <= maxWidth) {
                currentLine.atoms.push({ ...atom, width: atomW, scaledSize });
                currentLine.width += atomW;
            } else {
                pushLine(false);
            }
            continue;
        }

        if (shouldWrap && currentLine.atoms.length > 0 && currentLine.width + atomW > maxWidth + 0.5) {
            pushLine(false);
        }

        currentLine.atoms.push({ ...atom, width: atomW, scaledSize });
        currentLine.width += atomW;
    }

    pushLine(true);
    return lines;
}

function drawTextLayer(ctx, layer, textValue) {
    const x = Number(layer.x || 0);
    const y = Number(layer.y || 0);
    const w = Math.max(10, Number(layer.width || 100));
    const h = Math.max(10, Number(layer.height || 30));

    const runs = buildNormalizedTextRuns(layer, textValue);
    if (runs.length === 0 || runs.every((r) => r.text === '')) {
        return;
    }

    const letterSpacing = Number(layer.letterSpacing || 0);
    const lineHeightRatio = Math.max(0.85, Number(layer.lineHeight || 1.25));
    const rawMaxLines = layer.maxLines === undefined || layer.maxLines === null ? (layer.type === 'text' ? 0 : 1) : Number(layer.maxLines);
    const hasExplicitNewline = runs.some((r) => r.text.includes('\n'));
    const shouldWrap = layer.wrapText !== undefined
        ? Boolean(layer.wrapText)
        : (layer.type === 'text' || rawMaxLines === 0 || rawMaxLines > 1);
    const maxLines = (!shouldWrap && !hasExplicitNewline && rawMaxLines === 1) ? 1 : Math.max(0, rawMaxLines);
    const autoShrink = layer.autoShrink !== false;

    // Optional box-level backdrop card/pill behind text
    if (layer.boxBgColor) {
        const pad = Math.max(0, Number(layer.boxBgPadding ?? 6));
        ctx.save();
        drawRoundedRectPath(ctx, x - pad, y - pad, w + pad * 2, h + pad * 2, Number(layer.boxBgRadius ?? 8));
        ctx.fillStyle = layer.boxBgColor;
        ctx.fill();
        ctx.restore();
    }

    let scaleFactor = 1.0;
    let lines = layoutRichLines(ctx, runs, w, letterSpacing, lineHeightRatio, shouldWrap, scaleFactor);

    if (autoShrink) {
        while (scaleFactor > 0.36) {
            const totalH = lines.reduce((acc, l) => acc + l.lineHeightPx, 0);
            const widestLine = lines.reduce((mx, l) => Math.max(mx, l.width), 0);
            const overLines = maxLines > 0 && lines.length > maxLines;
            const overWidth = !shouldWrap && widestLine > w + 2;
            const overHeight = totalH > h + 2;

            if (!overLines && !overWidth && !overHeight) {
                break;
            }
            scaleFactor = Math.max(0.36, Number((scaleFactor - 0.04).toFixed(2)));
            lines = layoutRichLines(ctx, runs, w, letterSpacing, lineHeightRatio, shouldWrap, scaleFactor);
        }
    }

    if (maxLines > 0 && lines.length > maxLines) {
        lines = lines.slice(0, maxLines);
    }

    const totalTextH = lines.reduce((acc, l) => acc + l.lineHeightPx, 0);
    const vAlign = layer.verticalAlign || (layer.type === 'text' && shouldWrap ? 'top' : 'middle');
    let cursorY = y;
    if (vAlign === 'middle') {
        cursorY = y + Math.max(0, (h - totalTextH) / 2);
    } else if (vAlign === 'bottom') {
        cursorY = y + Math.max(0, h - totalTextH);
    }

    const align = layer.align || 'left';
    const useShadow = Boolean(layer.shadow);

    ctx.textBaseline = 'alphabetic';

    lines.forEach((line) => {
        if (useShadow) {
            ctx.shadowColor = layer.shadowColor || 'rgba(15, 23, 42, 0.35)';
            ctx.shadowBlur = Math.max(2, line.maxFontSize * 0.14);
            ctx.shadowOffsetY = Math.max(1, line.maxFontSize * 0.06);
        } else {
            ctx.shadowColor = 'transparent';
            ctx.shadowBlur = 0;
            ctx.shadowOffsetY = 0;
        }

        const spaceAtoms = line.atoms.filter((a) => a.kind === 'space');
        const extraSpace = align === 'justify' && !line.isParagraphEnd && spaceAtoms.length > 0 && line.width < w
            ? (w - line.width) / spaceAtoms.length
            : 0;

        let drawX = x;
        if (align === 'center') {
            drawX = x + (w - line.width) / 2;
        } else if (align === 'right') {
            drawX = x + w - line.width;
        }

        const baselineY = cursorY + line.lineHeightPx * 0.78;
        let runX = drawX;

        for (const atom of line.atoms) {
            const r = atom.run;
            const scaledSize = atom.scaledSize;
            ctx.font = `${r.fontStyle} ${r.fontWeight} ${scaledSize}px "${r.fontFamily}", sans-serif`;

            if (atom.kind === 'space') {
                runX += atom.width + extraSpace;
                continue;
            }

            if (r.bgColor) {
                ctx.save();
                ctx.shadowColor = 'transparent';
                ctx.fillStyle = r.bgColor;
                ctx.fillRect(runX - 2, baselineY - scaledSize * 0.85, atom.width + 4, scaledSize * 1.12);
                ctx.restore();
            }

            ctx.fillStyle = r.color;
            ctx.textAlign = 'left';

            if (!letterSpacing) {
                ctx.fillText(atom.text, runX, baselineY);
            } else {
                let charX = runX;
                for (const ch of atom.text) {
                    ctx.fillText(ch, charX, baselineY);
                    charX += ctx.measureText(ch).width + letterSpacing;
                }
            }

            if (r.underline) {
                const thick = Math.max(1, scaledSize * 0.065);
                ctx.fillRect(runX, baselineY + scaledSize * 0.12, atom.width, thick);
            }

            if (r.strike) {
                const thick = Math.max(1, scaledSize * 0.065);
                ctx.fillRect(runX, baselineY - scaledSize * 0.30, atom.width, thick);
            }

            runX += atom.width;
        }

        cursorY += line.lineHeightPx;
    });
}

function drawShapeLayer(ctx, layer) {
    const x = Number(layer.x || 0);
    const y = Number(layer.y || 0);
    const w = Math.max(2, Number(layer.width || 100));
    const h = Math.max(2, Number(layer.height || 100));
    const shapeType = layer.shapeType || 'rect';

    if (shapeType === 'line') {
        ctx.beginPath();
        ctx.moveTo(x, y + h / 2);
        ctx.lineTo(x + w, y + h / 2);
        ctx.strokeStyle = layer.strokeColor || layer.fillColor || '#cbd5e1';
        ctx.lineWidth = Math.max(1, Number(layer.strokeWidth || h || 2));
        ctx.stroke();
        return;
    }

    if (shapeType === 'circle') {
        ctx.beginPath();
        ctx.ellipse(x + w / 2, y + h / 2, w / 2, h / 2, 0, 0, Math.PI * 2);
        ctx.closePath();
    } else if (shapeType === 'rounded_rect') {
        drawRoundedRectPath(ctx, x, y, w, h, Number(layer.borderRadius ?? 16));
    } else {
        drawRoundedRectPath(ctx, x, y, w, h, 0);
    }

    if (layer.fillType !== 'none') {
        if (layer.fillType === 'gradient') {
            ctx.fillStyle = buildCanvasGradient(ctx, x, y, w, h, layer.gradient);
        } else {
            ctx.fillStyle = layer.fillColor || '#0f172a';
        }
        ctx.fill();
    }

    const strokeW = Number(layer.strokeWidth || 0);
    if (strokeW > 0) {
        ctx.strokeStyle = layer.strokeColor || '#0f172a';
        ctx.lineWidth = strokeW;
        ctx.stroke();
    }
}

function extractInitials(name) {
    const parts = String(name || 'ID')
        .trim()
        .split(/\s+/)
        .filter(Boolean);
    if (parts.length >= 2) {
        return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
    }
    if (parts.length === 1) {
        return parts[0].slice(0, 2).toUpperCase();
    }
    return 'ID';
}

function drawCircularPhotoLayer(ctx, layer, photoImg, cardData) {
    const x = Number(layer.x || 0);
    const y = Number(layer.y || 0);
    const size = Math.max(20, Math.min(Number(layer.width || 160), Number(layer.height || 160)));
    const cx = x + Number(layer.width || size) / 2;
    const cy = y + Number(layer.height || size) / 2;
    const r = size / 2;
    const borderW = Math.max(0, Number(layer.borderWidth || 0));

    if (layer.shadow) {
        ctx.save();
        ctx.shadowColor = 'rgba(15, 23, 42, 0.25)';
        ctx.shadowBlur = Math.max(8, size * 0.08);
        ctx.shadowOffsetY = Math.max(3, size * 0.03);
        ctx.beginPath();
        ctx.arc(cx, cy, r, 0, Math.PI * 2);
        ctx.fillStyle = layer.placeholderBg || '#e2e8f0';
        ctx.fill();
        ctx.restore();
    }

    // Clip strictly circular
    ctx.save();
    ctx.beginPath();
    ctx.arc(cx, cy, Math.max(1, r - borderW / 2), 0, Math.PI * 2);
    ctx.closePath();
    ctx.clip();

    if (photoImg && photoImg.naturalWidth > 0) {
        drawImageFitted(ctx, photoImg, cx - r, cy - r, size, size, 'cover');
    } else {
        ctx.fillStyle = layer.placeholderBg || '#e2e8f0';
        ctx.fillRect(cx - r, cy - r, size, size);

        const initials = extractInitials(cardData?.employee_name || cardData?.variables?.name || cardData?.employee_code || 'ID');
        ctx.fillStyle = layer.placeholderTextColor || '#64748b';
        ctx.font = `700 ${Math.max(14, Math.round(size * 0.34))}px "Plus Jakarta Sans", sans-serif`;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(initials, cx, cy);
    }
    ctx.restore();

    if (borderW > 0) {
        ctx.save();
        ctx.beginPath();
        ctx.arc(cx, cy, Math.max(1, r - borderW / 2), 0, Math.PI * 2);
        ctx.strokeStyle = layer.borderColor || '#ffffff';
        ctx.lineWidth = borderW;
        ctx.stroke();
        ctx.restore();
    }
}

async function drawQrCodeLayer(ctx, layer, qrContent) {
    const x = Number(layer.x || 0);
    const y = Number(layer.y || 0);
    const w = Math.max(24, Number(layer.width || 120));
    const h = Math.max(24, Number(layer.height || 120));
    const size = Math.min(w, h);
    const drawX = x + (w - size) / 2;
    const drawY = y + (h - size) / 2;
    const radius = Number(layer.borderRadius || 0);
    const payload = String(qrContent || '').trim();

    if (!payload) {
        drawRoundedRectPath(ctx, drawX, drawY, size, size, radius);
        ctx.fillStyle = '#f1f5f9';
        ctx.fill();
        ctx.strokeStyle = '#94a3b8';
        ctx.lineWidth = 2;
        ctx.stroke();
        return;
    }

    const qrCanvas = document.createElement('canvas');
    await QRCode.toCanvas(qrCanvas, payload, {
        width: Math.max(120, Math.round(size)),
        margin: Math.max(0, Math.min(4, Number(layer.margin ?? 1))),
        errorCorrectionLevel: layer.errorCorrection || 'M',
        color: {
            dark: layer.darkColor || '#0f172a',
            light: layer.transparentBg ? '#00000000' : (layer.lightColor || '#ffffff'),
        },
    });

    ctx.save();
    if (radius > 0) {
        drawRoundedRectPath(ctx, drawX, drawY, size, size, radius);
        ctx.clip();
    }
    if (!layer.transparentBg) {
        ctx.fillStyle = layer.lightColor || '#ffffff';
        ctx.fillRect(drawX, drawY, size, size);
    }
    ctx.imageSmoothingEnabled = false;
    ctx.drawImage(qrCanvas, drawX, drawY, size, size);
    ctx.restore();
}

async function renderCardToCanvas(canvas, template, cardData = {}, options = {}) {
    if (!canvas || !template) {
        return canvas;
    }

    const trimW = Math.max(50, Number(template.trim_width_px || 650));
    const trimH = Math.max(50, Number(template.trim_height_px || 1004));
    const bleedPx = Math.max(0, Number(template.bleed_px || 0));
    const canvasW = trimW + bleedPx * 2;
    const canvasH = trimH + bleedPx * 2;

    if (canvas.width !== canvasW) {
        canvas.width = canvasW;
    }
    if (canvas.height !== canvasH) {
        canvas.height = canvasH;
    }

    const ctx = canvas.getContext('2d');
    if (!ctx) {
        return canvas;
    }

    const layers = Array.isArray(template.layers) ? template.layers : [];
    const availableFonts = options.availableFonts || [];

    // Preload fonts + images before touching canvas
    const imageUrlsToLoad = [];
    if (template.background_type === 'image' && template.background_image_url) {
        imageUrlsToLoad.push(template.background_image_url);
    }
    if (cardData?.photo_url) {
        imageUrlsToLoad.push(cardData.photo_url);
    }
    for (const layer of layers) {
        if (layer?.visible !== false && layer?.type === 'image' && layer.url) {
            imageUrlsToLoad.push(layer.url);
        }
    }

    await Promise.all([
        ensureFontsLoaded(layers, availableFonts),
        Promise.all(imageUrlsToLoad.map((u) => loadImage(u))),
    ]);

    ctx.clearRect(0, 0, canvasW, canvasH);

    // 1. Background fill across full bleed canvas
    ctx.fillStyle = template.background_color || '#ffffff';
    ctx.fillRect(0, 0, canvasW, canvasH);

    if (template.background_type === 'gradient') {
        ctx.fillStyle = buildCanvasGradient(ctx, 0, 0, canvasW, canvasH, template.background_gradient);
        ctx.fillRect(0, 0, canvasW, canvasH);
    } else if (template.background_type === 'image' && template.background_image_url) {
        const bgImg = await loadImage(template.background_image_url);
        if (bgImg) {
            drawImageFitted(ctx, bgImg, 0, 0, canvasW, canvasH, template.background_image_fit || 'cover');
        }
    }

    // 2. Translate into trim box and draw all visible layers in bottom-to-top order
    const variables = cardData?.variables || {};

    for (const layer of layers) {
        if (!layer || layer.visible === false) {
            continue;
        }

        const x = Number(layer.x || 0);
        const y = Number(layer.y || 0);
        const w = Math.max(2, Number(layer.width || 100));
        const h = Math.max(2, Number(layer.height || 100));
        const rotation = Number(layer.rotation || 0);
        const opacity = layer.opacity !== undefined ? Math.max(0, Math.min(1, Number(layer.opacity))) : 1;

        ctx.save();
        ctx.translate(bleedPx, bleedPx);
        ctx.globalAlpha = opacity;

        if (rotation !== 0) {
            const cx = x + w / 2;
            const cy = y + h / 2;
            ctx.translate(cx, cy);
            ctx.rotate((rotation * Math.PI) / 180);
            ctx.translate(-cx, -cy);
        }

        if (layer.type === 'shape') {
            drawShapeLayer(ctx, layer);
        } else if (layer.type === 'text') {
            drawTextLayer(ctx, layer, layer.text ?? '');
        } else if (layer.type === 'variable') {
            const key = layer.variableKey || '';
            const rawVal = Object.prototype.hasOwnProperty.call(variables, key)
                ? (variables[key] ?? '')
                : '';
            const displayVal = rawVal !== ''
                ? `${layer.prefix || ''}${rawVal}${layer.suffix || ''}`
                : (layer.fallbackText || '');
            drawTextLayer(ctx, layer, displayVal);
        } else if (layer.type === 'photo') {
            const photoImg = cardData?.photo_url ? await loadImage(cardData.photo_url) : null;
            drawCircularPhotoLayer(ctx, layer, photoImg, cardData);
        } else if (layer.type === 'qr_code') {
            const qrPayload = variables.qr_code || layer.previewUrl || '';
            await drawQrCodeLayer(ctx, layer, qrPayload);
        } else if (layer.type === 'image' && layer.url) {
            const overlayImg = await loadImage(layer.url);
            if (overlayImg) {
                const rad = Number(layer.borderRadius || 0);
                if (rad > 0) {
                    drawRoundedRectPath(ctx, x, y, w, h, rad);
                    ctx.clip();
                }
                drawImageFitted(ctx, overlayImg, x, y, w, h, layer.fit || 'contain');
            }
        }

        ctx.restore();
    }

    // 3. Optional Editor Guides & Die-Cut Corner Preview
    if (options.showCornerMask && Number(template.corner_radius_px || 0) > 0) {
        ctx.save();
        ctx.fillStyle = 'rgba(15, 23, 42, 0.35)';
        ctx.beginPath();
        ctx.rect(0, 0, canvasW, canvasH);
        const r = Number(template.corner_radius_px || 0);
        ctx.moveTo(bleedPx + r, bleedPx);
        ctx.lineTo(bleedPx + trimW - r, bleedPx);
        ctx.quadraticCurveTo(bleedPx + trimW, bleedPx, bleedPx + trimW, bleedPx + r);
        ctx.lineTo(bleedPx + trimW, bleedPx + trimH - r);
        ctx.quadraticCurveTo(bleedPx + trimW, bleedPx + trimH, bleedPx + trimW - r, bleedPx + trimH);
        ctx.lineTo(bleedPx + r, bleedPx + trimH);
        ctx.quadraticCurveTo(bleedPx, bleedPx + trimH, bleedPx, bleedPx + trimH - r);
        ctx.lineTo(bleedPx, bleedPx + r);
        ctx.quadraticCurveTo(bleedPx, bleedPx, bleedPx + r, bleedPx);
        ctx.closePath();
        ctx.fill('evenodd');
        ctx.restore();
    }

    if (options.showGuides) {
        ctx.save();
        // Trim border when bleed > 0
        if (bleedPx > 0) {
            ctx.strokeStyle = 'rgba(234, 88, 12, 0.85)';
            ctx.lineWidth = Math.max(1.5, canvasW * 0.0025);
            ctx.setLineDash([8, 6]);
            ctx.strokeRect(bleedPx, bleedPx, trimW, trimH);
        }

        // Safe zone guide inside trim (~3% inset)
        const safeInset = Math.round(Math.min(trimW, trimH) * 0.04);
        ctx.strokeStyle = 'rgba(14, 165, 233, 0.45)';
        ctx.lineWidth = Math.max(1, canvasW * 0.002);
        ctx.setLineDash([5, 5]);
        ctx.strokeRect(bleedPx + safeInset, bleedPx + safeInset, trimW - safeInset * 2, trimH - safeInset * 2);
        ctx.restore();
    }

    return canvas;
}

async function exportCardJpgBlob(template, cardData, options = {}) {
    const canvas = options.canvas || document.createElement('canvas');
    await renderCardToCanvas(canvas, template, cardData, {
        showGuides: false,
        showCornerMask: false,
        availableFonts: options.availableFonts || [],
    });

    const qualityPct = Number(options.jpgQuality ?? template.jpg_quality ?? 96);
    const quality = Math.max(0.6, Math.min(1.0, qualityPct / 100));

    return new Promise((resolve, reject) => {
        canvas.toBlob(
            (blob) => {
                if (blob) {
                    resolve(blob);
                } else {
                    reject(new Error('Failed to encode ID card canvas to JPEG.'));
                }
            },
            'image/jpeg',
            quality
        );
    });
}

async function generateBatchZip(template, cards, options = {}) {
    if (!Array.isArray(cards) || cards.length === 0) {
        throw new Error('No ID cards selected for generation.');
    }

    const zip = new JSZip();
    const sharedCanvas = document.createElement('canvas');
    const availableFonts = options.availableFonts || [];
    const onProgress = typeof options.onProgress === 'function' ? options.onProgress : null;
    const usedNames = new Map();

    // Preload fonts + shared template assets once
    await ensureFontsLoaded(template.layers || [], availableFonts);
    if (template.background_type === 'image' && template.background_image_url) {
        await loadImage(template.background_image_url);
    }

    for (let i = 0; i < cards.length; i++) {
        if (options.signal?.aborted) {
            throw new Error('Generation cancelled.');
        }

        const card = cards[i];
        const base = String(card.filename_base || card.employee_code || `card-${i + 1}`);
        const count = (usedNames.get(base.toLowerCase()) || 0) + 1;
        usedNames.set(base.toLowerCase(), count);
        const filename = count > 1 ? `${base} (${count}).jpg` : `${base}.jpg`;

        const jpgBlob = await exportCardJpgBlob(template, card, {
            canvas: sharedCanvas,
            availableFonts,
            jpgQuality: options.jpgQuality ?? template.jpg_quality ?? 96,
        });

        zip.file(filename, jpgBlob, { binary: true });

        if (onProgress) {
            onProgress({
                current: i + 1,
                total: cards.length,
                filename,
                card,
            });
        }

        // Yield thread periodically for smooth progress bar UI
        if (i % 3 === 0) {
            await new Promise((r) => setTimeout(r, 0));
        }
    }

    const zipBlob = await zip.generateAsync(
        {
            type: 'blob',
            compression: 'DEFLATE',
            compressionOptions: { level: 3 },
        },
        (meta) => {
            if (typeof options.onZipProgress === 'function') {
                options.onZipProgress(Math.round(meta.percent || 0));
            }
        }
    );

    return zipBlob;
}

function triggerBlobDownload(blob, filename) {
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    setTimeout(() => URL.revokeObjectURL(url), 4000);
}

function normalizeCodeToken(token) {
    return String(token || '')
        .toUpperCase()
        .replace(/[^A-Z0-9]/g, '');
}

function extractEmployeeCodeFromFilename(filename, knownCodesMap) {
    const cleanName = String(filename || '').replace(/\\/g, '/').split('/').pop() || '';
    const dotIdx = cleanName.lastIndexOf('.');
    const stem = (dotIdx > 0 ? cleanName.slice(0, dotIdx) : cleanName).trim();
    if (!stem) return null;

    const upperStem = stem.toUpperCase();
    if (knownCodesMap[upperStem]) {
        return knownCodesMap[upperStem];
    }

    const normStem = normalizeCodeToken(upperStem);
    if (normStem && knownCodesMap[normStem]) {
        return knownCodesMap[normStem];
    }

    const tokens = upperStem.split(/[\s_\-\(\)\[\]\.,]+/).filter(Boolean);
    if (tokens.length > 0) {
        const firstNorm = normalizeCodeToken(tokens[0]);
        if (firstNorm && knownCodesMap[firstNorm]) {
            return knownCodesMap[firstNorm];
        }
        if (tokens.length >= 2) {
            const joinedNorm = normalizeCodeToken(tokens[0] + tokens[1]);
            if (joinedNorm && knownCodesMap[joinedNorm]) {
                return knownCodesMap[joinedNorm];
            }
        }
    }

    const prefixMatch = upperStem.match(/^([A-Z]{2,10}[-_ ]?\d{1,6})(?:[^A-Z0-9]|$)/);
    if (prefixMatch && prefixMatch[1]) {
        const candidate = normalizeCodeToken(prefixMatch[1]);
        if (candidate && knownCodesMap[candidate]) {
            return knownCodesMap[candidate];
        }
    }

    return null;
}

const IMAGE_MIME_BY_EXT = {
    png: 'image/png',
    jpg: 'image/jpeg',
    jpeg: 'image/jpeg',
    webp: 'image/webp',
};

function getFileExtension(name) {
    const clean = String(name || '').split('?')[0];
    const idx = clean.lastIndexOf('.');
    return idx >= 0 ? clean.slice(idx + 1).toLowerCase() : '';
}

async function traverseDataTransferItems(items) {
    const collected = [];

    async function readEntry(entry, pathPrefix = '') {
        if (!entry) return;
        if (entry.isFile) {
            const file = await new Promise((resolve) => entry.file(resolve, () => resolve(null)));
            if (file) {
                collected.push({ file, relativePath: pathPrefix ? `${pathPrefix}/${file.name}` : file.name });
            }
            return;
        }
        if (entry.isDirectory) {
            const reader = entry.createReader();
            let batch = [];
            do {
                batch = await new Promise((resolve) => reader.readEntries(resolve, () => resolve([])));
                for (const child of batch) {
                    await readEntry(child, pathPrefix ? `${pathPrefix}/${entry.name}` : entry.name);
                }
            } while (batch.length > 0);
        }
    }

    const entries = [];
    for (const item of Array.from(items || [])) {
        if (typeof item.webkitGetAsEntry === 'function') {
            const entry = item.webkitGetAsEntry();
            if (entry) entries.push(entry);
        }
    }

    if (entries.length === 0) {
        return null;
    }

    for (const entry of entries) {
        await readEntry(entry, '');
    }

    return collected;
}

async function extractBatchImageEntries(rawInputs) {
    const entries = [];
    let ignoredCount = 0;
    let zipCount = 0;

    for (const item of rawInputs) {
        const file = item.file || item;
        const relPath = item.relativePath || file.webkitRelativePath || file.name;
        const baseName = String(file.name || '').split('/').pop() || '';

        if (!baseName || baseName.startsWith('.') || String(relPath).includes('__MACOSX/')) {
            continue;
        }

        const ext = getFileExtension(baseName);
        if (ext === 'zip') {
            zipCount++;
            try {
                const zip = await JSZip.loadAsync(file);
                const zipEntries = Object.values(zip.files);
                for (const ze of zipEntries) {
                    if (ze.dir) continue;
                    const entryPath = ze.name || '';
                    const entryBase = entryPath.split('/').pop() || '';
                    if (!entryBase || entryBase.startsWith('.') || entryPath.includes('__MACOSX/')) {
                        continue;
                    }
                    const entryExt = getFileExtension(entryBase);
                    if (!IMAGE_MIME_BY_EXT[entryExt]) {
                        ignoredCount++;
                        continue;
                    }
                    const blob = await ze.async('blob');
                    const typedFile = new File([blob], entryBase, { type: IMAGE_MIME_BY_EXT[entryExt] });
                    entries.push({
                        file: typedFile,
                        filename: entryBase,
                        relativePath: entryPath,
                        fromZip: file.name,
                        sizeBytes: typedFile.size,
                    });
                }
            } catch {
                ignoredCount++;
            }
            continue;
        }

        if (!IMAGE_MIME_BY_EXT[ext]) {
            ignoredCount++;
            continue;
        }

        entries.push({
            file,
            filename: baseName,
            relativePath: relPath,
            fromZip: null,
            sizeBytes: file.size,
        });
    }

    return { entries, ignoredCount, zipCount };
}

async function inspectAndPrepareBatchPhoto(file) {
    let bitmap = null;
    let objectUrl = null;
    let width = 0;
    let height = 0;

    try {
        if (typeof createImageBitmap === 'function') {
            try {
                bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
                width = bitmap.width;
                height = bitmap.height;
            } catch {
                bitmap = null;
            }
        }

        if (!bitmap) {
            objectUrl = URL.createObjectURL(file);
            bitmap = await new Promise((resolve, reject) => {
                const img = new Image();
                img.onload = () => resolve(img);
                img.onerror = reject;
                img.src = objectUrl;
            });
            width = bitmap.naturalWidth || bitmap.width;
            height = bitmap.naturalHeight || bitmap.height;
        }

        if (!width || !height) {
            throw new Error('Zero-dimension image');
        }

        // Sample corners on 64x64 canvas to check if already circular transparent
        const probeSize = 64;
        const probeCanvas = document.createElement('canvas');
        probeCanvas.width = probeSize;
        probeCanvas.height = probeSize;
        const pCtx = probeCanvas.getContext('2d', { willReadFrequently: true });
        const cropSize = Math.min(width, height);
        const sx = Math.floor((width - cropSize) / 2);
        const sy = Math.floor((height - cropSize) / 2);
        pCtx.clearRect(0, 0, probeSize, probeSize);
        pCtx.drawImage(bitmap, sx, sy, cropSize, cropSize, 0, 0, probeSize, probeSize);

        const cornerAlpha = (x, y) => pCtx.getImageData(x, y, 1, 1).data[3];
        const cornersTransparent =
            cornerAlpha(0, 0) <= 15 &&
            cornerAlpha(probeSize - 1, 0) <= 15 &&
            cornerAlpha(0, probeSize - 1) <= 15 &&
            cornerAlpha(probeSize - 1, probeSize - 1) <= 15;
        const isAlreadyCircular = Math.abs(width - height) <= 2 && cornersTransparent;

        // Render 112x112 circular preview thumbnail matching server center-square circle crop
        const thumbSize = 112;
        const thumbCanvas = document.createElement('canvas');
        thumbCanvas.width = thumbSize;
        thumbCanvas.height = thumbSize;
        const tCtx = thumbCanvas.getContext('2d');
        tCtx.save();
        tCtx.beginPath();
        tCtx.arc(thumbSize / 2, thumbSize / 2, thumbSize / 2, 0, Math.PI * 2);
        tCtx.closePath();
        tCtx.clip();
        tCtx.drawImage(bitmap, sx, sy, cropSize, cropSize, 0, 0, thumbSize, thumbSize);
        tCtx.restore();
        const previewDataUrl = thumbCanvas.toDataURL('image/png');

        // Keep original bytes if compact (<= 1.4MB and <= 2048px); otherwise resize cleanly so chunked POSTs stay fast & safe
        let uploadBlob = file;
        if (file.size > 1400000 || Math.max(width, height) > 2048) {
            const targetEdge = Math.min(cropSize, 1024);
            const scale = targetEdge / cropSize;
            const outW = Math.max(targetEdge, Math.round(width * scale));
            const outH = Math.max(targetEdge, Math.round(height * scale));
            const outCanvas = document.createElement('canvas');
            outCanvas.width = outW;
            outCanvas.height = outH;
            const oCtx = outCanvas.getContext('2d');
            oCtx.drawImage(bitmap, 0, 0, outW, outH);

            const mime = cornersTransparent ? 'image/png' : 'image/jpeg';
            uploadBlob = await new Promise((resolve) => {
                outCanvas.toBlob((b) => resolve(b || file), mime, 0.94);
            });
        }

        return {
            width,
            height,
            isAlreadyCircular,
            previewDataUrl,
            uploadBlob,
        };
    } finally {
        if (bitmap && typeof bitmap.close === 'function') {
            try {
                bitmap.close();
            } catch {}
        }
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
        }
    }
}

/**
 * Load an image File into an HTMLImageElement for interactive circle cropping.
 */
function readFileAsImage(file) {
    return new Promise((resolve, reject) => {
        if (!file) {
            reject(new Error('No file provided'));
            return;
        }
        const reader = new FileReader();
        reader.onload = () => {
            const img = new Image();
            img.onload = () => resolve(img);
            img.onerror = () => reject(new Error('Could not decode image file'));
            img.src = String(reader.result || '');
        };
        reader.onerror = () => reject(new Error('Could not read selected file'));
        reader.readAsDataURL(file);
    });
}

/**
 * Render an image centered + panned + zoomed inside a circular transparent PNG data URL.
 */
function renderCircularPortraitDataUrl(img, options = {}) {
    const size = Math.max(180, Math.min(800, Number(options.outputSize || 480)));
    const zoom = Math.max(1, Math.min(4, Number(options.zoom || 1)));
    const offsetX = Number(options.offsetX || 0);
    const offsetY = Number(options.offsetY || 0);

    const canvas = document.createElement('canvas');
    canvas.width = size;
    canvas.height = size;
    const ctx = canvas.getContext('2d');
    if (!ctx || !img) {
        return '';
    }

    const natW = Math.max(1, img.naturalWidth || img.width || size);
    const natH = Math.max(1, img.naturalHeight || img.height || size);
    const baseScale = Math.max(size / natW, size / natH);
    const scale = baseScale * zoom;
    const drawW = natW * scale;
    const drawH = natH * scale;

    const maxPanX = Math.max(0, (drawW - size) / 2);
    const maxPanY = Math.max(0, (drawH - size) / 2);
    const clampedX = Math.max(-maxPanX, Math.min(maxPanX, offsetX));
    const clampedY = Math.max(-maxPanY, Math.min(maxPanY, offsetY));

    const drawX = (size - drawW) / 2 + clampedX;
    const drawY = (size - drawH) / 2 + clampedY;

    ctx.clearRect(0, 0, size, size);
    ctx.save();
    ctx.beginPath();
    ctx.arc(size / 2, size / 2, size / 2, 0, Math.PI * 2);
    ctx.closePath();
    ctx.clip();
    ctx.drawImage(img, drawX, drawY, drawW, drawH);
    ctx.restore();

    return canvas.toDataURL('image/png');
}

window.WaldoIdCardEngine = {
    loadImage,
    ensureFontsLoaded,
    renderCardToCanvas,
    exportCardJpgBlob,
    generateBatchZip,
    triggerBlobDownload,
    readFileAsImage,
    renderCircularPortraitDataUrl,
};

function clamp(value, min, max) {
    return Math.max(min, Math.min(max, value));
}

async function openPreferredCameraStream(deviceId) {
    if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
        throw new Error('Camera access is not supported in this browser.');
    }

    const attempts = deviceId
        ? [
            { audio: false, video: { deviceId: { exact: deviceId }, width: { ideal: 1280 }, height: { ideal: 720 } } },
            { audio: false, video: { deviceId: { exact: deviceId } } },
            { audio: false, video: true },
        ]
        : [
            { audio: false, video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 720 } } },
            { audio: false, video: { facingMode: 'environment' } },
            { audio: false, video: true },
        ];

    let lastError = null;
    for (const constraints of attempts) {
        try {
            return await navigator.mediaDevices.getUserMedia(constraints);
        } catch (err) {
            lastError = err;
        }
    }

    throw lastError || new Error('Unable to start camera stream.');
}

async function createNativeQrDetector() {
    if (!('BarcodeDetector' in window)) {
        return null;
    }

    try {
        if (typeof window.BarcodeDetector.getSupportedFormats === 'function') {
            const formats = await window.BarcodeDetector.getSupportedFormats();
            if (!Array.isArray(formats) || !formats.includes('qr_code')) {
                return null;
            }
        }

        return new window.BarcodeDetector({ formats: ['qr_code'] });
    } catch (_e) {
        return null;
    }
}

function createScannerOverlay(container) {
    const overlay = document.createElement('div');
    overlay.className = 'waldo-qr-reticle pointer-events-none absolute inset-0 flex items-center justify-center';

    const frame = document.createElement('div');
    frame.style.position = 'relative';
    frame.style.borderRadius = '14px';
    frame.style.boxShadow = '0 0 0 9999px rgba(0, 0, 0, 0.42)';
    frame.style.transition = 'transform 150ms ease';

    const corners = [
        { top: '-2px', left: '-2px', borderTop: '3.5px solid #ffffff', borderLeft: '3.5px solid #ffffff', borderTopLeftRadius: '10px' },
        { top: '-2px', right: '-2px', borderTop: '3.5px solid #ffffff', borderRight: '3.5px solid #ffffff', borderTopRightRadius: '10px' },
        { bottom: '-2px', left: '-2px', borderBottom: '3.5px solid #ffffff', borderLeft: '3.5px solid #ffffff', borderBottomLeftRadius: '10px' },
        { bottom: '-2px', right: '-2px', borderBottom: '3.5px solid #ffffff', borderRight: '3.5px solid #ffffff', borderBottomRightRadius: '10px' },
    ];

    const cornerNodes = corners.map((cfg) => {
        const c = document.createElement('span');
        c.style.position = 'absolute';
        c.style.width = '28px';
        c.style.height = '28px';
        c.style.transition = 'border-color 150ms ease';
        Object.assign(c.style, cfg);
        frame.appendChild(c);
        return c;
    });

    const updateSize = () => {
        const cw = container.clientWidth || 300;
        const ch = container.clientHeight || 220;
        const size = clamp(Math.round(Math.min(cw, ch) * 0.7), 128, 220);
        frame.style.width = `${size}px`;
        frame.style.height = `${size}px`;
    };

    updateSize();
    overlay.appendChild(frame);
    container.appendChild(overlay);

    return {
        updateSize,
        flashMatch() {
            cornerNodes.forEach((node) => {
                if (node.style.borderTop) node.style.borderTopColor = '#34d399';
                if (node.style.borderBottom) node.style.borderBottomColor = '#34d399';
                if (node.style.borderLeft) node.style.borderLeftColor = '#34d399';
                if (node.style.borderRight) node.style.borderRightColor = '#34d399';
            });
            setTimeout(() => {
                cornerNodes.forEach((node) => {
                    if (node.style.borderTop) node.style.borderTopColor = '#ffffff';
                    if (node.style.borderBottom) node.style.borderBottomColor = '#ffffff';
                    if (node.style.borderLeft) node.style.borderLeftColor = '#ffffff';
                    if (node.style.borderRight) node.style.borderRightColor = '#ffffff';
                });
            }, 350);
        },
        destroy() {
            overlay.remove();
        },
    };
}

window.WaldoQrScanner = {
    Html5Qrcode,
    Html5QrcodeSupportedFormats,
    async getCameras() {
        return Html5Qrcode.getCameras();
    },
    async startLiveScanner({ containerId, deviceId = null, onDecode, onError }) {
        const container = document.getElementById(containerId);
        if (!container) {
            throw new Error(`Scanner container #${containerId} not found.`);
        }

        let stopped = false;
        let paused = false;
        let scanTimer = null;
        let scanning = false;
        let passIndex = 0;
        let nativeFailCount = 0;

        const stream = await openPreferredCameraStream(deviceId);
        if (stopped) {
            stream.getTracks().forEach((t) => t.stop());
            throw new Error('Scanner stopped during initialization.');
        }

        const track = stream.getVideoTracks()[0] || null;
        const applyContinuousFocus = () => {
            if (!track || typeof track.getCapabilities !== 'function' || typeof track.applyConstraints !== 'function') {
                return;
            }
            try {
                const caps = track.getCapabilities();
                if (caps && Array.isArray(caps.focusMode) && caps.focusMode.includes('continuous')) {
                    track.applyConstraints({ advanced: [{ focusMode: 'continuous' }] }).catch(() => {});
                }
            } catch (_e) {
                // Track capabilities unsupported on virtual/desktop cameras
            }
        };
        applyContinuousFocus();

        container.innerHTML = '';
        container.style.position = 'relative';
        container.style.overflow = 'hidden';

        const video = document.createElement('video');
        video.autoplay = true;
        video.muted = true;
        video.setAttribute('muted', 'true');
        video.playsInline = true;
        video.setAttribute('playsinline', 'true');
        video.style.width = '100%';
        video.style.height = '100%';
        video.style.objectFit = 'cover';
        video.style.objectPosition = 'center center';
        video.style.display = 'block';
        container.appendChild(video);

        const decoderHostId = `${containerId}-zxing-host`;
        const decoderHost = document.createElement('div');
        decoderHost.id = decoderHostId;
        decoderHost.style.display = 'none';
        container.appendChild(decoderHost);

        const overlay = createScannerOverlay(container);
        const resizeObserver = typeof ResizeObserver === 'function'
            ? new ResizeObserver(() => overlay.updateSize())
            : null;
        resizeObserver?.observe(container);

        video.srcObject = stream;
        await video.play().catch(() => {});

        if (stopped) {
            resizeObserver?.disconnect();
            stream.getTracks().forEach((t) => t.stop());
            container.innerHTML = '';
            throw new Error('Scanner stopped.');
        }

        const zxingQr = new Html5Qrcode(decoderHostId, {
            formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE],
            useBarCodeDetectorIfSupported: false,
            verbose: false,
        });

        let nativeDetector = await createNativeQrDetector();
        const decodeCanvas = document.createElement('canvas');
        const decodeCtx = decodeCanvas.getContext('2d', { willReadFrequently: true });

        const decodeWithZxingCrop = async (cropMode) => {
            if (!decodeCtx || video.videoWidth <= 0 || video.videoHeight <= 0) {
                return null;
            }

            const vw = video.videoWidth;
            const vh = video.videoHeight;
            const cw = container.clientWidth || vw;
            const ch = container.clientHeight || vh;
            const coverScale = Math.max(cw / vw, ch / vh);
            const visW = Math.min(vw, cw / coverScale);
            const visH = Math.min(vh, ch / coverScale);
            const visMin = Math.min(visW, visH);
            const maxSquare = Math.min(vw, vh);

            let side;
            let targetSide;
            if (cropMode === 1) {
                side = maxSquare;
                targetSide = clamp(side, 320, 720);
            } else if (cropMode === 2) {
                side = clamp(Math.round(visMin * 0.58), Math.min(120, maxSquare), maxSquare);
                targetSide = clamp(Math.max(side, 480), 320, 640);
            } else {
                side = clamp(Math.round(visMin * 0.85), Math.min(120, maxSquare), maxSquare);
                targetSide = clamp(Math.max(side, 520), 320, 680);
            }

            const sx = Math.max(0, Math.round((vw - side) / 2));
            const sy = Math.max(0, Math.round((vh - side) / 2));
            const pad = 24;
            const canvasSize = targetSide + pad * 2;

            if (decodeCanvas.width !== canvasSize || decodeCanvas.height !== canvasSize) {
                decodeCanvas.width = canvasSize;
                decodeCanvas.height = canvasSize;
            }

            // Crisp white quiet-zone padding helps ZXing lock onto badges held close to borders
            decodeCtx.fillStyle = '#ffffff';
            decodeCtx.fillRect(0, 0, canvasSize, canvasSize);
            decodeCtx.imageSmoothingEnabled = false;
            decodeCtx.drawImage(video, sx, sy, side, side, pad, pad, targetSide, targetSide);

            try {
                const res = await zxingQr.qrcode.decodeAsync(decodeCanvas);
                return res?.text || null;
            } catch (_notFound) {
                return null;
            }
        };

        const tick = async () => {
            if (stopped) {
                return;
            }

            if (paused || scanning || video.readyState < 2 || video.videoWidth === 0 || video.videoHeight === 0) {
                scanTimer = setTimeout(tick, 90);
                return;
            }

            scanning = true;
            try {
                let decoded = null;

                if (nativeDetector) {
                    try {
                        const detected = await nativeDetector.detect(video);
                        nativeFailCount = 0;
                        const match = Array.isArray(detected)
                            ? detected.find((item) => typeof item?.rawValue === 'string' && item.rawValue.trim() !== '')
                            : null;
                        if (match) {
                            decoded = match.rawValue;
                        }
                    } catch (_e) {
                        nativeFailCount += 1;
                        if (nativeFailCount >= 5) {
                            nativeDetector = null;
                        }
                    }
                }

                if (!decoded && !stopped && !paused) {
                    const mode = passIndex % 3;
                    passIndex += 1;
                    decoded = await decodeWithZxingCrop(mode);
                }

                if (decoded && !stopped && !paused) {
                    overlay.flashMatch();
                    onDecode?.(decoded);
                }
            } catch (err) {
                onError?.(err);
            } finally {
                scanning = false;
                if (!stopped) {
                    scanTimer = setTimeout(tick, 85);
                }
            }
        };

        scanTimer = setTimeout(tick, 60);

        return {
            isPaused() {
                return paused;
            },
            pause(pauseVideo = true) {
                paused = true;
                if (pauseVideo && typeof video.pause === 'function') {
                    try {
                        video.pause();
                    } catch (_e) {
                        // Ignore play/pause race errors
                    }
                }
            },
            resume() {
                if (stopped) {
                    return;
                }
                paused = false;
                if (video.paused && typeof video.play === 'function') {
                    video.play().catch(() => {});
                }
                applyContinuousFocus();
            },
            refocus() {
                applyContinuousFocus();
            },
            async stop() {
                if (stopped) {
                    return;
                }
                stopped = true;
                if (scanTimer) {
                    clearTimeout(scanTimer);
                    scanTimer = null;
                }
                resizeObserver?.disconnect();
                overlay.destroy();
                stream.getTracks().forEach((t) => {
                    try {
                        t.stop();
                    } catch (_e) {
                        // Ignore
                    }
                });
                video.srcObject = null;
                container.innerHTML = '';
            },
        };
    },
};

window.WaldoIdPhotoBatch = {
    extractEmployeeCodeFromFilename,
    normalizeCodeToken,
    traverseDataTransferItems,
    extractBatchImageEntries,
    inspectAndPrepareBatchPhoto,
};
