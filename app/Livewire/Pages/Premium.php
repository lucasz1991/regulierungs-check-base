<?php

namespace App\Livewire\Pages;

use App\Models\Setting;
use App\Notifications\PublicFormNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

class Premium extends Component
{
    public string $email = '';
    public string $role = '';

    #[Locked]
    public string $submissionId;

    #[Locked]
    public bool $submitted = false;

    public function mount(): void
    {
        $this->submissionId = (string) Str::uuid();
    }

    public function submit(): void
    {
        $this->submitted = false;
        $this->resetErrorBag('delivery');

        try {
            $data = $this->validate([
                'email' => ['required', 'email', 'max:255'],
                'role' => ['nullable', 'string', 'max:255'],
            ], [
                'email.required' => 'Bitte gib deine E-Mail-Adresse ein.',
                'email.email' => 'Bitte gib eine gültige E-Mail-Adresse ein.',
            ]);
        } catch (ValidationException $exception) {
            $this->dispatch('premium-send-failed');

            throw $exception;
        }

        $payload = array_merge($data, ['form_type' => 'abos', 'page' => 'premium']);
        $attemptKey = 'premium-form:' . hash_hmac(
            'sha256',
            $this->submissionId . "\n" . json_encode($payload, JSON_THROW_ON_ERROR),
            (string) config('app.key'),
        );

        try {
            $sent = Cache::lock($attemptKey . ':lock', 120)->get(function () use ($attemptKey, $payload): bool {
                $recipient = Setting::where('key', 'contact_email')->value('value') ?? 'lucas@zacharias-net.de';
                $recipients = array_unique([$recipient, 'kontakt@regulierungs-check.de']);
                $delivered = Cache::get($attemptKey, []);

                foreach ($recipients as $address) {
                    $recipientKey = hash('sha256', $address);
                    if (in_array($recipientKey, $delivered, true)) {
                        continue;
                    }

                    Notification::route('mail', $address)->notify(new PublicFormNotification($payload));
                    $delivered[] = $recipientKey;
                    Cache::put($attemptKey, $delivered, now()->addMinutes(30));
                }

                return true;
            });
        } catch (Throwable $exception) {
            Log::warning('Premium form delivery failed.', ['error_type' => $exception::class]);
            $this->addError('delivery', 'Deine Voranmeldung konnte nicht vollständig verarbeitet werden. Bitte versuche es erneut.');
            $this->dispatch('premium-send-failed');

            return;
        }

        if (! $sent) {
            $this->addError('delivery', 'Deine Voranmeldung wird bereits verarbeitet. Warte kurz und versuche es bei Bedarf erneut.');
            $this->dispatch('premium-send-failed');

            return;
        }

        $this->reset('email', 'role');
        $this->submissionId = (string) Str::uuid();
        $this->submitted = true;
    }

    public function render()
    {
        return view('livewire.pages.premium')->layout('layouts.app');
    }
}
