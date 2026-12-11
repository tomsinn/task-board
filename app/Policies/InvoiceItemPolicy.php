<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\InvoiceItem;
use App\Models\User;

class InvoiceItemPolicy
{
    /**
     * Items are only managed from the admin panel (or by their owning team),
     * so creation requires an admin.
     */
    public function create(User $user): bool
    {
        return $this->isAdmin($user);
    }

    public function view(User $user, InvoiceItem $item): bool
    {
        return $this->isMemberOfInvoiceTeam($user, $item);
    }

    public function update(User $user, InvoiceItem $item): bool
    {
        return $this->isMemberOfInvoiceTeam($user, $item);
    }

    public function delete(User $user, InvoiceItem $item): bool
    {
        return $this->isMemberOfInvoiceTeam($user, $item);
    }

    private function isMemberOfInvoiceTeam(User $user, InvoiceItem $item): bool
    {
        $invoice = $item->invoice;

        if ($invoice === null) {
            return $this->isAdmin($user);
        }

        return $this->isAdmin($user) || $user->teams()->whereKey($invoice->team_id)->exists();
    }

    private function isAdmin(User $user): bool
    {
        return $user->hasAnyRole(['super-admin', 'admin']);
    }
}
