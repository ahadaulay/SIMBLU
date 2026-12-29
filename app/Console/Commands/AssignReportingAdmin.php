<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class AssignReportingAdmin extends Command
{
    protected $signature = 'reporting:admin {email : Email akun yang akan ditetapkan} {--role=SUPERADMIN : Role tujuan (SUPERADMIN atau ADMIN)}';

    protected $description = 'Assign the reporting superadmin or admin role to an existing account';

    public function handle(): int
    {
        $role = strtoupper((string) $this->option('role'));
        if (! in_array($role, [User::ROLE_SUPERADMIN, User::ROLE_ADMIN], true)) {
            $this->error('Role harus SUPERADMIN atau ADMIN.');

            return self::FAILURE;
        }

        $user = User::where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('Akun tidak ditemukan.');

            return self::FAILURE;
        }
        $label = User::ROLE_LABELS[$role] ?? $role;
        if (! $this->confirm('Tetapkan '.$user->email.' sebagai '.$label.' SatuData?')) {
            return self::FAILURE;
        }
        $user->update(['role' => $role, 'active' => true, 'unit_id' => null]);
        $this->info($label.' SatuData berhasil ditetapkan.');

        return self::SUCCESS;
    }
}
