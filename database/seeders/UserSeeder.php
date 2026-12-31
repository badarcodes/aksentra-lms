<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed default AKSENTRA foundation accounts for all roles.
     */
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Administrator AKSENTRA',
                'username' => 'superadmin',
                'email' => 'admin@aksentra.sch.id',
                'identity_number' => 'ADM-0001',
                'phone' => '081100000001',
                'password' => 'password',
                'role' => Role::SUPER_ADMIN,
            ],
            [
                'name' => 'Drs. Ahmad Fauzi, M.M',
                'username' => 'kepsek',
                'email' => 'kepsek@aksentra.sch.id',
                'identity_number' => 'KSK-0001',
                'phone' => '081100000005',
                'password' => 'password',
                'role' => Role::PRINCIPAL,
            ],
            [
                'name' => 'Rina Kusuma, M.Kom',
                'username' => 'akademik',
                'email' => 'akademik@aksentra.sch.id',
                'identity_number' => 'AKD-1001',
                'phone' => '081100000002',
                'password' => 'password',
                'role' => Role::ACADEMIC_ADMIN,
            ],
            [
                'name' => 'Dr. Hendra Wijaya',
                'username' => 'guru',
                'email' => 'guru@aksentra.sch.id',
                'identity_number' => 'GRU-2001',
                'phone' => '081100000003',
                'password' => 'password',
                'role' => Role::INSTRUCTOR,
            ],
            [
                'name' => 'Nadia Pratama Putri',
                'username' => '20260001',
                'email' => 'siswa@aksentra.sch.id',
                'identity_number' => '20260001',
                'phone' => '081100000004',
                'password' => '123456',
                'role' => Role::STUDENT,
            ],
            [
                'name' => 'Agus Pratama (Orang Tua)',
                'username' => 'orangtua',
                'email' => 'orangtua@aksentra.sch.id',
                'identity_number' => 'ORT-2026001',
                'phone' => '081300010001',
                'password' => 'password',
                'role' => Role::PARENT,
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
