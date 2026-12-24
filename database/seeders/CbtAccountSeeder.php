<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Membuat akun peserta untuk mengerjakan Tes CBT (/asesmen/cbt).
 *
 * Kredensial dapat diatur lewat variabel lingkungan:
 *   CBT_EMAIL / CBT_PASSWORD
 */
class CbtAccountSeeder extends Seeder
{
    public function run(): void
    {
        $email = strtolower(trim((string) env('CBT_EMAIL', 'peserta@smkmuhammadiyah01bekasi.sch.id')));
        $password = trim((string) env('CBT_PASSWORD', ''));

        if ($password === '') {
            if (app()->environment('production')) {
                $this->command?->warn('  peserta (CBT): CBT_PASSWORD kosong — akun dilewati.');

                return;
            }

            $password = 'password';
        }

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Peserta CBT',
                'password' => Hash::make($password),
                'role' => User::ROLE_PESERTA,
                'email_verified_at' => now(),
            ],
        );

        if (array_key_exists('is_active', $user->getAttributes()) ||
            Schema::hasColumn('users', 'is_active')) {
            $user->forceFill(['is_active' => true])->save();
        }

        $this->command?->info("  peserta (CBT): {$email}");
    }
}
