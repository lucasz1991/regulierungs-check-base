<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Actions\CompletePasswordReset;
use Laravel\Fortify\Contracts\ResetsUserPasswords;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ResetPassword extends Component
{
    #[Locked]
    public string $token = '';

    #[Locked]
    public string $email = '';

    public $password = '';

    public $password_confirmation = '';

    public function mount(string $token): void
    {
        $email = request()->query('email');
        $user = is_string($email) ? User::query()->where('email', $email)->first() : null;

        if ($user === null || ! Password::broker(config('fortify.passwords'))->tokenExists($user, $token)) {
            $this->redirectToLinkRequest();

            return;
        }

        $this->email = $user->email;
        $this->token = $token;
    }

    public function resetPassword(): void
    {
        $credentials = $this->validate([
            'password' => ['required', 'string', 'min:10', 'regex:/[A-Z]/', 'regex:/\W/'],
            'password_confirmation' => ['required', 'string', 'same:password'],
        ], [
            'password.required' => 'Bitte gib dein neues Passwort ein.',
            'password.min' => 'Das Passwort muss mindestens 10 Zeichen lang sein.',
            'password.regex' => 'Das Passwort muss mindestens einen Großbuchstaben und ein Sonderzeichen enthalten.',
            'password_confirmation.required' => 'Bitte bestätige dein Passwort.',
            'password_confirmation.same' => 'Die Passwörter stimmen nicht überein.',
        ]) + ['email' => $this->email, 'token' => $this->token];

        $status = DB::transaction(function () use ($credentials): string {
            // Serialize token issuance and reset for this account until the broker consumes the token.
            $user = User::query()->where('email', $this->email)->lockForUpdate()->first();

            if ($user === null) {
                return Password::INVALID_USER;
            }

            return Password::broker(config('fortify.passwords'))->reset($credentials, static function (User $user) use ($credentials): void {
                app(ResetsUserPasswords::class)->reset($user, $credentials);
                app(CompletePasswordReset::class)(app(StatefulGuard::class), $user);
            });
        });

        if ($status !== Password::PASSWORD_RESET) {
            $this->redirectToLinkRequest();

            return;
        }

        session()->flash('status', 'Dein Passwort wurde erfolgreich zurückgesetzt!');
        $this->redirectRoute('login');
    }

    private function redirectToLinkRequest(): void
    {
        session()->flash('password-reset-link-error', 'Der Link zum Zurücksetzen des Passworts ist ungültig oder abgelaufen.');
        $this->redirectRoute('password.request');
    }

    public function render()
    {
        return view('livewire.auth.reset-password')->layout('layouts.app');
    }
}
