<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Barber;

class DatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create Admin User
        $admin = User::create([
            'name' => 'Admin Wiz Barber',
            'email' => 'admin@wizbarber.com',
            'password' => Hash::make('admin123'),
            'phone' => '081234567890',
            'role' => 'admin',
            // 'email_verified_at' => now(),
        ]);

        // Create Sample Barbers
        $barbers = [
            [
                'name' => 'Budi Santoso',
                'phone' => '081234567891',
                'experience_years' => 5,
                'specialty' => 'Classic Haircut, Fade, Pompadour',
                'is_available' => true,
            ],
            [
                'name' => 'Ahmad Rizki',
                'phone' => '081234567892',
                'experience_years' => 3,
                'specialty' => 'Modern Style, Undercut, Beard Trim',
                'is_available' => true,
            ],
            [
                'name' => 'Denny Wijaya',
                'phone' => '081234567893',
                'experience_years' => 7,
                'specialty' => 'Traditional Cut, Shaving, Kids Haircut',
                'is_available' => true,
            ],
        ];

        foreach ($barbers as $barber) {
            Barber::create($barber);
        }

        // Create Sample Customer
        User::create([
            'name' => 'Customer Test',
            'email' => 'customer@test.com',
            'password' => Hash::make('password123'),
            'phone' => '081234567894',
            'role' => 'customer',
            // 'email_verified_at' => now(),
        ]);

        $this->command->info('✅ Database seeded successfully!');
    }
}
