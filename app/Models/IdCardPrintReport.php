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

    public const SETTING_DEFAULT_TENURE = 'id_card_default_tenure';

    public const DEFAULT_TENURE = '1_year';

    public const TENURE_CUSTOM = 'custom';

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
     * Ordered preset and custom ID card validity tenure options for dropdowns.
     *
     * @return array<string, string>
     */
    public static function tenureOptions(): array
    {
        return [
            '1_month' => '1 Month',
            '2_months' => '2 Months',
            '3_months' => '3 Months',
            '6_months' => '6 Months',
            '9_months' => '9 Months',
            '1_year' => '1 Year',
            '2_years' => '2 Years',
            '3_years' => '3 Years',
            self::TENURE_CUSTOM => 'Custom Expiry Date',
        ];
    }

    /**
     * Preset tenure keys mapped to month counts.
     *
     * @return array<string, int>
     */
    public static function tenureMonthsMap(): array
    {
        return [
            '1_month' => 1,
            '2_months' => 2,
            '3_months' => 3,
            '6_months' => 6,
            '9_months' => 9,
            '1_year' => 12,
            '2_years' => 24,
            '3_years' => 36,
        ];
    }

    /**
     * Preset-only tenure options (excludes Custom Expiry Date for settings defaults).
     *
     * @return array<string, string>
     */
    public static function presetTenureOptions(): array
    {
        $options = self::tenureOptions();
        unset($options[self::TENURE_CUSTOM]);

        return $options;
    }

    public static function isPresetTenure(?string $tenure): bool
    {
        return $tenure !== null && array_key_exists($tenure, self::tenureMonthsMap());
    }

    public static function getDefaultTenure(): string
    {
        $configured = (string) (AppSetting::get(self::SETTING_DEFAULT_TENURE, self::DEFAULT_TENURE) ?? self::DEFAULT_TENURE);

        return self::isPresetTenure($configured) ? $configured : self::DEFAULT_TENURE;
    }

    /**
     * Calculate ID Card Expiry Date using inclusive calendar months minus 1 day
     * (e.g. 01 Jan 2027 + 1 Month -> 31 Jan 2027, + 3 Months -> 31 Mar 2027, + 1 Year -> 31 Dec 2027).
     */
    public static function computeExpiryDate(CarbonInterface|string|null $issuedDate, ?string $tenure = null): ?Carbon
    {
        $parsed = Employee::parseDateValue($issuedDate);
        if (! $parsed instanceof Carbon) {
            return null;
        }

        $map = self::tenureMonthsMap();
        $resolvedKey = self::isPresetTenure($tenure) ? (string) $tenure : self::getDefaultTenure();
        $months = $map[$resolvedKey] ?? 12;

        return $parsed->copy()->addMonthsNoOverflow($months)->subDay();
    }

    /**
     * Match an existing Issued Date + Expiry Date pair back to a preset tenure key, or 'custom'.
     */
    public static function inferTenureFromDates(
        CarbonInterface|string|null $issuedDate,
        CarbonInterface|string|null $expiryDate,
    ): string {
        $issued = Employee::parseDateValue($issuedDate);
        $expiry = Employee::parseDateValue($expiryDate);

        if (! $issued instanceof Carbon || ! $expiry instanceof Carbon) {
            return self::getDefaultTenure();
        }

        $targetYmd = $expiry->toDateString();
        foreach (array_keys(self::tenureMonthsMap()) as $key) {
            if (self::computeExpiryDate($issued, $key)?->toDateString() === $targetYmd) {
                return $key;
            }
        }

        return self::TENURE_CUSTOM;
    }

    public static function formatExpiryPreview(CarbonInterface|string|null $expiryDate): string
    {
        return Employee::parseDateValue($expiryDate)?->format('d M Y') ?? '—';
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

    public function getDamagedCountAttribute(): int
    {
        return $this->items()->where('status', IdCardPrintReportItem::STATUS_DAMAGED)->count();
    }

    public function getReprintQueuedCountAttribute(): int
    {
        return $this->items()->where('status', IdCardPrintReportItem::STATUS_REPRINT_QUEUED)->count();
    }

    public function getVoidCountAttribute(): int
    {
        return $this->items()->where('status', IdCardPrintReportItem::STATUS_VOID)->count();
    }
}
