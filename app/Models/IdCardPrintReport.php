<?php

namespace App\Models;

use App\Traits\HasActionLogs;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IdCardPrintReport extends Model
{
    use HasActionLogs;

    public const SETTING_IMAGE_PATH = 'id_card_print_image_path';

    public const SETTING_IMAGE_EXTENSION = 'id_card_print_image_extension';

    public const DEFAULT_IMAGE_PATH = 'Z:\\New ID Card\\Photos\\circle\\';

    public const DEFAULT_IMAGE_EXTENSION = '.png';

    protected $fillable = [
        'title',
        'batch_date',
        'issued_date',
        'expiry_date',
        'csv_file_path',
        'total_records',
        'status',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'batch_date' => 'date',
            'issued_date' => 'date',
            'expiry_date' => 'date',
            'total_records' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (IdCardPrintReport $report): void {
            if ($report->issued_date && ! $report->expiry_date) {
                $report->expiry_date = static::computeExpiryDate($report->issued_date);
            }
        });

        static::updated(function (IdCardPrintReport $report): void {
            if (! $report->wasChanged(['issued_date', 'expiry_date'])) {
                return;
            }

            $oldIssuedRaw = $report->getOriginal('issued_date');
            $oldExpiryRaw = $report->getOriginal('expiry_date');
            $oldIssued = Employee::parseDateValue($oldIssuedRaw)?->toDateString();
            $oldExpiry = Employee::parseDateValue($oldExpiryRaw)?->toDateString();

            $newIssued = $report->issued_date?->toDateString();
            $newExpiry = $report->expiry_date?->toDateString()
                ?? static::computeExpiryDate($report->issued_date)?->toDateString();

            if ($newIssued === null && $newExpiry === null) {
                return;
            }

            $report->items()
                ->where(function ($query) use ($oldIssued, $oldExpiry): void {
                    $query->whereNull('issued_date');

                    if ($oldIssued !== null) {
                        $query->orWhere(function ($sub) use ($oldIssued, $oldExpiry): void {
                            $sub->whereDate('issued_date', $oldIssued);
                            if ($oldExpiry !== null) {
                                $sub->whereDate('expiry_date', $oldExpiry);
                            } else {
                                $sub->whereNull('expiry_date');
                            }
                        });
                    }
                })
                ->update([
                    'issued_date' => $newIssued,
                    'expiry_date' => $newExpiry,
                ]);
        });
    }

    /**
     * Calculate ID Card Expiry Date using a 1-year span minus 1 day (e.g. 01 Jan 2027 -> 31 Dec 2027).
     */
    public static function computeExpiryDate(CarbonInterface|string|null $issuedDate): ?Carbon
    {
        $parsed = Employee::parseDateValue($issuedDate);

        return $parsed?->copy()->addYear()->subDay();
    }

    /**
     * Normalize configured folder path so it always includes a trailing directory separator.
     */
    public static function normalizeImagePath(?string $path): string
    {
        $trimmed = trim((string) ($path ?? ''));
        if ($trimmed === '') {
            return self::DEFAULT_IMAGE_PATH;
        }

        if (str_ends_with($trimmed, '\\') || str_ends_with($trimmed, '/')) {
            return $trimmed;
        }

        $separator = str_contains($trimmed, '/') && ! str_contains($trimmed, '\\') ? '/' : '\\';

        return $trimmed.$separator;
    }

    /**
     * Normalize configured image extension so it always starts with a leading dot (e.g. ".png").
     */
    public static function normalizeImageExtension(?string $extension): string
    {
        $trimmed = trim((string) ($extension ?? ''));
        if ($trimmed === '') {
            return self::DEFAULT_IMAGE_EXTENSION;
        }

        $cleaned = '.'.ltrim($trimmed, "., \t\n\r\0\x0B");

        return $cleaned === '.' ? self::DEFAULT_IMAGE_EXTENSION : $cleaned;
    }

    public static function getConfiguredImagePath(): string
    {
        return static::normalizeImagePath(AppSetting::get(self::SETTING_IMAGE_PATH, self::DEFAULT_IMAGE_PATH));
    }

    public static function getConfiguredImageExtension(): string
    {
        return static::normalizeImageExtension(AppSetting::get(self::SETTING_IMAGE_EXTENSION, self::DEFAULT_IMAGE_EXTENSION));
    }

    /**
     * Construct the full photo path using configured base path + lowercase employee code + extension.
     */
    public static function buildImagePathForEmployeeCode(
        ?string $employeeCode,
        ?string $basePath = null,
        ?string $extension = null,
    ): string {
        $code = strtolower(trim((string) ($employeeCode ?? '')));
        if ($code === '') {
            return '';
        }

        $resolvedPath = $basePath !== null ? static::normalizeImagePath($basePath) : static::getConfiguredImagePath();
        $resolvedExt = $extension !== null ? static::normalizeImageExtension($extension) : static::getConfiguredImageExtension();

        return $resolvedPath.$code.$resolvedExt;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(IdCardPrintReportItem::class);
    }

    public function getPendingCountAttribute(): int
    {
        return $this->items()->where('status', 'pending')->count();
    }

    public function getSentForPrintCountAttribute(): int
    {
        return $this->items()->where('status', 'sent for print')->count();
    }

    public function getPrintedCountAttribute(): int
    {
        return $this->items()->where('status', 'printed')->count();
    }

    public function getInOfficeCountAttribute(): int
    {
        return $this->items()->where('status', 'in office')->count();
    }

    public function getReleasedCountAttribute(): int
    {
        return $this->items()->where('status', 'released')->count();
    }

    public function getOnHoldCountAttribute(): int
    {
        return $this->items()->where('status', 'on hold')->count();
    }
}
