<?php

namespace Tests\Feature;

use App\Livewire\Pages\Contact;
use App\Notifications\ContactFormSubmitted;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class ContactFormSubmissionTest extends TestCase
{
    private const CONTACT = [
        'name' => 'Lara Muster',
        'email' => 'lara@example.test',
        'subject' => 'Frage zur Bewertung',
        'message' => 'Wo finde ich meine Bewertung?',
    ];

    public function test_invalid_submission_keeps_inputs_and_does_not_send(): void
    {
        Notification::fake();

        Livewire::test(Contact::class)
            ->set(self::CONTACT)
            ->set('email', 'ungültig')
            ->call('send')
            ->assertHasErrors(['email' => 'email'])
            ->assertSet('email', 'ungültig')
            ->assertSet('message', self::CONTACT['message'])
            ->assertDispatched('contact-send-failed')
            ->assertDontSee('Vielen Dank für deine Nachricht!');

        Notification::assertNothingSent();
    }

    public function test_failed_transport_keeps_inputs_and_a_retry_clears_them_only_on_success(): void
    {
        config(['mail.default' => 'array']);

        Notification::shouldReceive('send')->once()
            ->withArgs(fn (AnonymousNotifiable $notifiable, ContactFormSubmitted $notification): bool =>
                $notifiable->routeNotificationFor('mail') === 'info@regulierungs-check.de'
                && $notification->toArray($notifiable) === self::CONTACT,
            )
            ->andThrow(new TransportException('Simulierter Versandfehler'));

        $component = Livewire::test(Contact::class)
            ->set(self::CONTACT)
            ->call('send')
            ->assertHasNoErrors();

        foreach (self::CONTACT as $field => $value) {
            $component->assertSet($field, $value);
        }

        $component->assertSee('Deine Nachricht konnte nicht gesendet werden.')
            ->assertDontSee('Vielen Dank für deine Nachricht!')
            ->assertDispatched('contact-send-failed');

        Notification::fake();

        $component->call('send')
            ->assertHasNoErrors()
            ->assertSee('Vielen Dank für deine Nachricht!')
            ->assertDontSee('Deine Nachricht konnte nicht gesendet werden.')
            ->assertNotDispatched('contact-send-failed');

        foreach (array_keys(self::CONTACT) as $field) {
            $component->assertSet($field, null);
        }

        Notification::assertSentOnDemand(
            ContactFormSubmitted::class,
            fn (ContactFormSubmitted $notification, array $channels, AnonymousNotifiable $notifiable): bool =>
                $channels === ['mail']
                && $notifiable->routeNotificationFor('mail') === 'info@regulierungs-check.de'
                && $notification->toArray($notifiable) === self::CONTACT,
        );
        Notification::assertSentOnDemandTimes(ContactFormSubmitted::class, 1);
    }
}
