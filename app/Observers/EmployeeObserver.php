<?php

namespace App\Observers;

use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Services\GoogleSheetsService;
use Illuminate\Support\Facades\Log;

class EmployeeObserver
{
    protected GoogleSheetsService $sheetsService;

    public function __construct(GoogleSheetsService $sheetsService)
    {
        $this->sheetsService = $sheetsService;
    }

    /**
     * Handle the Employee "created" event.
     */
    public function created(Employee $employee): void
    {
        Log::info('EmployeeObserver created triggered', [
            'code' => $employee->employee_code,
        ]);

        if (EmployeeContract::isEligibleActiveStatus($employee->employee_status)) {
            EmployeeContract::ensureCurrentContractForEmployee($employee->employee_code);
        }

        $this->sheetsService->syncEmployee($employee);
    }

    /**
     * Handle the Employee "updated" event.
     */
    public function updated(Employee $employee): void
    {
        $changedAttributes = array_keys($employee->getChanges());

        Log::info('EmployeeObserver updated triggered', [
            'code' => $employee->employee_code,
            'changes' => $changedAttributes,
        ]);

        if ($employee->wasChanged('employee_status')
            && EmployeeContract::isEligibleActiveStatus($employee->employee_status)) {
            EmployeeContract::ensureCurrentContractForEmployee($employee->employee_code);
        }

        if (! $this->sheetsService->hasMappedChanges($changedAttributes)) {
            Log::info('EmployeeObserver skipping Google Sheet sync (no mapped columns changed)', [
                'code' => $employee->employee_code,
                'changes' => $changedAttributes,
            ]);

            return;
        }

        $this->sheetsService->syncEmployee($employee);
    }

    /**
     * Handle the Employee "deleted" event.
     */
    public function deleted(Employee $employee): void
    {
        $this->sheetsService->deleteEmployee($employee->employee_code);
    }
}
