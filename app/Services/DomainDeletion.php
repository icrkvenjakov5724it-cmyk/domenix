<?php

namespace App\Services;

use App\Models\Domain;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records that the registry has deleted an expired domain; the domain stays in our database.
 */
class DomainDeletion
{
    public const NOT_ALLOWED = 'Ova radnja nije dozvoljena u trenutnom statusu domena.';

    public const OPEN_RENEWAL = 'Brisanje ne može da se evidentira dok za domen postoji otvoren zahtev za produženje.';

    /**
     * @throws ValidationException When the deletion may not be recorded.
     */
    public function record(Domain $domain, User $operator): void
    {
        DB::transaction(function () use ($domain, $operator) {
            // Read again under a lock: the domain may have been renewed or deleted in the meantime.
            $locked = Domain::lockForUpdate()->findOrFail($domain->id);

            $problem = match (true) {
                $locked->status() !== 'pending_deletion' => self::NOT_ALLOWED,
                $locked->hasOpenRenewal() => self::OPEN_RENEWAL,
                default => null,
            };

            if ($problem !== null) {
                throw ValidationException::withMessages(['domain' => $problem]);
            }

            // A deleted domain no longer exists in the DNS.
            $locked->update([
                'dns_active' => false,
                'deleted_from_registry_at' => now(),
                'deleted_from_registry_by' => $operator->id,
            ]);
        });
    }
}
