<?php

namespace App\Filament\Pages\Auth;

use App\Support\Erp;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use SensitiveParameter;

/** Masuk dengan email ATAU nomor HP (untuk karyawan yang absen dari HP). */
class Login extends BaseLogin
{
    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')->label('Email atau no. HP')->required()->autocomplete('username')->autofocus();
    }

    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        $id = trim((string) $data['email']);

        return str_contains($id, '@')
            ? ['email' => $id, 'password' => $data['password']]
            : ['phone' => Erp::phone($id) ?: '-', 'password' => $data['password']];
    }
}
