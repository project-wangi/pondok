<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\PasswordReset\RequestPasswordReset as BaseRequestPasswordReset;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

class RequestPasswordReset extends BaseRequestPasswordReset
{
    protected static string $layout = 'filament.auth.layout';

    protected string $view = 'filament.auth.login';

    public function getSubheading(): string|Htmlable|null
    {
        $loginUrl = e(filament()->getLoginUrl());

        return new HtmlString(
            'Masukkan email akun admin Anda untuk menerima tautan atur ulang kata sandi. '
            .'<a class="auth-subheading-link" href="'.$loginUrl.'">Kembali ke halaman masuk</a>'
        );
    }
}
