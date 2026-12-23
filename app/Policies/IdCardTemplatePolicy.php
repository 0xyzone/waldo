<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\IdCardTemplate;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class IdCardTemplatePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:IdCardTemplate');
    }

    public function view(AuthUser $authUser, IdCardTemplate $idCardTemplate): bool
    {
        return $authUser->can('View:IdCardTemplate');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:IdCardTemplate');
    }

    public function update(AuthUser $authUser, IdCardTemplate $idCardTemplate): bool
    {
        return $authUser->can('Update:IdCardTemplate');
    }

    public function delete(AuthUser $authUser, IdCardTemplate $idCardTemplate): bool
    {
        return $authUser->can('Delete:IdCardTemplate');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:IdCardTemplate');
    }

    public function restore(AuthUser $authUser, IdCardTemplate $idCardTemplate): bool
    {
        return $authUser->can('Restore:IdCardTemplate');
    }

    public function forceDelete(AuthUser $authUser, IdCardTemplate $idCardTemplate): bool
    {
        return $authUser->can('ForceDelete:IdCardTemplate');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:IdCardTemplate');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:IdCardTemplate');
    }

    public function replicate(AuthUser $authUser, IdCardTemplate $idCardTemplate): bool
    {
        return $authUser->can('Replicate:IdCardTemplate');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:IdCardTemplate');
    }
}
