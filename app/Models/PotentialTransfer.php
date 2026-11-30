<?php

namespace App\Models;

use App\Traits\HasActionLogs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use LogicException;

class PotentialTransfer extends Model
{
    use HasActionLogs;

    public const STATUS_IN_TRAINING = 'in_training';

    public const STATUS_ELIGIBLE = 'eligible';

    public const STATUS_NOT_ELIGIBLE = 'not_eligible';

    public const STATUS_TRANSFERRED = 'transferred';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'employee_id',
        'from_department_id',
        'from_designation_id',
        'to_department_id',
        'to_designation_id',
        'training_start_date',
        'expected_transfer_date',
        'status',
        'employee_transfer_id',
        'transferred_at',
        'transferred_by',
        'created_by',
        'remarks',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'training_start_date' => 'date',
            'expected_transfer_date' => 'date',
            'transferred_at' => 'datetime',
        ];
    }

    /**
     * Human-readable labels for each workflow status.
     *
     * @return array<string, string>
     */
    public static function getStatusOptions(): array
    {
        return [
            self::STATUS_IN_TRAINING => 'In Training',
            self::STATUS_ELIGIBLE => 'Eligible',
            self::STATUS_NOT_ELIGIBLE => 'Not Eligible',
            self::STATUS_TRANSFERRED => 'Transferred',
        ];
    }

    /**
     * Badge colors keyed by status.
     *
     * @return array<string, string>
     */
    public static function getStatusColors(): array
    {
        return [
            self::STATUS_IN_TRAINING => 'warning',
            self::STATUS_ELIGIBLE => 'info',
            self::STATUS_NOT_ELIGIBLE => 'danger',
            self::STATUS_TRANSFERRED => 'success',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'employee_code');
    }

    public function fromDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'from_department_id');
    }

    public function fromDesignation(): BelongsTo
    {
        return $this->belongsTo(Designation::class, 'from_designation_id');
    }

    public function toDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'to_department_id');
    }

    public function toDesignation(): BelongsTo
    {
        return $this->belongsTo(Designation::class, 'to_designation_id');
    }

    public function employeeTransfer(): BelongsTo
    {
        return $this->belongsTo(EmployeeTransfer::class, 'employee_transfer_id');
    }

    public function transferredByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'transferred_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isTransferred(): bool
    {
        return $this->status === self::STATUS_TRANSFERRED || $this->employee_transfer_id !== null;
    }

    /**
     * Convert an eligible potential transfer into a formal EmployeeTransfer record.
     *
     * @param  array{transfer_date: string, to_department_id?: int|string|null, to_designation_id?: int|string|null, remarks?: ?string}  $data
     */
    public function convertToTransfer(array $data): EmployeeTransfer
    {
        return DB::transaction(function () use ($data): EmployeeTransfer {
            /** @var self $locked */
            $locked = static::query()->lockForUpdate()->findOrFail($this->getKey());

            if ($locked->isTransferred()) {
                throw new LogicException('This potential transfer has already been converted to a transfer record.');
            }

            $employee = Employee::query()
                ->where('employee_code', $locked->employee_id)
                ->first();

            $fromDepartmentId = $employee?->department_id ?? $locked->from_department_id;
            $fromDesignationId = $employee?->designation_id ?? $locked->from_designation_id;
            $toDepartmentId = filled($data['to_department_id'] ?? null)
                ? (int) $data['to_department_id']
                : $locked->to_department_id;
            $toDesignationId = filled($data['to_designation_id'] ?? null)
                ? (int) $data['to_designation_id']
                : $locked->to_designation_id;
            $remarks = array_key_exists('remarks', $data) ? $data['remarks'] : $locked->remarks;

            $transfer = EmployeeTransfer::create([
                'employee_id' => $locked->employee_id,
                'from_department_id' => $fromDepartmentId,
                'from_designation_id' => $fromDesignationId,
                'to_department_id' => $toDepartmentId,
                'to_designation_id' => $toDesignationId,
                'transfer_date' => $data['transfer_date'],
                'remarks' => $remarks,
            ]);

            $locked->update([
                'to_department_id' => $toDepartmentId,
                'to_designation_id' => $toDesignationId,
                'remarks' => $remarks,
                'status' => self::STATUS_TRANSFERRED,
                'employee_transfer_id' => $transfer->getKey(),
                'transferred_at' => now(),
                'transferred_by' => Auth::id(),
            ]);

            return $transfer;
        });
    }
}
