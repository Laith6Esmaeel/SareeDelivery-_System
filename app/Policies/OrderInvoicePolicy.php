<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\OrderInvoice;
use Illuminate\Auth\Access\HandlesAuthorization;

class OrderInvoicePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:OrderInvoice');
    }

    public function view(AuthUser $authUser, OrderInvoice $orderInvoice): bool
    {
        return $authUser->can('View:OrderInvoice');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:OrderInvoice');
    }

    public function update(AuthUser $authUser, OrderInvoice $orderInvoice): bool
    {
        return $authUser->can('Update:OrderInvoice');
    }

    public function delete(AuthUser $authUser, OrderInvoice $orderInvoice): bool
    {
        return $authUser->can('Delete:OrderInvoice');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:OrderInvoice');
    }

    public function restore(AuthUser $authUser, OrderInvoice $orderInvoice): bool
    {
        return $authUser->can('Restore:OrderInvoice');
    }

    public function forceDelete(AuthUser $authUser, OrderInvoice $orderInvoice): bool
    {
        return $authUser->can('ForceDelete:OrderInvoice');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:OrderInvoice');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:OrderInvoice');
    }

    public function replicate(AuthUser $authUser, OrderInvoice $orderInvoice): bool
    {
        return $authUser->can('Replicate:OrderInvoice');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:OrderInvoice');
    }

}