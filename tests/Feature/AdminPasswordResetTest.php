<?php

use App\Filament\Pages\Auth\RequestPasswordReset;
use App\Filament\Pages\Auth\ResetPassword;
use App\Models\SiteSetting;
use App\Notifications\ResetPassword as ResetPasswordNotification;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    Filament::setCurrentPanel('admin');
    Filament::bootCurrentPanel();
});

test('admin login page shows the forgot password link', function () {
    $this->get(route('filament.admin.auth.login'))
        ->assertOk()
        ->assertSee('Lupa kata sandi?')
        ->assertSee(route('filament.admin.auth.password-reset.request'), false);
});

test('admin forgot password page uses the indonesian auth layout', function () {
    $this->get(route('filament.admin.auth.password-reset.request'))
        ->assertOk()
        ->assertSee('Lupa kata sandi?')
        ->assertSee('Alamat email')
        ->assertSee('Kirim email')
        ->assertSee('Kembali ke halaman masuk')
        ->assertSee('auth-shell');
});

test('admin can request a new password link', function () {
    Notification::fake();
    $user = adminPanelUser();

    Livewire::test(RequestPasswordReset::class)
        ->fillForm(['email' => $user->email])
        ->call('request')
        ->assertHasNoFormErrors();

    $url = null;

    Notification::assertSentTo(
        $user,
        ResetPasswordNotification::class,
        function (ResetPasswordNotification $notification) use (&$url): bool {
            $url = $notification->url;

            return str_contains($notification->url, '/admin/password-reset/reset');
        },
    );

    expect($url)->not->toBeNull();
});

test('reset password email uses the indonesian template', function () {
    SiteSetting::create(['school_name' => 'Pondok Ilmu']);
    $user = adminPanelUser();
    $notification = new ResetPasswordNotification('token-uji');
    $notification->url = 'https://example.test/admin/password-reset/reset?token=uji';

    $mail = $notification->toMail($user);
    $html = $mail->render();

    expect($mail->subject)->toBe('Atur Ulang Kata Sandi - Pondok Ilmu')
        ->and($html)->toContain('Atur Ulang Kata Sandi')
        ->and($html)->toContain($user->name)
        ->and($html)->toContain($notification->url)
        ->and($html)->toContain('60 menit');
});

test('admin can reset the password from the reset link', function () {
    $user = adminPanelUser();
    $token = Password::broker()->createToken($user);

    Livewire::test(ResetPassword::class, [
        'email' => $user->email,
        'token' => $token,
    ])
        ->fillForm([
            'password' => 'PasswordBaru123',
            'passwordConfirmation' => 'PasswordBaru123',
        ])
        ->call('resetPassword')
        ->assertHasNoFormErrors();

    expect(Hash::check('PasswordBaru123', $user->fresh()->password))->toBeTrue();
});
