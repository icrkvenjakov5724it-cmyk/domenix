<?php

namespace App\Models\Concerns;

/**
 * Names of a contact, shared by the directory and the copies kept in requests.
 */
trait HasContactName
{
    public function isCompany(): bool
    {
        return $this->type === 'company';
    }

    public function personName(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    /**
     * The company name for companies that have one, otherwise the person's name.
     */
    public function displayName(): string
    {
        return $this->isCompany() && $this->company_name ? $this->company_name : $this->personName();
    }
}
