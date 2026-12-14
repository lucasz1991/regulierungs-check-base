<?php

namespace Tests\Feature;

use App\Livewire\Pages\Premium;
use App\Notifications\PublicFormNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class PremiumFormSubmissionTest extends TestCase
{
    private const PRIMARY = 'premium-preview@example.test';

    private const SECONDARY = 'kontakt@regulierungs-check.de';

    private const PAYLOAD = [
        'email' => 'anmeldung@example.test',
        'role' => 'Gutachter',
        'form_type' => 'abos',
        'page' => 'premium',
    ];

    public function test_invalid_email_keeps_inputs_and_does_not_send(): void
    {
        Notification::fake();

        Livewire::test(Premium::class)
            ->set('email', 'ungültig')
            ->set('role', self::PAYLOAD['role'])
            ->call('submit')
            ->assertHasErrors(['email' => 'email'])
            ->assertDispatched('premium-send-failed')
            ->assertSet('email', 'ungültig')
            ->assertSet('role', self::PAYLOAD['role'])
            ->assertSet('submitted', false);

        Notification::assertNothingSent();
    }

    public function test_retry_only_notifies_the_remaining_recipient_and_clears_inputs(): void
    {
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        (require database_path('migrations/2024_12_08_150601_create_settings_table.php'))->up();
        DB::table('settings')->insert([
            'type' => 'webcontent',
            'key' => 'contact_email',
            'value' => json_encode(self::PRIMARY),
        ]);

        Notification::shouldReceive('send')->once()
            ->withArgs(fn (AnonymousNotifiable $notifiable, PublicFormNotification $notification): bool =>
                $notifiable->routeNotificationFor('mail') === self::PRIMARY && $notification->data === self::PAYLOAD
            );
        Notification::shouldReceive('send')->once()
            ->withArgs(fn (AnonymousNotifiable $notifiable, PublicFormNotification $notification): bool =>
                $notifiable->routeNotificationFor('mail') === self::SECONDARY && $notification->data === self::PAYLOAD
            )
            ->andThrow(new TransportException('Simulierter Versandfehler'));

        $component = Livewire::test(Premium::class)
            ->set('email', self::PAYLOAD['email'])
            ->set('role', self::PAYLOAD['role'])
            ->call('submit')
            ->assertHasErrors(['delivery'])
            ->assertDispatched('premium-send-failed')
            ->assertSet('email', self::PAYLOAD['email'])
            ->assertSet('role', self::PAYLOAD['role'])
            ->assertSet('submitted', false);

        Notification::fake();

        $component->call('submit')
            ->assertHasNoErrors()
            ->assertSet('email', '')
            ->assertSet('role', '')
            ->assertSet('submitted', true)
            ->assertSee('Vielen Dank für deine unverbindliche Voranmeldung');

        Notification::assertSentOnDemand(
            PublicFormNotification::class,
            fn (PublicFormNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool =>
                $channels === ['mail']
                && $notifiable->routeNotificationFor('mail') === self::SECONDARY
                && $notification->data === self::PAYLOAD,
        );
        Notification::assertSentOnDemandTimes(PublicFormNotification::class, 1);
    }
}
