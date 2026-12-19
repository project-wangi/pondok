<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\PasswordReset\ResetPassword as BaseResetPassword;
use Illuminate\Contracts\Support\Htmlable;

class ResetPassword extends BaseResetPassword
{
    protected static string $layout = 'filament.auth.layout';

    protected string $view = 'filament.auth.login';

    public function getSubheading(): string|Htmlable|null
    {
        return 'Masukkan kata sandi baru untuk akun admin Anda.';
    }
}
