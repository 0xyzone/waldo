<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\IdCardVerificationLog;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class IdCardVerificationLogPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:IdCardVerificationLog');
    }

    public function view(AuthUser $authUser, IdCardVerificationLog $idCardVerificationLog): bool
    {
        return $authUser->can('View:IdCardVerificationLog');
    }

    public function create(AuthUser $authUser): bool
    {
        return false;
    }

    public function update(AuthUser $authUser, IdCardVerificationLog $idCardVerificationLog): bool
    {
        return false;
    }

    public function delete(AuthUser $authUser, IdCardVerificationLog $idCardVerificationLog): bool
    {
        return false;
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return false;
    }

    public function restore(AuthUser $authUser, IdCardVerificationLog $idCardVerificationLog): bool
    {
        return false;
    }

    public function forceDelete(AuthUser $authUser, IdCardVerificationLog $idCardVerificationLog): bool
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

    public function replicate(AuthUser $authUser, IdCardVerificationLog $idCardVerificationLog): bool
    {
        return false;
    }

    public function reorder(AuthUser $authUser): bool
    {
        return false;
    }
}
