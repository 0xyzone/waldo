import JSZip from 'jszip';
import QRCode from 'qrcode';
import { Html5Qrcode } from 'html5-qrcode';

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
        if (layer && (layer.type === 'text' || layer.type === 'variable') && layer.fontFamily) {
            const weight = layer.fontWeight || '600';
            const style = layer.fontStyle || 'normal';
            const size = Math.max(12, Number(layer.fontSize || 20));
            fontQueries.push(document.fonts.load(`${style} ${weight} ${size}px "${layer.fontFamily}"`).catch(() => null));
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

function wrapTextToLines(ctx, text, maxWidth, letterSpacing = 0) {
    const paragraphs = String(text ?? '').split(/\r?\n/);
    const lines = [];

    for (const para of paragraphs) {
        const words = para.split(/\s+/).filter(Boolean);
        if (words.length === 0) {
            lines.push('');
            continue;
        }
        let current = words[0];
        for (let i = 1; i < words.length; i++) {
            const candidate = `${current} ${words[i]}`;
            if (measureTrackedTextWidth(ctx, candidate, letterSpacing) <= maxWidth) {
                current = candidate;
            } else {
                lines.push(current);
                current = words[i];
            }
        }
        lines.push(current);
    }

    return lines;
}

function drawTextLayer(ctx, layer, textValue) {
    const x = Number(layer.x || 0);
    const y = Number(layer.y || 0);
    const w = Math.max(10, Number(layer.width || 100));
    const h = Math.max(10, Number(layer.height || 30));

    const content = applyTextTransform(textValue, layer.textTransform || 'none');
    if (!content) {
        return;
    }

    const fontFamily = layer.fontFamily || 'Plus Jakarta Sans';
    const fontWeight = layer.fontWeight || '600';
    const fontStyle = layer.fontStyle || 'normal';
    const baseSize = Math.max(8, Number(layer.fontSize || 20));
    const minSize = Math.max(8, Math.round(baseSize * 0.45));
    const letterSpacing = Number(layer.letterSpacing || 0);
    const lineHeightRatio = Number(layer.lineHeight || 1.2);
    const maxLines = Math.max(1, Number(layer.maxLines || 1));
    const autoShrink = layer.autoShrink !== false;

    let size = baseSize;
    let lines = [content];

    while (true) {
        ctx.font = `${fontStyle} ${fontWeight} ${size}px "${fontFamily}", sans-serif`;

        if (maxLines === 1) {
            const widthNeeded = measureTrackedTextWidth(ctx, content, letterSpacing);
            const lineH = size * lineHeightRatio;
            if ((widthNeeded <= w && lineH <= h + 2) || !autoShrink || size <= minSize) {
                lines = [content];
                break;
            }
        } else {
            const wrapped = wrapTextToLines(ctx, content, w, letterSpacing);
            const totalH = wrapped.length * size * lineHeightRatio;
            if ((wrapped.length <= maxLines && totalH <= h + 2) || !autoShrink || size <= minSize) {
                lines = wrapped.slice(0, maxLines);
                break;
            }
        }

        size -= 1;
    }

    const lineHeightPx = size * lineHeightRatio;
    const totalTextH = lines.length * lineHeightPx;
    const vAlign = layer.verticalAlign || 'middle';
    let startY = y;
    if (vAlign === 'middle') {
        startY = y + Math.max(0, (h - totalTextH) / 2);
    } else if (vAlign === 'bottom') {
        startY = y + Math.max(0, h - totalTextH);
    }

    ctx.fillStyle = layer.color || '#0f172a';
    ctx.textBaseline = 'top';

    const align = layer.align || 'left';

    lines.forEach((line, idx) => {
        let lineText = line;
        if (idx === lines.length - 1 && measureTrackedTextWidth(ctx, lineText, letterSpacing) > w + 2) {
            while (lineText.length > 1 && measureTrackedTextWidth(ctx, `${lineText}…`, letterSpacing) > w) {
                lineText = lineText.slice(0, -1);
            }
            lineText = `${lineText}…`;
        }

        const lineW = measureTrackedTextWidth(ctx, lineText, letterSpacing);
        let drawX = x;
        if (align === 'center') {
            drawX = x + (w - lineW) / 2;
        } else if (align === 'right') {
            drawX = x + w - lineW;
        }
        const drawY = startY + idx * lineHeightPx;

        if (!letterSpacing) {
            ctx.textAlign = 'left';
            ctx.fillText(lineText, drawX, drawY);
        } else {
            ctx.textAlign = 'left';
            let cursorX = drawX;
            for (let i = 0; i < lineText.length; i++) {
                const ch = lineText[i];
                ctx.fillText(ch, cursorX, drawY);
                cursorX += ctx.measureText(ch).width + letterSpacing;
            }
        }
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

window.WaldoIdCardEngine = {
    loadImage,
    ensureFontsLoaded,
    renderCardToCanvas,
    exportCardJpgBlob,
    generateBatchZip,
    triggerBlobDownload,
};

window.WaldoQrScanner = {
    Html5Qrcode,
    async getCameras() {
        return Html5Qrcode.getCameras();
    },
};
