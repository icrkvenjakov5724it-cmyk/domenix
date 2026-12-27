<?php

namespace Database\Seeders;

use App\Models\DomainExtension;
use Illuminate\Database\Seeder;

class DomainExtensionSeeder extends Seeder
{
    /**
     * Seed the domain extensions, stored without the leading dot.
     */
    public function run(): void
    {
        $extensions = [
            ['rs', 'Nacionalna ekstenzija Srbije', true],
            ['co.rs', 'Ekstenzija za firme i preduzetnike u Srbiji', true],
            ['com', 'Međunarodna ekstenzija za poslovne sajtove', true],
            ['net', 'Međunarodna ekstenzija za mrežne i tehnološke usluge', true],
            ['org', 'Međunarodna ekstenzija za organizacije i udruženja', true],
            ['info', 'Međunarodna ekstenzija za informativne sajtove', false],
        ];

        foreach ($extensions as [$name, $description, $isActive]) {
            DomainExtension::updateOrCreate(
                ['name' => $name],
                ['description' => $description, 'is_active' => $isActive],
            );
        }
    }
}
