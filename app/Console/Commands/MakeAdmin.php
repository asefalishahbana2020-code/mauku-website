<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class MakeAdmin extends Command
{
    protected $signature = 'mauku:admin {email?} {--name=Admin Mauku} {--password=}';

    protected $description = 'Buat akun admin baru, atau ganti password admin yang sudah ada';

    public function handle(): int
    {
        $email = $this->argument('email') ?: $this->ask('Email admin');
        $password = $this->option('password') ?: $this->secret('Password (min. 8 karakter)');
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen((string) $password) < 8) {
            $this->error('Email tidak valid atau password kurang dari 8 karakter.');

            return self::FAILURE;
        }

        $user = User::updateOrCreate(['email' => $email], ['name' => $this->option('name'), 'password' => Hash::make($password)]);
        $this->info(($user->wasRecentlyCreated ? 'Admin dibuat: ' : 'Password diperbarui: ').$email);

        return self::SUCCESS;
    }
}
