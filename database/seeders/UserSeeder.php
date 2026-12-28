<?php

namespace Database\Seeders;

use App\Models\Factory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $factory1 = Factory::where('code', '1')->first();
        $factory2 = Factory::where('code', '2')->first();
        $factory3 = Factory::where('code', '3')->first();

        $users = [
            [
                'nik' => '060000001',
                'name' => 'ADMIN SISTEM',
                'email' => 'admin@queincutting.test',
                'role' => 'admin',
                'factory_id' => null,
                'password' => Hash::make('password'),
                'is_active' => true,
            ],
            [
                'nik' => '061901247',
                'name' => 'ADI TRI WICAKSONO',
                'email' => 'adi@queincutting.test',
                'role' => 'operator',
                'factory_id' => $factory1?->id,
                'password' => Hash::make('password'),
                'is_active' => true,
            ],
            [
                'nik' => '061800123',
                'name' => 'BUDI SANTOSO',
                'email' => 'budi@queincutting.test',
                'role' => 'spv',
                'factory_id' => $factory1?->id,
                'password' => Hash::make('password'),
                'is_active' => true,
            ],
            [
                'nik' => '062100430',
                'name' => 'TOMMY GINANJAR',
                'email' => 'tommy@queincutting.test',
                'role' => 'operator',
                'factory_id' => $factory2?->id,
                'password' => Hash::make('password'),
                'is_active' => true,
            ],
            [
                'nik' => '061700456',
                'name' => 'SITI RAHAYU',
                'email' => 'siti@queincutting.test',
                'role' => 'spv',
                'factory_id' => $factory2?->id,
                'password' => Hash::make('password'),
                'is_active' => true,
            ],
            [
                'nik' => '062200722',
                'name' => 'MAIKE SUSANTI',
                'email' => 'maike@queincutting.test',
                'role' => 'operator',
                'division' => 'cutting',
                'factory_id' => $factory3?->id,
                'password' => Hash::make('password'),
                'is_active' => true,
            ],
            [
                'nik' => '062300801',
                'name' => 'DEWI LESTARI',
                'email' => 'dewi.endline@queincutting.test',
                'role' => 'operator',
                'division' => 'endline',
                'factory_id' => $factory1?->id,
                'password' => Hash::make('password'),
                'is_active' => true,
            ],
            [
                'nik' => '062300802',
                'name' => 'HENDRA WIJAYA',
                'email' => 'hendra.endline@queincutting.test',
                'role' => 'spv',
                'division' => 'endline',
                'factory_id' => $factory1?->id,
                'password' => Hash::make('password'),
                'is_active' => true,
            ],
            [
                'nik' => '062300901',
                'name' => 'RINA KUSUMA',
                'email' => 'rina.dd@queincutting.test',
                'role' => 'operator',
                'division' => 'duck_down',
                'factory_id' => $factory1?->id,
                'password' => Hash::make('password'),
                'is_active' => true,
            ],
            [
                'nik' => '062300902',
                'name' => 'AGUS PRASETYO',
                'email' => 'agus.dd@queincutting.test',
                'role' => 'spv',
                'division' => 'duck_down',
                'factory_id' => $factory1?->id,
                'password' => Hash::make('password'),
                'is_active' => true,
            ],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['nik' => $user['nik']],
                $user
            );
        }
    }
}
