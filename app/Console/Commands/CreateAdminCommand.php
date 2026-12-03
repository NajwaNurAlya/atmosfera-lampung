<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAdminCommand extends Command
{
    protected $signature = 'admin:create {--name=} {--email=}';
    protected $description = 'Buat akun administrator ATMOSFERA LAMPUNG secara interaktif dan aman';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Nama lengkap admin');
        $email = $this->option('email') ?: $this->ask('Email admin');
        $password = $this->secret('Password admin (minimal 10 karakter)');
        $confirm = $this->secret('Konfirmasi password');

        if ($password !== $confirm) {
            $this->error('Konfirmasi password tidak cocok.');
            return self::FAILURE;
        }

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'password' => ['required', 'string', 'min:10'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $err) {
                $this->error($err);
            }
            return self::FAILURE;
        }

        $existing = User::where('email', $email)->first();
        if ($existing) {
            if (! $this->confirm("Akun {$email} sudah ada. Perbarui password dan aktifkan sebagai admin?")) {
                return self::SUCCESS;
            }
            $existing->update([
                'name' => $name,
                'password' => Hash::make($password),
                'role' => 'admin',
                'is_active' => true,
            ]);
            $this->info("Akun admin {$email} berhasil diperbarui.");
            return self::SUCCESS;
        }

        User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->info("Akun admin {$email} berhasil dibuat.");
        return self::SUCCESS;
    }
}
