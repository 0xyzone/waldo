<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\OtBlock;
use App\Models\OvertimeEntry;
use App\Models\OvertimeReport;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class OvertimeEntryPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:OvertimeEntry');
    }

    public function view(AuthUser $authUser, OvertimeEntry $overtimeEntry): bool
    {
        return $authUser->can('View:OvertimeEntry')
            && $authUser instanceof User
            && ! $authUser->isEmployeeExcludedFromOt($overtimeEntry->employee_id);
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:OvertimeEntry');
    }

    public function update(AuthUser $authUser, OvertimeEntry $overtimeEntry): bool
    {
        return $authUser->can('Update:OvertimeEntry')
            && $authUser instanceof User
            && OtBlock::userCanAccess($authUser, $overtimeEntry->ot_block_id)
            && ! $authUser->isEmployeeExcludedFromOt($overtimeEntry->employee_id)
            && ! OvertimeReport::isPeriodLockedForDate($overtimeEntry->ot_date);
    }

    public function delete(AuthUser $authUser, OvertimeEntry $overtimeEntry): bool
    {
        return $authUser->can('Delete:OvertimeEntry')
            && $authUser instanceof User
            && ! OvertimeReport::isPeriodLockedForDate($overtimeEntry->ot_date)
            && $authUser->canRemoveOtRecord(
                $overtimeEntry->created_by,
                $overtimeEntry->ot_block_id,
                $overtimeEntry->employee_id,
            );
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:OvertimeEntry');
    }

    public function restore(AuthUser $authUser, OvertimeEntry $overtimeEntry): bool
    {
        return $authUser->can('Restore:OvertimeEntry');
    }

    public function forceDelete(AuthUser $authUser, OvertimeEntry $overtimeEntry): bool
    {
        return $authUser->can('ForceDelete:OvertimeEntry');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:OvertimeEntry');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:OvertimeEntry');
    }

    public function replicate(AuthUser $authUser, OvertimeEntry $overtimeEntry): bool
    {
        return $authUser->can('Replicate:OvertimeEntry');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:OvertimeEntry');
    }
}
