<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            [
                'first_name' => 'Jean',
                'last_name' => 'Mbarga',
                'email' => 'jean.mbarga@example.com',
                'phone' => '+237 677 123 456',
                'address' => 'Douala, Akwa',
            ],
            [
                'first_name' => 'Marie',
                'last_name' => 'Ngo',
                'email' => 'marie.ngo@example.com',
                'phone' => '+237 699 234 567',
                'address' => 'Yaoundé, Bastos',
            ],
            [
                'first_name' => 'Paul',
                'last_name' => 'Biya',
                'email' => 'paul.biya@example.com',
                'phone' => '+237 655 345 678',
                'address' => 'Bafoussam, Centre',
            ],
            [
                'first_name' => 'Aïcha',
                'last_name' => 'Diallo',
                'email' => 'aicha.diallo@example.com',
                'phone' => '+237 677 456 789',
                'address' => 'Garoua, Marché Central',
            ],
            [
                'first_name' => 'Emmanuel',
                'last_name' => 'Etoa',
                'email' => 'emmanuel.etoa@example.com',
                'phone' => '+237 688 567 890',
                'address' => 'Douala, Bonanjo',
            ],
            [
                'first_name' => 'Fatou',
                'last_name' => 'Sow',
                'email' => 'fatou.sow@example.com',
                'phone' => '+237 699 678 901',
                'address' => 'Bamenda, Commercial Avenue',
            ],
            [
                'first_name' => 'Charles',
                'last_name' => 'Atangana',
                'email' => 'charles.atangana@example.com',
                'phone' => '+237 677 789 012',
                'address' => 'Yaoundé, Omnisports',
            ],
            [
                'first_name' => 'Béatrice',
                'last_name' => 'Mballa',
                'email' => 'beatrice.mballa@example.com',
                'phone' => '+237 688 890 123',
                'address' => 'Douala, Deido',
            ],
            [
                'first_name' => 'Joseph',
                'last_name' => 'Fouda',
                'email' => 'joseph.fouda@example.com',
                'phone' => '+237 699 901 234',
                'address' => 'Buea, Molyko',
            ],
            [
                'first_name' => 'Claudine',
                'last_name' => 'Moukouri',
                'email' => 'claudine.moukouri@example.com',
                'phone' => '+237 677 012 345',
                'address' => 'Kribi, Beach Road',
            ],
        ];

        foreach ($customers as $customer) {
            Customer::firstOrCreate(
                ['email' => $customer['email']],
                $customer
            );
        }

        $this->command->info('✅ Customers seeded successfully.');
    }
}
