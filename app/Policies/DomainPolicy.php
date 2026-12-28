<?php

namespace App\Policies;

use App\Models\Domain;
use App\Models\User;

class DomainPolicy
{
    /**
     * The list itself is limited to the client's own domains in the controller.
     */
    public function viewAny(User $user): bool
    {
        return $user->isClient();
    }

    public function view(User $user, Domain $domain): bool
    {
        return $user->isClient() && $user->customer_id === $domain->customer_id;
    }

    /**
     * Whether the domain itself can be renewed is decided by RenewalCalculator.
     */
    public function renew(User $user, Domain $domain): bool
    {
        return $this->view($user, $domain);
    }
}
