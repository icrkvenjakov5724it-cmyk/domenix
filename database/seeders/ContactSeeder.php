<?php

namespace Database\Seeders;

use App\Models\Contact;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Seeder;

class ContactSeeder extends Seeder
{
    /**
     * Seed the demo contacts. All data is fictional.
     */
    public function run(): void
    {
        $alfapro = Customer::where('name', 'Alfapro IT d.o.o.')->firstOrFail();
        $stolarija = Customer::where('name', 'Stolarska radionica Đorđević')->firstOrFail();
        $admin = User::where('email', 'admin@domenix.test')->firstOrFail();

        $noviSad = ['city' => 'Novi Sad', 'postal_code' => '21000'];
        $cacak = ['city' => 'Čačak', 'postal_code' => '32000'];

        $contacts = [
            [
                'customer_id' => $alfapro->id,
                'type' => 'individual',
                'first_name' => 'Marija',
                'last_name' => 'Petrović',
                'street' => 'Primerna 12',
                ...$noviSad,
                'email' => 'marija.petrovic@alfapro.test',
                'phone' => '060/555-0101',
            ],
            [
                'customer_id' => $alfapro->id,
                'type' => 'individual',
                'first_name' => 'Jovan',
                'last_name' => 'Nikolić',
                'street' => 'Primerna 25',
                ...$noviSad,
                'email' => 'jovan.nikolic@alfapro.test',
                'phone' => '061/555-0102',
            ],
            [
                'customer_id' => $alfapro->id,
                'type' => 'company',
                'first_name' => 'Marija',
                'last_name' => 'Petrović',
                'company_name' => 'Alfapro IT d.o.o.',
                'registration_number' => '99000001',
                'street' => 'Primerna 12',
                ...$noviSad,
                'email' => 'office@alfapro.test',
                'phone' => '062/555-0103',
            ],
            [
                'customer_id' => $alfapro->id,
                'type' => 'company',
                'first_name' => 'Nenad',
                'last_name' => 'Savić',
                'company_name' => 'Kafe Dunav d.o.o.',
                'registration_number' => '99000002',
                'street' => 'Izmišljeni kej 3',
                ...$noviSad,
                'email' => 'kontakt@kafedunav.test',
                'phone' => '063/555-0104',
            ],
            [
                'customer_id' => $stolarija->id,
                'type' => 'company',
                'first_name' => 'Dragan',
                'last_name' => 'Đorđević',
                'company_name' => 'Stolarska radionica Đorđević',
                'registration_number' => '99000003',
                'street' => 'Zanatska 7',
                ...$cacak,
                'email' => 'dragan.djordjevic@stolarija.test',
                'phone' => '064/555-0105',
            ],
        ];

        foreach ($contacts as $contact) {
            Contact::updateOrCreate(
                ['customer_id' => $contact['customer_id'], 'email' => $contact['email']],
                [...$contact, 'country' => 'RS', 'updated_by' => $admin->id],
            );
        }
    }
}
