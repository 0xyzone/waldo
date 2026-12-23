<?php

namespace App\Models;

use App\Traits\HasActionLogs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class IdCardTemplate extends Model
{
    use HasActionLogs;

    public const ARTWORK_DISK = 'public';

    public const ARTWORK_DIRECTORY = 'id-card-templates';

    public const SETTING_DEFAULT_WIDTH_MM = 'id_card_default_width_mm';

    public const SETTING_DEFAULT_HEIGHT_MM = 'id_card_default_height_mm';

    public const SETTING_DEFAULT_ORIENTATION = 'id_card_default_orientation';

    public const SETTING_DEFAULT_DPI = 'id_card_default_dpi';

    public const SETTING_DEFAULT_BLEED_MM = 'id_card_default_bleed_mm';

    public const SETTING_DEFAULT_JPG_QUALITY = 'id_card_default_jpg_quality';

    public const DEFAULT_WIDTH_MM = 55.0;

    public const DEFAULT_HEIGHT_MM = 85.0;

    public const DEFAULT_ORIENTATION = 'portrait';

    public const DEFAULT_DPI = 300;

    public const DEFAULT_BLEED_MM = 0.0;

    public const DEFAULT_JPG_QUALITY = 96;

    protected ?string $pendingOldBackgroundDelete = null;

    protected $fillable = [
        'name',
        'description',
        'orientation',
        'width_mm',
        'height_mm',
        'dpi',
        'bleed_mm',
        'corner_radius_mm',
        'jpg_quality',
        'background_type',
        'background_color',
        'background_image_path',
        'background_image_fit',
        'background_gradient',
        'layers',
        'is_default',
        'is_active',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'width_mm' => 'decimal:2',
            'height_mm' => 'decimal:2',
            'dpi' => 'integer',
            'bleed_mm' => 'decimal:2',
            'corner_radius_mm' => 'decimal:2',
            'jpg_quality' => 'integer',
            'background_gradient' => 'array',
            'layers' => 'array',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (IdCardTemplate $template): void {
            $template->created_by ??= Auth::id();
            $template->updated_by = Auth::id();
        });

        static::updating(function (IdCardTemplate $template): void {
            $template->updated_by = Auth::id();

            if ($template->isDirty('background_image_path')) {
                $oldPath = $template->getOriginal('background_image_path');
                $oldPath = is_string($oldPath) && trim($oldPath) !== '' ? ltrim($oldPath, '/') : null;
                $newPath = is_string($template->background_image_path) ? ltrim(trim($template->background_image_path), '/') : '';

                if ($oldPath !== null && $oldPath !== $newPath) {
                    $template->pendingOldBackgroundDelete = $oldPath;
                }
            }
        });

        static::saved(function (IdCardTemplate $template): void {
            if ($template->is_default) {
                static::query()
                    ->where('id', '!=', $template->id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            if ($template->pendingOldBackgroundDelete !== null) {
                $oldPath = $template->pendingOldBackgroundDelete;
                $template->pendingOldBackgroundDelete = null;

                if ($oldPath !== $template->background_image_path && Storage::disk(self::ARTWORK_DISK)->exists($oldPath)) {
                    Storage::disk(self::ARTWORK_DISK)->delete($oldPath);
                }
            }
        });

        static::deleted(function (IdCardTemplate $template): void {
            $bgPath = is_string($template->background_image_path) ? ltrim(trim($template->background_image_path), '/') : '';
            if ($bgPath !== '' && Storage::disk(self::ARTWORK_DISK)->exists($bgPath)) {
                Storage::disk(self::ARTWORK_DISK)->delete($bgPath);
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getBackgroundImageUrlAttribute(): ?string
    {
        $path = is_string($this->background_image_path) ? ltrim(trim($this->background_image_path), '/') : '';
        if ($path === '') {
            return null;
        }

        return asset('storage/'.$path);
    }

    public static function mmToPx(float $mm, int $dpi): int
    {
        return max(1, (int) round(($mm / 25.4) * max(72, $dpi)));
    }

    public function getTrimWidthPx(): int
    {
        return self::mmToPx((float) ($this->width_mm ?: self::DEFAULT_WIDTH_MM), (int) ($this->dpi ?: self::DEFAULT_DPI));
    }

    public function getTrimHeightPx(): int
    {
        return self::mmToPx((float) ($this->height_mm ?: self::DEFAULT_HEIGHT_MM), (int) ($this->dpi ?: self::DEFAULT_DPI));
    }

    public function getBleedPx(): int
    {
        $bleedMm = (float) ($this->bleed_mm ?? 0);

        return $bleedMm > 0 ? self::mmToPx($bleedMm, (int) ($this->dpi ?: self::DEFAULT_DPI)) : 0;
    }

    public function getCanvasWidthPx(): int
    {
        return $this->getTrimWidthPx() + ($this->getBleedPx() * 2);
    }

    public function getCanvasHeightPx(): int
    {
        return $this->getTrimHeightPx() + ($this->getBleedPx() * 2);
    }

    public function getCornerRadiusPx(): int
    {
        $radiusMm = (float) ($this->corner_radius_mm ?? 0);

        return $radiusMm > 0 ? self::mmToPx($radiusMm, (int) ($this->dpi ?: self::DEFAULT_DPI)) : 0;
    }

    /**
     * @return array{
     *     width_mm: float,
     *     height_mm: float,
     *     orientation: string,
     *     dpi: int,
     *     bleed_mm: float,
     *     jpg_quality: int,
     * }
     */
    public static function getPrintDefaults(): array
    {
        $orientation = AppSetting::get(self::SETTING_DEFAULT_ORIENTATION, self::DEFAULT_ORIENTATION);
        if (! in_array($orientation, ['portrait', 'landscape'], true)) {
            $orientation = self::DEFAULT_ORIENTATION;
        }

        $width = (float) (AppSetting::get(self::SETTING_DEFAULT_WIDTH_MM, (string) self::DEFAULT_WIDTH_MM) ?? self::DEFAULT_WIDTH_MM);
        $height = (float) (AppSetting::get(self::SETTING_DEFAULT_HEIGHT_MM, (string) self::DEFAULT_HEIGHT_MM) ?? self::DEFAULT_HEIGHT_MM);
        $dpi = (int) (AppSetting::get(self::SETTING_DEFAULT_DPI, (string) self::DEFAULT_DPI) ?? self::DEFAULT_DPI);
        $bleed = (float) (AppSetting::get(self::SETTING_DEFAULT_BLEED_MM, (string) self::DEFAULT_BLEED_MM) ?? self::DEFAULT_BLEED_MM);
        $quality = (int) (AppSetting::get(self::SETTING_DEFAULT_JPG_QUALITY, (string) self::DEFAULT_JPG_QUALITY) ?? self::DEFAULT_JPG_QUALITY);

        return [
            'width_mm' => $width > 10 ? $width : self::DEFAULT_WIDTH_MM,
            'height_mm' => $height > 10 ? $height : self::DEFAULT_HEIGHT_MM,
            'orientation' => $orientation,
            'dpi' => max(72, min(1200, $dpi)),
            'bleed_mm' => max(0.0, min(10.0, $bleed)),
            'jpg_quality' => max(60, min(100, $quality)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toStudioSchema(): array
    {
        $dpi = (int) ($this->dpi ?: self::DEFAULT_DPI);
        $trimW = $this->getTrimWidthPx();
        $trimH = $this->getTrimHeightPx();
        $bleedPx = $this->getBleedPx();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'orientation' => $this->orientation ?: 'portrait',
            'width_mm' => (float) ($this->width_mm ?: self::DEFAULT_WIDTH_MM),
            'height_mm' => (float) ($this->height_mm ?: self::DEFAULT_HEIGHT_MM),
            'dpi' => $dpi,
            'bleed_mm' => (float) ($this->bleed_mm ?? 0),
            'corner_radius_mm' => (float) ($this->corner_radius_mm ?? 3),
            'jpg_quality' => (int) ($this->jpg_quality ?: self::DEFAULT_JPG_QUALITY),
            'trim_width_px' => $trimW,
            'trim_height_px' => $trimH,
            'bleed_px' => $bleedPx,
            'canvas_width_px' => $trimW + ($bleedPx * 2),
            'canvas_height_px' => $trimH + ($bleedPx * 2),
            'corner_radius_px' => $this->getCornerRadiusPx(),
            'background_type' => $this->background_type ?: 'gradient',
            'background_color' => $this->background_color ?: '#ffffff',
            'background_image_path' => $this->background_image_path,
            'background_image_url' => $this->background_image_url,
            'background_image_fit' => $this->background_image_fit ?: 'cover',
            'background_gradient' => is_array($this->background_gradient) ? $this->background_gradient : [
                'type' => 'linear',
                'angle' => 155,
                'stops' => [
                    ['offset' => 0, 'color' => '#ffffff'],
                    ['offset' => 0.72, 'color' => '#f8fafc'],
                    ['offset' => 1, 'color' => '#ffedd5'],
                ],
            ],
            'layers' => is_array($this->layers) ? array_values($this->layers) : [],
        ];
    }

    /**
     * Generate a clean starter template layer set scaled proportionally to any card size/DPI.
     *
     * @return list<array<string, mixed>>
     */
    public static function buildStarterLayers(int $trimW, int $trimH): array
    {
        $isLandscape = $trimW > $trimH;
        $u = min($trimW, $trimH);

        if ($isLandscape) {
            return [
                [
                    'id' => 'layer_header_bar',
                    'name' => 'Left Brand Panel',
                    'type' => 'shape',
                    'shapeType' => 'rect',
                    'x' => 0,
                    'y' => 0,
                    'width' => (int) round($trimW * 0.34),
                    'height' => $trimH,
                    'rotation' => 0,
                    'opacity' => 1,
                    'visible' => true,
                    'locked' => false,
                    'fillType' => 'gradient',
                    'fillColor' => '#0f172a',
                    'gradient' => [
                        'type' => 'linear',
                        'angle' => 160,
                        'stops' => [
                            ['offset' => 0, 'color' => '#0f172a'],
                            ['offset' => 1, 'color' => '#1e293b'],
                        ],
                    ],
                    'strokeColor' => '#000000',
                    'strokeWidth' => 0,
                    'borderRadius' => 0,
                ],
                [
                    'id' => 'layer_accent_strip',
                    'name' => 'Accent Strip',
                    'type' => 'shape',
                    'shapeType' => 'rect',
                    'x' => (int) round($trimW * 0.34),
                    'y' => 0,
                    'width' => max(6, (int) round($trimW * 0.012)),
                    'height' => $trimH,
                    'rotation' => 0,
                    'opacity' => 1,
                    'visible' => true,
                    'locked' => false,
                    'fillType' => 'gradient',
                    'fillColor' => '#f97316',
                    'gradient' => [
                        'type' => 'linear',
                        'angle' => 180,
                        'stops' => [
                            ['offset' => 0, 'color' => '#f97316'],
                            ['offset' => 1, 'color' => '#ea580c'],
                        ],
                    ],
                    'strokeColor' => '#000000',
                    'strokeWidth' => 0,
                    'borderRadius' => 0,
                ],
                [
                    'id' => 'layer_title',
                    'name' => 'Header Title',
                    'type' => 'text',
                    'text' => 'STAFF ID CARD',
                    'x' => (int) round($trimW * 0.40),
                    'y' => (int) round($trimH * 0.09),
                    'width' => (int) round($trimW * 0.54),
                    'height' => (int) round($trimH * 0.08),
                    'rotation' => 0,
                    'opacity' => 1,
                    'visible' => true,
                    'locked' => false,
                    'fontFamily' => 'Plus Jakarta Sans',
                    'fontSize' => max(16, (int) round($u * 0.042)),
                    'fontWeight' => '800',
                    'fontStyle' => 'normal',
                    'color' => '#ea580c',
                    'align' => 'left',
                    'verticalAlign' => 'middle',
                    'textTransform' => 'uppercase',
                    'letterSpacing' => 2,
                    'lineHeight' => 1.15,
                    'maxLines' => 1,
                    'autoShrink' => true,
                ],
                [
                    'id' => 'layer_photo',
                    'name' => 'Employee Photo (Circle)',
                    'type' => 'photo',
                    'shape' => 'circle',
                    'x' => (int) round($trimW * 0.055),
                    'y' => (int) round(($trimH - round($u * 0.46)) * 0.42),
                    'width' => (int) round($u * 0.46),
                    'height' => (int) round($u * 0.46),
                    'rotation' => 0,
                    'opacity' => 1,
                    'visible' => true,
                    'locked' => false,
                    'borderColor' => '#f97316',
                    'borderWidth' => max(4, (int) round($u * 0.012)),
                    'placeholderBg' => '#e2e8f0',
                    'placeholderTextColor' => '#64748b',
                    'shadow' => true,
                ],
                [
                    'id' => 'layer_name',
                    'name' => 'Employee Name',
                    'type' => 'variable',
                    'variableKey' => 'name',
                    'prefix' => '',
                    'suffix' => '',
                    'fallbackText' => 'Employee Name',
                    'x' => (int) round($trimW * 0.40),
                    'y' => (int) round($trimH * 0.23),
                    'width' => (int) round($trimW * 0.54),
                    'height' => (int) round($trimH * 0.14),
                    'rotation' => 0,
                    'opacity' => 1,
                    'visible' => true,
                    'locked' => false,
                    'fontFamily' => 'Plus Jakarta Sans',
                    'fontSize' => max(22, (int) round($u * 0.068)),
                    'fontWeight' => '800',
                    'fontStyle' => 'normal',
                    'color' => '#0f172a',
                    'align' => 'left',
                    'verticalAlign' => 'top',
                    'textTransform' => 'none',
                    'letterSpacing' => 0,
                    'lineHeight' => 1.15,
                    'maxLines' => 2,
                    'autoShrink' => true,
                ],
                [
                    'id' => 'layer_designation',
                    'name' => 'Designation',
                    'type' => 'variable',
                    'variableKey' => 'designation',
                    'prefix' => '',
                    'suffix' => '',
                    'fallbackText' => 'Designation',
                    'x' => (int) round($trimW * 0.40),
                    'y' => (int) round($trimH * 0.40),
                    'width' => (int) round($trimW * 0.54),
                    'height' => (int) round($trimH * 0.08),
                    'rotation' => 0,
                    'opacity' => 1,
                    'visible' => true,
                    'locked' => false,
                    'fontFamily' => 'Plus Jakarta Sans',
                    'fontSize' => max(16, (int) round($u * 0.044)),
                    'fontWeight' => '600',
                    'fontStyle' => 'normal',
                    'color' => '#334155',
                    'align' => 'left',
                    'verticalAlign' => 'middle',
                    'textTransform' => 'none',
                    'letterSpacing' => 0,
                    'lineHeight' => 1.2,
                    'maxLines' => 1,
                    'autoShrink' => true,
                ],
                [
                    'id' => 'layer_department',
                    'name' => 'Department',
                    'type' => 'variable',
                    'variableKey' => 'department',
                    'prefix' => 'Dept: ',
                    'suffix' => '',
                    'fallbackText' => 'Department',
                    'x' => (int) round($trimW * 0.40),
                    'y' => (int) round($trimH * 0.50),
                    'width' => (int) round($trimW * 0.54),
                    'height' => (int) round($trimH * 0.07),
                    'rotation' => 0,
                    'opacity' => 1,
                    'visible' => true,
                    'locked' => false,
                    'fontFamily' => 'Plus Jakarta Sans',
                    'fontSize' => max(14, (int) round($u * 0.038)),
                    'fontWeight' => '600',
                    'fontStyle' => 'normal',
                    'color' => '#475569',
                    'align' => 'left',
                    'verticalAlign' => 'middle',
                    'textTransform' => 'none',
                    'letterSpacing' => 0,
                    'lineHeight' => 1.2,
                    'maxLines' => 1,
                    'autoShrink' => true,
                ],
                [
                    'id' => 'layer_code',
                    'name' => 'Employee Code',
                    'type' => 'variable',
                    'variableKey' => 'employee_code',
                    'prefix' => '',
                    'suffix' => '',
                    'fallbackText' => 'CWD001',
                    'x' => (int) round($trimW * 0.04),
                    'y' => (int) round($trimH * 0.72),
                    'width' => (int) round($trimW * 0.26),
                    'height' => (int) round($trimH * 0.11),
                    'rotation' => 0,
                    'opacity' => 1,
                    'visible' => true,
                    'locked' => false,
                    'fontFamily' => 'Plus Jakarta Sans',
                    'fontSize' => max(18, (int) round($u * 0.055)),
                    'fontWeight' => '800',
                    'fontStyle' => 'normal',
                    'color' => '#ffffff',
                    'align' => 'center',
                    'verticalAlign' => 'middle',
                    'textTransform' => 'uppercase',
                    'letterSpacing' => 1,
                    'lineHeight' => 1.1,
                    'maxLines' => 1,
                    'autoShrink' => true,
                ],
                [
                    'id' => 'layer_expiry',
                    'name' => 'Expiry Date',
                    'type' => 'variable',
                    'variableKey' => 'expiry_date',
                    'prefix' => 'Valid Till: ',
                    'suffix' => '',
                    'fallbackText' => '31 Dec 2027',
                    'x' => (int) round($trimW * 0.40),
                    'y' => (int) round($trimH * 0.79),
                    'width' => (int) round($trimW * 0.36),
                    'height' => (int) round($trimH * 0.08),
                    'rotation' => 0,
                    'opacity' => 1,
                    'visible' => true,
                    'locked' => false,
                    'fontFamily' => 'Plus Jakarta Sans',
                    'fontSize' => max(13, (int) round($u * 0.034)),
                    'fontWeight' => '700',
                    'fontStyle' => 'normal',
                    'color' => '#475569',
                    'align' => 'left',
                    'verticalAlign' => 'middle',
                    'textTransform' => 'none',
                    'letterSpacing' => 0,
                    'lineHeight' => 1.2,
                    'maxLines' => 1,
                    'autoShrink' => true,
                ],
                [
                    'id' => 'layer_qr',
                    'name' => 'Security QR Code',
                    'type' => 'qr_code',
                    'x' => (int) round($trimW * 0.78),
                    'y' => (int) round($trimH * 0.65),
                    'width' => (int) round($u * 0.25),
                    'height' => (int) round($u * 0.25),
                    'rotation' => 0,
                    'opacity' => 1,
                    'visible' => true,
                    'locked' => false,
                    'darkColor' => '#0f172a',
                    'lightColor' => '#ffffff',
                    'transparentBg' => false,
                    'margin' => 1,
                    'errorCorrection' => 'M',
                    'borderRadius' => max(6, (int) round($u * 0.02)),
                ],
            ];
        }

        // Portrait 55mm x 85mm default starter layout
        $photoSize = (int) round($u * 0.50);

        return [
            [
                'id' => 'layer_header_band',
                'name' => 'Top Dark Banner',
                'type' => 'shape',
                'shapeType' => 'rect',
                'x' => 0,
                'y' => 0,
                'width' => $trimW,
                'height' => (int) round($trimH * 0.28),
                'rotation' => 0,
                'opacity' => 1,
                'visible' => true,
                'locked' => false,
                'fillType' => 'gradient',
                'fillColor' => '#0f172a',
                'gradient' => [
                    'type' => 'linear',
                    'angle' => 145,
                    'stops' => [
                        ['offset' => 0, 'color' => '#0f172a'],
                        ['offset' => 1, 'color' => '#1e293b'],
                    ],
                ],
                'strokeColor' => '#000000',
                'strokeWidth' => 0,
                'borderRadius' => 0,
            ],
            [
                'id' => 'layer_accent_line',
                'name' => 'Accent Divider',
                'type' => 'shape',
                'shapeType' => 'rect',
                'x' => 0,
                'y' => (int) round($trimH * 0.28),
                'width' => $trimW,
                'height' => max(8, (int) round($trimH * 0.01)),
                'rotation' => 0,
                'opacity' => 1,
                'visible' => true,
                'locked' => false,
                'fillType' => 'gradient',
                'fillColor' => '#f97316',
                'gradient' => [
                    'type' => 'linear',
                    'angle' => 90,
                    'stops' => [
                        ['offset' => 0, 'color' => '#ea580c'],
                        ['offset' => 1, 'color' => '#fb923c'],
                    ],
                ],
                'strokeColor' => '#000000',
                'strokeWidth' => 0,
                'borderRadius' => 0,
            ],
            [
                'id' => 'layer_brand_title',
                'name' => 'Company Title',
                'type' => 'text',
                'text' => 'WALDO DYNASTY',
                'x' => (int) round($trimW * 0.08),
                'y' => (int) round($trimH * 0.055),
                'width' => (int) round($trimW * 0.84),
                'height' => (int) round($trimH * 0.065),
                'rotation' => 0,
                'opacity' => 1,
                'visible' => true,
                'locked' => false,
                'fontFamily' => 'Plus Jakarta Sans',
                'fontSize' => max(22, (int) round($u * 0.062)),
                'fontWeight' => '800',
                'fontStyle' => 'normal',
                'color' => '#ffffff',
                'align' => 'center',
                'verticalAlign' => 'middle',
                'textTransform' => 'uppercase',
                'letterSpacing' => 2,
                'lineHeight' => 1.15,
                'maxLines' => 1,
                'autoShrink' => true,
            ],
            [
                'id' => 'layer_photo',
                'name' => 'Employee Photo (Circle)',
                'type' => 'photo',
                'shape' => 'circle',
                'x' => (int) round(($trimW - $photoSize) / 2),
                'y' => (int) round($trimH * 0.14),
                'width' => $photoSize,
                'height' => $photoSize,
                'rotation' => 0,
                'opacity' => 1,
                'visible' => true,
                'locked' => false,
                'borderColor' => '#ffffff',
                'borderWidth' => max(8, (int) round($u * 0.018)),
                'placeholderBg' => '#e2e8f0',
                'placeholderTextColor' => '#64748b',
                'shadow' => true,
            ],
            [
                'id' => 'layer_name',
                'name' => 'Employee Name',
                'type' => 'variable',
                'variableKey' => 'name',
                'prefix' => '',
                'suffix' => '',
                'fallbackText' => 'Employee Name',
                'x' => (int) round($trimW * 0.07),
                'y' => (int) round($trimH * 0.49),
                'width' => (int) round($trimW * 0.86),
                'height' => (int) round($trimH * 0.095),
                'rotation' => 0,
                'opacity' => 1,
                'visible' => true,
                'locked' => false,
                'fontFamily' => 'Plus Jakarta Sans',
                'fontSize' => max(26, (int) round($u * 0.072)),
                'fontWeight' => '800',
                'fontStyle' => 'normal',
                'color' => '#0f172a',
                'align' => 'center',
                'verticalAlign' => 'middle',
                'textTransform' => 'none',
                'letterSpacing' => 0,
                'lineHeight' => 1.15,
                'maxLines' => 2,
                'autoShrink' => true,
            ],
            [
                'id' => 'layer_designation',
                'name' => 'Designation',
                'type' => 'variable',
                'variableKey' => 'designation',
                'prefix' => '',
                'suffix' => '',
                'fallbackText' => 'Designation',
                'x' => (int) round($trimW * 0.08),
                'y' => (int) round($trimH * 0.585),
                'width' => (int) round($trimW * 0.84),
                'height' => (int) round($trimH * 0.055),
                'rotation' => 0,
                'opacity' => 1,
                'visible' => true,
                'locked' => false,
                'fontFamily' => 'Plus Jakarta Sans',
                'fontSize' => max(18, (int) round($u * 0.044)),
                'fontWeight' => '700',
                'fontStyle' => 'normal',
                'color' => '#ea580c',
                'align' => 'center',
                'verticalAlign' => 'middle',
                'textTransform' => 'none',
                'letterSpacing' => 0,
                'lineHeight' => 1.2,
                'maxLines' => 1,
                'autoShrink' => true,
            ],
            [
                'id' => 'layer_department',
                'name' => 'Department',
                'type' => 'variable',
                'variableKey' => 'department',
                'prefix' => '',
                'suffix' => '',
                'fallbackText' => 'Department',
                'x' => (int) round($trimW * 0.08),
                'y' => (int) round($trimH * 0.64),
                'width' => (int) round($trimW * 0.84),
                'height' => (int) round($trimH * 0.048),
                'rotation' => 0,
                'opacity' => 1,
                'visible' => true,
                'locked' => false,
                'fontFamily' => 'Plus Jakarta Sans',
                'fontSize' => max(16, (int) round($u * 0.038)),
                'fontWeight' => '600',
                'fontStyle' => 'normal',
                'color' => '#475569',
                'align' => 'center',
                'verticalAlign' => 'middle',
                'textTransform' => 'none',
                'letterSpacing' => 0,
                'lineHeight' => 1.2,
                'maxLines' => 1,
                'autoShrink' => true,
            ],
            [
                'id' => 'layer_code',
                'name' => 'Employee Code',
                'type' => 'variable',
                'variableKey' => 'employee_code',
                'prefix' => 'ID: ',
                'suffix' => '',
                'fallbackText' => 'CWD001',
                'x' => (int) round($trimW * 0.08),
                'y' => (int) round($trimH * 0.725),
                'width' => (int) round($trimW * 0.52),
                'height' => (int) round($trimH * 0.055),
                'rotation' => 0,
                'opacity' => 1,
                'visible' => true,
                'locked' => false,
                'fontFamily' => 'Plus Jakarta Sans',
                'fontSize' => max(18, (int) round($u * 0.045)),
                'fontWeight' => '800',
                'fontStyle' => 'normal',
                'color' => '#0f172a',
                'align' => 'left',
                'verticalAlign' => 'middle',
                'textTransform' => 'uppercase',
                'letterSpacing' => 0,
                'lineHeight' => 1.2,
                'maxLines' => 1,
                'autoShrink' => true,
            ],
            [
                'id' => 'layer_issued',
                'name' => 'Issued Date',
                'type' => 'variable',
                'variableKey' => 'issued_date',
                'prefix' => 'Issued: ',
                'suffix' => '',
                'fallbackText' => '01 Jan 2027',
                'x' => (int) round($trimW * 0.08),
                'y' => (int) round($trimH * 0.785),
                'width' => (int) round($trimW * 0.54),
                'height' => (int) round($trimH * 0.045),
                'rotation' => 0,
                'opacity' => 1,
                'visible' => true,
                'locked' => false,
                'fontFamily' => 'Plus Jakarta Sans',
                'fontSize' => max(13, (int) round($u * 0.031)),
                'fontWeight' => '600',
                'fontStyle' => 'normal',
                'color' => '#475569',
                'align' => 'left',
                'verticalAlign' => 'middle',
                'textTransform' => 'none',
                'letterSpacing' => 0,
                'lineHeight' => 1.2,
                'maxLines' => 1,
                'autoShrink' => true,
            ],
            [
                'id' => 'layer_expiry',
                'name' => 'Expiry Date',
                'type' => 'variable',
                'variableKey' => 'expiry_date',
                'prefix' => 'Expiry: ',
                'suffix' => '',
                'fallbackText' => '31 Dec 2027',
                'x' => (int) round($trimW * 0.08),
                'y' => (int) round($trimH * 0.835),
                'width' => (int) round($trimW * 0.54),
                'height' => (int) round($trimH * 0.045),
                'rotation' => 0,
                'opacity' => 1,
                'visible' => true,
                'locked' => false,
                'fontFamily' => 'Plus Jakarta Sans',
                'fontSize' => max(13, (int) round($u * 0.031)),
                'fontWeight' => '700',
                'fontStyle' => 'normal',
                'color' => '#dc2626',
                'align' => 'left',
                'verticalAlign' => 'middle',
                'textTransform' => 'none',
                'letterSpacing' => 0,
                'lineHeight' => 1.2,
                'maxLines' => 1,
                'autoShrink' => true,
            ],
            [
                'id' => 'layer_qr',
                'name' => 'Security QR Code',
                'type' => 'qr_code',
                'x' => (int) round($trimW * 0.65),
                'y' => (int) round($trimH * 0.72),
                'width' => (int) round($u * 0.27),
                'height' => (int) round($u * 0.27),
                'rotation' => 0,
                'opacity' => 1,
                'visible' => true,
                'locked' => false,
                'darkColor' => '#0f172a',
                'lightColor' => '#ffffff',
                'transparentBg' => false,
                'margin' => 1,
                'errorCorrection' => 'M',
                'borderRadius' => max(6, (int) round($u * 0.02)),
            ],
        ];
    }
}
