<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed default AKSENTRA foundation accounts.
     */
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Administrator AKSENTRA',
                'username' => 'superadmin',
                'email' => 'admin@aksentra.ac.id',
                'identity_number' => 'ADM-0001',
                'phone' => '081100000001',
                'password' => 'password',
                'role' => Role::SUPER_ADMIN,
            ],
            [
                'name' => 'Rina Kusuma, M.Kom',
                'username' => 'akademik',
                'email' => 'akademik@aksentra.ac.id',
                'identity_number' => 'AKD-1001',
                'phone' => '081100000002',
                'password' => 'password',
                'role' => Role::ACADEMIC_ADMIN,
            ],
            [
                'name' => 'Dr. Hendra Wijaya',
                'username' => 'dosen',
                'email' => 'dosen@aksentra.ac.id',
                'identity_number' => 'DSN-2001',
                'phone' => '081100000003',
                'password' => 'password',
                'role' => Role::INSTRUCTOR,
            ],
            [
                'name' => 'Nadia Pratama',
                'username' => 'mahasiswa',
                'email' => 'mahasiswa@aksentra.ac.id',
                'identity_number' => 'MHS-2026001',
                'phone' => '081100000004',
                'password' => 'password',
                'role' => Role::STUDENT,
            ],
        ];

        foreach ($accounts as $account) {
            $roleSlug = $account['role'];
            unset($account['role']);

            $user = User::query()->updateOrCreate(
                ['email' => $account['email']],
                array_merge($account, [
                    'email_verified_at' => now(),
                    'is_active' => true,
                ])
            );

            $user->syncRoles([$roleSlug]);
        }
    }
}
