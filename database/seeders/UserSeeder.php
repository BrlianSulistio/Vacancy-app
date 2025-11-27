<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $rolePerusahaan = Role::where('name', 'perusahaan')->first();
        $roleFreelancer = Role::where('name', 'freelancer')->first();

        $userPerusahaan = User::firstOrCreate(
            ['email' => 'perusahaan@example.com'],
            [
               'name' => 'User Perusahaan',
               'password' => Hash::make('password123'),
            ]
        );
        $userPerusahaan->assignRole($rolePerusahaan);

        $userFreelancer = User::firstOrCreate(
            ['email' => 'freelancer@example.com'],
            [
                'name' => 'User Freelancer',
                'password' => Hash::make('password123'),
            ]
        );
        $userFreelancer->assignRole($roleFreelancer);
    }
}
