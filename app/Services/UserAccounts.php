<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Changes and deletes accounts, so that somebody can always administer the application.
 */
class UserAccounts
{
    private const LAST_ADMIN = 'Ovo je poslednji aktivni administrator. Bar jedan mora da ostane.';

    /**
     * @param  array<string, mixed>  $data  Validated data of UserUpdateRequest.
     *
     * @throws ValidationException When the change is not allowed.
     */
    public function update(User $user, User $actor, array $data): void
    {
        DB::transaction(function () use ($user, $actor, $data) {
            $adminIds = $this->lockActiveAdmins();
            $losesRole = $data['role'] !== $user->role;
            $isDeactivated = $user->is_active && ! $data['is_active'];

            if ($user->is($actor)) {
                $this->refuseIf($losesRole, 'role', 'Ne možete da promenite sopstvenu ulogu.');
                $this->refuseIf($isDeactivated, 'is_active', 'Ne možete da deaktivirate sopstveni nalog.');
            }

            if ($adminIds === [$user->id]) {
                $this->refuseIf($losesRole, 'role', self::LAST_ADMIN);
                $this->refuseIf($isDeactivated, 'is_active', self::LAST_ADMIN);
            }

            $user->update($data);
        });
    }

    /**
     * @throws ValidationException When the account may not be deleted.
     */
    public function delete(User $user, User $actor): void
    {
        DB::transaction(function () use ($user, $actor) {
            $adminIds = $this->lockActiveAdmins();

            $this->refuseIf($user->is($actor), 'user', 'Ne možete da obrišete sopstveni nalog.');
            $this->refuseIf($adminIds === [$user->id], 'user', self::LAST_ADMIN);
            $this->refuseIf($user->hasHistory(), 'user', 'Nalog ima istoriju i ne može da se obriše. Deaktivirajte ga.');

            $user->tokens()->delete();
            $user->delete();
        });
    }

    /**
     * Two administrators who remove each other at the same moment wait here, so the second one is refused.
     *
     * @return list<int>
     */
    private function lockActiveAdmins(): array
    {
        return User::where('role', 'admin')->where('is_active', true)->lockForUpdate()->pluck('id')->all();
    }

    private function refuseIf(bool $condition, string $field, string $message): void
    {
        if ($condition) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }
}
