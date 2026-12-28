<?php

namespace App\Models;

use App\Traits\HasActionLogs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IdCardFine extends Model
{
    use HasActionLogs;

    public const FIXED_AMOUNT = 500;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'employee_id',
        'id_card_request_id',
        'created_by',
        'reason',
        'amount',
        'for_month',
        'for_year',
        'acknowledged',
        'acknowledged_by',
        'acknowledged_at',
        'finance_acknowledged',
        'finance_acknowledged_by',
        'finance_acknowledged_at',
        'remarks',
    ];

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'amount' => self::FIXED_AMOUNT,
    ];

    /**
     * Enforce fixed NPR 500 amount on newly created ID card fines.
     */
    protected static function booted(): void
    {
        static::creating(function (IdCardFine $fine): void {
            $fine->amount = self::FIXED_AMOUNT;
        });

        static::updating(function (IdCardFine $fine): void {
            $fine->amount = self::FIXED_AMOUNT;
        });
    }

    /**
     * Get standard fine reason options.
     *
     * @return array<string, string>
     */
    public static function reasonOptions(): array
    {
        return [
            'Lost' => 'Lost ID Card',
            'Damaged' => 'Damaged ID Card',
            'Other' => 'Other',
        ];
    }

    /**
     * Get target pay cycle month options.
     *
     * @return array<string, string>
     */
    public static function monthOptions(): array
    {
        return [
            'january' => 'January',
            'february' => 'February',
            'march' => 'March',
            'april' => 'April',
            'may' => 'May',
            'june' => 'June',
            'july' => 'July',
            'august' => 'August',
            'september' => 'September',
            'october' => 'October',
            'november' => 'November',
            'december' => 'December',
        ];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'for_year' => 'integer',
            'acknowledged' => 'boolean',
            'acknowledged_at' => 'datetime',
            'finance_acknowledged' => 'boolean',
            'finance_acknowledged_at' => 'datetime',
        ];
    }

    /**
     * Get the employee associated with the fine.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'employee_code');
    }

    /**
     * Get the optional linked ID card request.
     */
    public function idCardRequest(): BelongsTo
    {
        return $this->belongsTo(IdCardRequest::class, 'id_card_request_id');
    }

    /**
     * Get the user who created the record.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who acknowledged the record.
     */
    public function acknowledger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    /**
     * Get the finance user who acknowledged the record.
     */
    public function financeAcknowledger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finance_acknowledged_by');
    }
}
