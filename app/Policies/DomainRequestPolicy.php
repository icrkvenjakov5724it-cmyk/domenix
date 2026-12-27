<?php

namespace App\Policies;

use App\Models\DomainRequest;
use App\Models\User;

class DomainRequestPolicy
{
    /**
     * The list itself is limited to the client's own requests in the controller.
     */
    public function viewAny(User $user): bool
    {
        return $user->isClient();
    }

    public function view(User $user, DomainRequest $domainRequest): bool
    {
        return $user->isClient() && $user->customer_id === $domainRequest->customer_id;
    }

    /**
     * A client without a customer has nobody to submit the request for.
     */
    public function create(User $user): bool
    {
        return $user->isClient() && $user->customer_id !== null;
    }
}
