<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\Captain;
use Illuminate\Auth\Access\HandlesAuthorization;

class CaptainPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Captain');
    }

    public function view(AuthUser $authUser, Captain $captain): bool
    {
        return $authUser->can('View:Captain');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Captain');
    }

    public function update(AuthUser $authUser, Captain $captain): bool
    {
        return $authUser->can('Update:Captain');
    }

    public function delete(AuthUser $authUser, Captain $captain): bool
    {
        return $authUser->can('Delete:Captain');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Captain');
    }

    public function restore(AuthUser $authUser, Captain $captain): bool
    {
        return $authUser->can('Restore:Captain');
    }

    public function forceDelete(AuthUser $authUser, Captain $captain): bool
    {
        return $authUser->can('ForceDelete:Captain');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Captain');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Captain');
    }

    public function replicate(AuthUser $authUser, Captain $captain): bool
    {
        return $authUser->can('Replicate:Captain');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Captain');
    }

}