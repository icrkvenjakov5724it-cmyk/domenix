<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    /**
     * Seed the demo customers and user accounts. All data is fictional.
     */
    public function run(): void
    {
        $alfapro = Customer::updateOrCreate(['name' => 'Alfapro IT d.o.o.'], ['type' => 'company']);
        $stolarija = Customer::updateOrCreate(['name' => 'Stolarska radionica Đorđević'], ['type' => 'company']);

        $this->seedUser('admin@domenix.test', 'Administrator', 'admin');
        $this->seedUser('marija.petrovic@alfapro.test', 'Marija Petrović', 'client', $alfapro);
        $this->seedUser('dragan.djordjevic@stolarija.test', 'Dragan Đorđević', 'client', $stolarija);
        $this->seedUser('milica.markovic@domenix.test', 'Milica Marković', 'operator');
        $this->seedUser('petar.ilic@domenix.test', 'Petar Ilić', 'operator', isActive: false);
    }

    private function seedUser(
        string $email,
        string $name,
        string $role,
        ?Customer $customer = null,
        bool $isActive = true,
    ): void {
        $user = User::firstOrNew(['email' => $email]);

        // email_verified_at is not mass assignable.
        $user->forceFill([
            'name' => $name,
            'password' => 'password',
            'role' => $role,
            'is_active' => $isActive,
            'customer_id' => $customer?->id,
            'email_verified_at' => now(),
        ])->save();
    }
}
