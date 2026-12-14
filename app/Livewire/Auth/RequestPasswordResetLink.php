<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Component;
use Throwable;

class RequestPasswordResetLink extends Component
{
    public $email;

    public function sendResetLink(): void
    {
        $validated = $this->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ], [
            'email.required' => 'Bitte gib deine E-Mail-Adresse ein.',
            'email.email' => 'Bitte gib eine gültige E-Mail-Adresse ein.',
        ]);

        session()->forget('password-reset-link-error');
        session()->flash('password-reset-status', 'Wenn ein Konto zu dieser E-Mail-Adresse existiert, erhältst du einen Link zum Zurücksetzen deines Passworts.');

        $email = $validated['email'];
        $secret = (string) config('app.key');
        $network = hash_hmac('sha256', (string) request()->ip(), $secret);
        $identity = hash_hmac('sha256', Str::lower($email), $secret);

        if (RateLimiter::hit('password-reset-request:network:'.$network, 600) > 12
            || RateLimiter::hit('password-reset-request:identity:'.$identity, 900) > 3) {
            return;
        }

        $deliver = DB::transaction(function () use ($email): ?Closure {
            $user = User::query()->where('email', $email)->lockForUpdate()->first();

            if ($user === null) {
                return null;
            }

            $sendNotification = null;

            Password::broker(config('fortify.passwords'))->sendResetLink(
                ['email' => $user->email],
                static function (User $recipient, string $token) use (&$sendNotification): void {
                    // Send after the broker token is committed and the account lock is released.
                    $sendNotification = static fn () => $recipient->sendPasswordResetNotification($token);
                },
            );

            return $sendNotification;
        });

        try {
            $deliver?->__invoke();
        } catch (Throwable $exception) {
            Log::warning('Password reset notification could not be sent.', ['error_type' => $exception::class]);
        }
    }

    public function render()
    {
        return view('livewire.auth.request-password-reset-link')->layout('layouts.app');
    }
}
