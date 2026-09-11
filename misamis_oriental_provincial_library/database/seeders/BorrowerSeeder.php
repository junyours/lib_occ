<?php

namespace Database\Seeders;

use App\Models\Borrower;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class BorrowerSeeder extends Seeder
{
    public function run(): void
    {
        // Create the borrower's login account
        $user = User::updateOrCreate(
            ['email' => 'borrower@library.com'],
            [
                'name'     => 'Juan Dela Cruz',
                'email'    => 'borrower@library.com',
                'password' => Hash::make('password'),
                'role'     => 'borrower',
            ]
        );

        // Create the borrower profile linked to that user
        Borrower::updateOrCreate(
            ['user_id' => $user->id],
            [
                'email'               => 'borrower@library.com',
                'first_name'          => 'Juan',
                'last_name'           => 'Dela Cruz',
                'middle_name'         => 'Santos',
                'phone'               => '09171234567',
                'gender'              => 'male',
                'civil_status'        => 'single',
                'age'                 => 28,
                'id_type'             => 'National ID',
                'id_number'           => 'PSN-2024-000001',
                'country'             => 'Philippines',
                'province'            => 'Misamis Oriental',
                'city'                => 'Cagayan de Oro',
                'barangay'            => 'Poblacion',
                'street'              => '123 Rizal Street',
                'postal_code'         => '9000',
                'verification_status' => 'verified',
                'is_active'           => true,
            ]
        );
    }
}
