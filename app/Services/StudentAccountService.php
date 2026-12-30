<?php

namespace App\Services;

use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class StudentAccountService
{
    public const DEFAULT_PASSWORD = '123456';

    /**
     * Provision a dedicated login account for a student. Only Super Admin is authorized.
     */
    public function provisionForStudent(
        Student $student,
        User $actor,
        ?string $password = null,
        ?string $username = null,
        ?string $email = null,
    ): User {
        $this->ensureSuperAdmin($actor);

        if ($student->user_id && $student->user) {
            return $student->user;
        }

        return DB::transaction(function () use ($student, $password, $username, $email): User {
            $resolvedUsername = $this->resolveUniqueUsername($username ?: $student->nis);
            $resolvedEmail = $this->resolveUniqueEmail($email ?: ($student->email ?: strtolower($student->nis).'@student.aksentra.ac.id'));
            $resolvedPassword = $password ?: self::DEFAULT_PASSWORD;

            $user = User::query()->create([
                'name' => $student->full_name,
                'username' => $resolvedUsername,
                'email' => $resolvedEmail,
                'identity_number' => $this->resolveUniqueIdentityNumber($student->nis),
                'phone' => $student->phone,
                'password' => $resolvedPassword,
                'email_verified_at' => now(),
                'is_active' => $student->status === 'aktif',
            ]);

            $user->syncRoles([Role::STUDENT]);

            $student->forceFill([
                'user_id' => $user->id,
                'email' => $student->email ?: $resolvedEmail,
            ])->save();

            return $user;
        });
    }

    /**
     * Provision accounts for all students who do not have a user account yet.
     */
    public function provisionMissingForAllStudents(User $actor, ?string $defaultPassword = null): int
    {
        $this->ensureSuperAdmin($actor);

        $studentsWithoutAccount = Student::query()
            ->whereNull('user_id')
            ->orderBy('id')
            ->get();

        $created = 0;
        foreach ($studentsWithoutAccount as $student) {
            $this->provisionForStudent($student, $actor, $defaultPassword);
            $created++;
        }

        return $created;
    }

    /**
     * Update a student's account credentials and optionally reset password (Super Admin only).
     */
    public function updateAccount(
        Student $student,
        User $actor,
        string $username,
        string $email,
        ?string $newPassword = null,
        ?bool $isActive = null,
    ): User {
        $this->ensureSuperAdmin($actor);

        if (! $student->user) {
            abort(404, 'Siswa ini belum memiliki akun login.');
        }

        $payload = [
            'username' => trim($username),
            'email' => strtolower(trim($email)),
        ];

        if ($newPassword !== null && $newPassword !== '') {
            $payload['password'] = $newPassword;
        }

        if ($isActive !== null) {
            $payload['is_active'] = $isActive;
        }

        $student->user->update($payload);

        return $student->user->fresh();
    }

    /**
     * Reset a student's login password (Super Admin only).
     */
    public function resetPassword(Student $student, User $actor, string $newPassword): void
    {
        $this->ensureSuperAdmin($actor);

        if (! $student->user) {
            abort(404, 'Siswa ini belum memiliki akun login.');
        }

        $student->user->update([
            'password' => $newPassword,
        ]);
    }

    /**
     * Toggle active status of a student's login account (Super Admin only).
     */
    public function toggleActive(Student $student, User $actor): bool
    {
        $this->ensureSuperAdmin($actor);

        if (! $student->user) {
            abort(404, 'Siswa ini belum memiliki akun login.');
        }

        $newState = ! $student->user->is_active;
        $student->user->update(['is_active' => $newState]);

        return $newState;
    }

    private function ensureSuperAdmin(User $actor): void
    {
        if (! $actor->isSuperAdmin()) {
            throw new AuthorizationException('Hanya Super Admin yang berhak membuat dan mengelola akun siswa.');
        }
    }

    private function resolveUniqueUsername(string $base): string
    {
        $candidate = preg_replace('/[^a-zA-Z0-9._-]/', '', strtolower(trim($base))) ?: 'siswa';
        $unique = $candidate;
        $counter = 1;

        while (User::query()->where('username', $unique)->exists()) {
            $unique = $candidate.'_'.$counter++;
        }

        return $unique;
    }

    private function resolveUniqueEmail(string $base): string
    {
        $candidate = strtolower(trim($base));
        if (! User::query()->where('email', $candidate)->exists()) {
            return $candidate;
        }

        [$local, $domain] = explode('@', $candidate) + ['siswa', 'student.aksentra.ac.id'];
        $counter = 1;
        do {
            $unique = "{$local}{$counter}@{$domain}";
            $counter++;
        } while (User::query()->where('email', $unique)->exists());

        return $unique;
    }

    private function resolveUniqueIdentityNumber(string $nis): ?string
    {
        return User::query()->where('identity_number', $nis)->exists() ? null : $nis;
    }
}
