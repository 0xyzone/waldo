<?php

namespace App\Models;

use App\Traits\HasActionLogs;
use GdImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class EmployeeIdPhoto extends Model
{
    use HasActionLogs;

    public const PHOTO_DISK = 'public';

    public const PHOTO_DIRECTORY = 'employee-id-photos';

    public const MAX_DIMENSION = 1024;

    protected ?string $pendingOldPhotoDelete = null;

    protected $fillable = [
        'employee_code',
        'photo_path',
        'uploaded_by',
        'photo_uploaded_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'photo_uploaded_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (EmployeeIdPhoto $record): void {
            if (! $record->isDirty('photo_path')) {
                return;
            }

            $oldPath = $record->getOriginal('photo_path');
            $oldPath = is_string($oldPath) && trim($oldPath) !== '' ? ltrim($oldPath, '/') : null;

            $newPath = is_string($record->photo_path) ? ltrim(trim($record->photo_path), '/') : '';

            if ($newPath === '') {
                $record->photo_path = null;
                $record->uploaded_by = null;
                $record->photo_uploaded_at = null;
                $record->pendingOldPhotoDelete = $oldPath;

                return;
            }

            $normalizedPath = self::normalizeUploadedPhotoToCircularPng(
                $newPath,
                (string) $record->employee_code
            );

            $record->photo_path = $normalizedPath;
            $record->uploaded_by = Auth::id();
            $record->photo_uploaded_at = now();

            if ($oldPath !== null && $oldPath !== $normalizedPath) {
                $record->pendingOldPhotoDelete = $oldPath;
            }
        });

        static::saved(function (EmployeeIdPhoto $record): void {
            if ($record->pendingOldPhotoDelete !== null) {
                $oldPath = $record->pendingOldPhotoDelete;
                $record->pendingOldPhotoDelete = null;

                if ($oldPath !== $record->photo_path && Storage::disk(self::PHOTO_DISK)->exists($oldPath)) {
                    Storage::disk(self::PHOTO_DISK)->delete($oldPath);
                }
            }
        });

        static::deleted(function (EmployeeIdPhoto $record): void {
            $path = is_string($record->photo_path) ? ltrim(trim($record->photo_path), '/') : '';
            if ($path !== '' && Storage::disk(self::PHOTO_DISK)->exists($path)) {
                Storage::disk(self::PHOTO_DISK)->delete($path);
            }
        });
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_code', 'employee_code');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function hasPhoto(): bool
    {
        return is_string($this->photo_path) && trim($this->photo_path) !== '';
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if (! $this->hasPhoto()) {
            return null;
        }

        $version = $this->photo_uploaded_at?->timestamp ?? $this->updated_at?->timestamp ?? time();

        return asset('storage/'.ltrim((string) $this->photo_path, '/')).'?v='.$version;
    }

    public function getDownloadFilenameAttribute(): string
    {
        return self::canonicalFilename((string) $this->employee_code);
    }

    public static function canonicalFilename(string $employeeCode): string
    {
        $clean = strtolower((string) preg_replace('/[^a-z0-9_-]/i', '', trim($employeeCode)));

        return ($clean !== '' ? $clean : 'employee').'.png';
    }

    public static function canonicalStoragePath(string $employeeCode): string
    {
        return self::PHOTO_DIRECTORY.'/'.self::canonicalFilename($employeeCode);
    }

    /**
     * Convert any uploaded raster photo (PNG, JPG, JPEG, WebP) into a circular
     * 1:1 transparent-corner PNG named by lowercase employee code on the public disk.
     */
    public static function normalizeUploadedPhotoToCircularPng(string $sourcePath, string $employeeCode): string
    {
        $disk = Storage::disk(self::PHOTO_DISK);
        $sourcePath = ltrim(trim($sourcePath), '/');

        if (! $disk->exists($sourcePath)) {
            return $sourcePath;
        }

        $bytes = $disk->get($sourcePath);
        if (! is_string($bytes) || $bytes === '') {
            return $sourcePath;
        }

        $src = self::createGdImageWithOrientation($bytes);
        if (! $src instanceof GdImage) {
            return $sourcePath;
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);
        $cropSize = min($srcW, $srcH);
        if ($cropSize < 1) {
            unset($src);

            return $sourcePath;
        }

        $srcX = (int) floor(($srcW - $cropSize) / 2);
        $srcY = (int) floor(($srcH - $cropSize) / 2);
        $targetSize = min($cropSize, self::MAX_DIMENSION);

        $square = imagecreatetruecolor($targetSize, $targetSize);
        if (! $square instanceof GdImage) {
            unset($src);

            return $sourcePath;
        }

        imagealphablending($square, false);
        imagesavealpha($square, true);
        $transparent = imagecolorallocatealpha($square, 0, 0, 0, 127);
        imagefill($square, 0, 0, $transparent);
        imagecopyresampled($square, $src, 0, 0, $srcX, $srcY, $targetSize, $targetSize, $cropSize, $cropSize);
        unset($src);

        $dest = imagecreatetruecolor($targetSize, $targetSize);
        if (! $dest instanceof GdImage) {
            unset($square);

            return $sourcePath;
        }

        imagealphablending($dest, false);
        imagesavealpha($dest, true);
        imagefill($dest, 0, 0, imagecolorallocatealpha($dest, 0, 0, 0, 127));

        $centerX = ($targetSize - 1) / 2.0;
        $centerY = ($targetSize - 1) / 2.0;
        $radius = $targetSize / 2.0;
        $innerRadius = max(0.0, $radius - 1.0);
        $outerRadius = $radius + 0.5;
        $innerSq = $innerRadius * $innerRadius;
        $outerSq = $outerRadius * $outerRadius;
        $transparentPixel = 0x7F000000;

        for ($y = 0; $y < $targetSize; $y++) {
            $dy = $y - $centerY;
            $dySq = $dy * $dy;

            for ($x = 0; $x < $targetSize; $x++) {
                $dx = $x - $centerX;
                $distSq = ($dx * $dx) + $dySq;

                if ($distSq >= $outerSq) {
                    imagesetpixel($dest, $x, $y, $transparentPixel);

                    continue;
                }

                $rgba = imagecolorat($square, $x, $y);
                if ($distSq <= $innerSq) {
                    imagesetpixel($dest, $x, $y, $rgba);

                    continue;
                }

                $dist = sqrt($distSq);
                $coverage = max(0.0, min(1.0, ($outerRadius - $dist) / ($outerRadius - $innerRadius)));
                $rimAlpha = (int) round((1.0 - $coverage) * 127.0);
                $srcAlpha = ($rgba >> 24) & 0x7F;
                $finalAlpha = max($srcAlpha, $rimAlpha);
                $rgb = $rgba & 0x00FFFFFF;

                imagesetpixel($dest, $x, $y, ($finalAlpha << 24) | $rgb);
            }
        }

        unset($square);

        ob_start();
        $encoded = imagepng($dest, null, 6);
        $pngBytes = ob_get_clean();
        unset($dest);

        if (! $encoded || ! is_string($pngBytes) || $pngBytes === '') {
            return $sourcePath;
        }

        $targetPath = self::canonicalStoragePath($employeeCode);
        $disk->put($targetPath, $pngBytes);

        if ($sourcePath !== $targetPath && $disk->exists($sourcePath)) {
            $disk->delete($sourcePath);
        }

        return $targetPath;
    }

    protected static function createGdImageWithOrientation(string $bytes): ?GdImage
    {
        $image = @imagecreatefromstring($bytes);
        if (! $image instanceof GdImage) {
            return null;
        }

        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $stream = @fopen('php://memory', 'r+b');
        if ($stream === false) {
            return $image;
        }

        fwrite($stream, $bytes);
        rewind($stream);
        $exif = @exif_read_data($stream);
        fclose($stream);

        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => null,
        };

        if ($rotated instanceof GdImage) {
            unset($image);

            return $rotated;
        }

        return $image;
    }
}
