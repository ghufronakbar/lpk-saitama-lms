<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Demo staff accounts. Password "password" is for local/demo use only and
 * must be changed in production (docs/05-deploy-cpanel.md).
 */
class StaffSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        $staff = [
            ['username' => 'pimpinan', 'name' => 'Pimpinan (Demo)', 'role' => UserRole::Pimpinan],
            ['username' => 'admin', 'name' => 'Admin Akademik (Demo)', 'role' => UserRole::Admin],
            ['username' => 'guru1', 'name' => 'Sensei Rina', 'role' => UserRole::Guru],
            ['username' => 'guru2', 'name' => 'Sensei Dimas', 'role' => UserRole::Guru],
            ['username' => 'guru3', 'name' => 'Sensei Bayu (FMD)', 'role' => UserRole::Guru],
            ['username' => 'asrama', 'name' => 'Pembimbing Asrama (Demo)', 'role' => UserRole::PembimbingAsrama],
        ];

        foreach ($staff as $row) {
            User::query()->updateOrCreate(['username' => $row['username']], [
                ...$row,
                'password' => $password,
                'is_active' => true,
            ]);
        }
    }
}
