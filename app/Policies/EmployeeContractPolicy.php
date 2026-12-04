<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\EmployeeContract;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class EmployeeContractPolicy
{
    use HandlesAuthorization;

    protected function canManageOrPermitted(AuthUser $authUser, string $permission): bool
    {
        return ($authUser instanceof User && EmployeeContract::canManage($authUser))
            || $authUser->can($permission);
    }

    public function viewAny(AuthUser $authUser): bool
    {
        return $this->canManageOrPermitted($authUser, 'ViewAny:EmployeeContract');
    }

    public function view(AuthUser $authUser, EmployeeContract $employeeContract): bool
    {
        return $this->canManageOrPermitted($authUser, 'View:EmployeeContract');
    }

    public function create(AuthUser $authUser): bool
    {
        return $this->canManageOrPermitted($authUser, 'Create:EmployeeContract');
    }

    public function update(AuthUser $authUser, EmployeeContract $employeeContract): bool
    {
        return $this->canManageOrPermitted($authUser, 'Update:EmployeeContract');
    }

    public function delete(AuthUser $authUser, EmployeeContract $employeeContract): bool
    {
        return $this->canManageOrPermitted($authUser, 'Delete:EmployeeContract');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $this->canManageOrPermitted($authUser, 'DeleteAny:EmployeeContract');
    }

    public function restore(AuthUser $authUser, EmployeeContract $employeeContract): bool
    {
        return $this->canManageOrPermitted($authUser, 'Restore:EmployeeContract');
    }

    public function forceDelete(AuthUser $authUser, EmployeeContract $employeeContract): bool
    {
        return $this->canManageOrPermitted($authUser, 'ForceDelete:EmployeeContract');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $this->canManageOrPermitted($authUser, 'ForceDeleteAny:EmployeeContract');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $this->canManageOrPermitted($authUser, 'RestoreAny:EmployeeContract');
    }

    public function replicate(AuthUser $authUser, EmployeeContract $employeeContract): bool
    {
        return $this->canManageOrPermitted($authUser, 'Replicate:EmployeeContract');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $this->canManageOrPermitted($authUser, 'Reorder:EmployeeContract');
    }
}
