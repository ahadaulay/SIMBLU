<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use LogicException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('reporting.seed_admin.email');
        $password = config('reporting.seed_admin.password');

        if (blank($email) || blank($password)) {
            throw new LogicException(
                'Isi SATUDATA_SEED_ADMIN_EMAIL dan SATUDATA_SEED_ADMIN_PASSWORD sebelum menjalankan seeder.',
            );
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Super Admin',
                'username' => 'superadmin',
                'password' => $password,
                'role' => User::ROLE_SUPERADMIN,
                'unit_id' => null,
                'active' => true,
            ],
        );
    }
}
