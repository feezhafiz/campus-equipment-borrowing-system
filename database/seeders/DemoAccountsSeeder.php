<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Akaun demo untuk pembangunan dan pembentangan: php artisan db:seed --class=DemoAccountsSeeder.
 * Akaun yang sudah wujud tidak diubah. Tidak dijalankan dalam production.
 */
class DemoAccountsSeeder extends Seeder
{
    public const ACCOUNTS = [
        ['admin', 'Demo Administrator', 'Administrator', 'admin123'],
        ['student', 'Demo Student', 'Student', 'student123'],
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Demo accounts must not be created in production.');
        }

        foreach (self::ACCOUNTS as [$account, $name, $role, $password]) {
            User::firstOrCreate(['matric_staff_no' => $account], [
                'name' => $name,
                'role' => $role,
                'password_hash' => Hash::make($password),
            ]);
        }
    }
}
