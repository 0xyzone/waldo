<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PotentialTransfer;
use Illuminate\Auth\Access\HandlesAuthorization;

class PotentialTransferPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PotentialTransfer');
    }

    public function view(AuthUser $authUser, PotentialTransfer $potentialTransfer): bool
    {
        return $authUser->can('View:PotentialTransfer');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PotentialTransfer');
    }

    public function update(AuthUser $authUser, PotentialTransfer $potentialTransfer): bool
    {
        return $authUser->can('Update:PotentialTransfer');
    }

    public function delete(AuthUser $authUser, PotentialTransfer $potentialTransfer): bool
    {
        return $authUser->can('Delete:PotentialTransfer');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:PotentialTransfer');
    }

    public function restore(AuthUser $authUser, PotentialTransfer $potentialTransfer): bool
    {
        return $authUser->can('Restore:PotentialTransfer');
    }

    public function forceDelete(AuthUser $authUser, PotentialTransfer $potentialTransfer): bool
    {
        return $authUser->can('ForceDelete:PotentialTransfer');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PotentialTransfer');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PotentialTransfer');
    }

    public function replicate(AuthUser $authUser, PotentialTransfer $potentialTransfer): bool
    {
        return $authUser->can('Replicate:PotentialTransfer');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PotentialTransfer');
    }

}