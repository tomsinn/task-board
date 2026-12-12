<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\Team;
use App\Models\User;

class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user)
            || ($user->can('invoices.view') && $user->teams()->exists());
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $this->isAdmin($user)
            || ($user->can('invoices.view') && $this->isMemberOfTeam($user, (int) $invoice->team_id));
    }

    public function create(User $user, ?Team $team = null): bool
    {
        return $this->isAdmin($user)
            || ($user->can('invoices.create') && $team !== null && $this->isMemberOfTeam($user, (int) $team->getKey()));
    }

    /**
     * Status transitions are validated by TransitionInvoiceStatusAction;
     * team members with the update permission may move an invoice through
     * its lifecycle.
     */
    public function updateStatus(User $user, Invoice $invoice): bool
    {
        return $this->isAdmin($user)
            || ($user->can('invoices.update') && $this->isMemberOfTeam($user, (int) $invoice->team_id));
    }

    /**
     * Only draft invoices can be deleted.
     */
    public function delete(User $user, Invoice $invoice): bool
    {
        return $invoice->status === InvoiceStatus::Draft
            && ($this->isAdmin($user)
                || ($user->can('invoices.delete') && $this->isMemberOfTeam($user, (int) $invoice->team_id)));
    }

    private function isMemberOfTeam(User $user, int $teamId): bool
    {
        return $this->isAdmin($user) || $user->teams()->whereKey($teamId)->exists();
    }

    private function isAdmin(User $user): bool
    {
        return $user->hasAnyRole(['super-admin', 'admin']);
    }
}
