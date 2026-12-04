<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\IdCardHolderDistribution;
use Illuminate\Auth\Access\HandlesAuthorization;

class IdCardHolderDistributionPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:IdCardHolderDistribution');
    }

    public function view(AuthUser $authUser, IdCardHolderDistribution $idCardHolderDistribution): bool
    {
        return $authUser->can('View:IdCardHolderDistribution');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:IdCardHolderDistribution');
    }

    public function update(AuthUser $authUser, IdCardHolderDistribution $idCardHolderDistribution): bool
    {
        return $authUser->can('Update:IdCardHolderDistribution');
    }

    public function delete(AuthUser $authUser, IdCardHolderDistribution $idCardHolderDistribution): bool
    {
        return $authUser->can('Delete:IdCardHolderDistribution');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:IdCardHolderDistribution');
    }

    public function restore(AuthUser $authUser, IdCardHolderDistribution $idCardHolderDistribution): bool
    {
        return $authUser->can('Restore:IdCardHolderDistribution');
    }

    public function forceDelete(AuthUser $authUser, IdCardHolderDistribution $idCardHolderDistribution): bool
    {
        return $authUser->can('ForceDelete:IdCardHolderDistribution');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:IdCardHolderDistribution');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:IdCardHolderDistribution');
    }

    public function replicate(AuthUser $authUser, IdCardHolderDistribution $idCardHolderDistribution): bool
    {
        return $authUser->can('Replicate:IdCardHolderDistribution');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:IdCardHolderDistribution');
    }

}