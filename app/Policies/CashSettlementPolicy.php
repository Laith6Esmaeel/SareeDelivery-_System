<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\CashSettlement;
use Illuminate\Auth\Access\HandlesAuthorization;

class CashSettlementPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CashSettlement');
    }

    public function view(AuthUser $authUser, CashSettlement $cashSettlement): bool
    {
        return $authUser->can('View:CashSettlement');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CashSettlement');
    }

    public function update(AuthUser $authUser, CashSettlement $cashSettlement): bool
    {
        return $authUser->can('Update:CashSettlement');
    }

    public function delete(AuthUser $authUser, CashSettlement $cashSettlement): bool
    {
        return $authUser->can('Delete:CashSettlement');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CashSettlement');
    }

    public function restore(AuthUser $authUser, CashSettlement $cashSettlement): bool
    {
        return $authUser->can('Restore:CashSettlement');
    }

    public function forceDelete(AuthUser $authUser, CashSettlement $cashSettlement): bool
    {
        return $authUser->can('ForceDelete:CashSettlement');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CashSettlement');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CashSettlement');
    }

    public function replicate(AuthUser $authUser, CashSettlement $cashSettlement): bool
    {
        return $authUser->can('Replicate:CashSettlement');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CashSettlement');
    }

}