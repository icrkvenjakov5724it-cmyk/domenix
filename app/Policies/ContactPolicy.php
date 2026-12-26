<?php

namespace App\Policies;

use App\Models\Contact;
use App\Models\User;

class ContactPolicy
{
    /**
     * The list itself is limited to the client's own contacts in the controller.
     */
    public function viewAny(User $user): bool
    {
        return $user->isOperator() || $user->isClient();
    }

    public function view(User $user, Contact $contact): bool
    {
        return $this->canAccess($user, $contact);
    }

    /**
     * A client without a customer has nothing to attach the contact to.
     */
    public function create(User $user): bool
    {
        return $user->isOperator() || ($user->isClient() && $user->customer_id !== null);
    }

    public function update(User $user, Contact $contact): bool
    {
        return $this->canAccess($user, $contact);
    }

    public function delete(User $user, Contact $contact): bool
    {
        return $this->canAccess($user, $contact);
    }

    private function canAccess(User $user, Contact $contact): bool
    {
        return $user->isOperator()
            || ($user->isClient() && $user->customer_id === $contact->customer_id);
    }
}
