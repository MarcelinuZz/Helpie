<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('helpie.admin_email');
        $password = config('helpie.admin_password');
        if (app()->isProduction() && strlen($password) < 12) {
            throw new \RuntimeException('Set a strong HELPIE_ADMIN_PASSWORD before seeding production.');
        }

        $admin = User::firstOrNew(['email' => $email]);
        if (! $admin->exists) {
            $admin->name = 'Helpie Team';
            $admin->password = Hash::make($password);
            $admin->email_verified_at = now();
            $admin->role = 'admin';
            $admin->save();
        }

        if (config('helpie.seed_demo') && ! app()->isProduction()) {
            $this->call(DemoSeeder::class);
        }
    }
}
