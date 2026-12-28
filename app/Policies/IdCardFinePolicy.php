<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\IdCardFine;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class IdCardFinePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:IdCardFine');
    }

    public function view(AuthUser $authUser, IdCardFine $idCardFine): bool
    {
        return $authUser->can('View:IdCardFine');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:IdCardFine');
    }

    public function update(AuthUser $authUser, IdCardFine $idCardFine): bool
    {
        return $authUser->can('Update:IdCardFine');
    }

    public function delete(AuthUser $authUser, IdCardFine $idCardFine): bool
    {
        return $authUser->can('Delete:IdCardFine');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:IdCardFine');
    }

    public function restore(AuthUser $authUser, IdCardFine $idCardFine): bool
    {
        return $authUser->can('Restore:IdCardFine');
    }

    public function forceDelete(AuthUser $authUser, IdCardFine $idCardFine): bool
    {
        return $authUser->can('ForceDelete:IdCardFine');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:IdCardFine');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:IdCardFine');
    }

    public function replicate(AuthUser $authUser, IdCardFine $idCardFine): bool
    {
        return $authUser->can('Replicate:IdCardFine');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:IdCardFine');
    }
}
