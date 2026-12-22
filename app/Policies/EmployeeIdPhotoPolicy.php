<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\EmployeeIdPhoto;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class EmployeeIdPhotoPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:EmployeeIdPhoto');
    }

    public function view(AuthUser $authUser, EmployeeIdPhoto $employeeIdPhoto): bool
    {
        return $authUser->can('View:EmployeeIdPhoto');
    }

    /**
     * Records are auto-generated when employees are created or synced.
     */
    public function create(AuthUser $authUser): bool
    {
        return false;
    }

    public function update(AuthUser $authUser, EmployeeIdPhoto $employeeIdPhoto): bool
    {
        return $authUser->can('Update:EmployeeIdPhoto');
    }

    public function delete(AuthUser $authUser, EmployeeIdPhoto $employeeIdPhoto): bool
    {
        return false;
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return false;
    }

    public function restore(AuthUser $authUser, EmployeeIdPhoto $employeeIdPhoto): bool
    {
        return false;
    }

    public function forceDelete(AuthUser $authUser, EmployeeIdPhoto $employeeIdPhoto): bool
    {
        return false;
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return false;
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return false;
    }

    public function replicate(AuthUser $authUser, EmployeeIdPhoto $employeeIdPhoto): bool
    {
        return false;
    }

    public function reorder(AuthUser $authUser): bool
    {
        return false;
    }
}
