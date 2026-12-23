<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IdCardVerificationLog extends Model
{
    protected $fillable = [
        'employee_code',
        'employee_id_verification_id',
        'scanned_token',
        'verification_result',
        'status_label',
        'employee_name_snapshot',
        'employee_status_snapshot',
        'department_snapshot',
        'designation_snapshot',
        'card_issued_date',
        'card_expiry_date',
        'scan_method',
        'scanned_by',
        'scanner_name',
        'ip_address',
        'user_agent',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'card_issued_date' => 'date',
            'card_expiry_date' => 'date',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_code', 'employee_code');
    }

    public function verification(): BelongsTo
    {
        return $this->belongsTo(EmployeeIdVerification::class, 'employee_id_verification_id');
    }

    public function scanner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scanned_by');
    }
}
