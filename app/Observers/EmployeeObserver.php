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
        if (EmployeeContract::isEligibleActiveStatus($employee->employee_status)) {
            EmployeeContract::ensureCurrentContractForEmployee($employee->employee_code);
        }
    }

    /**
     * Handle the Employee "saved" event.
     */
    public function saved(Employee $employee): void
    {
        Log::info('EmployeeObserver saved triggered', [
            'code' => $employee->employee_code,
            'wasRecentlyCreated' => $employee->wasRecentlyCreated,
            'changes' => $employee->getChanges(),
        ]);

        if (! $employee->wasRecentlyCreated
            && $employee->wasChanged('employee_status')
            && EmployeeContract::isEligibleActiveStatus($employee->employee_status)) {
            EmployeeContract::ensureCurrentContractForEmployee($employee->employee_code);
        }

        // Always sync the employee record to Google Sheet on save/update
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
