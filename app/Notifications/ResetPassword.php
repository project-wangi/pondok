<?php

namespace App\Notifications;

use App\Models\SiteSetting;
use Filament\Auth\Notifications\ResetPassword as BaseResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPassword extends BaseResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $schoolName = SiteSetting::current()->school_name ?: config('app.name');
        $berlakuMenit = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject('Atur Ulang Kata Sandi - '.$schoolName)
            ->view('emails.reset-kata-sandi', [
                'user' => $notifiable,
                'url' => $this->url,
                'schoolName' => $schoolName,
                'berlakuMenit' => $berlakuMenit,
            ]);
    }
}
