<?php

namespace Tests\Feature;

use App\Http\Middleware\LogActivity;
use App\Livewire\Auth\RequestPasswordResetLink;
use App\Livewire\Auth\ResetPassword;
use App\Models\User;
use App\Notifications\CustomResetPasswordNotification;
use App\Notifications\SetPasswordNotification;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    private const NOTICE = 'Wenn ein Konto zu dieser E-Mail-Adresse existiert, erhältst du einen Link zum Zurücksetzen deines Passworts.';

    private const INVALID_LINK = 'Der Link zum Zurücksetzen des Passworts ist ungültig oder abgelaufen.';

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame(':memory:', DB::connection()->getDatabaseName());

        foreach ([
            '2014_10_12_000000_create_users_table',
            '2014_10_12_100000_create_password_reset_tokens_table',
            '2024_12_08_150601_create_settings_table',
            '2025_03_02_002008_create_pagebuilder_projects_table',
            '2025_03_08_103321_create_web_pages_table',
        ] as $migration) {
            (require database_path('migrations/'.$migration.'.php'))->up();
        }

        $this->withoutVite();
        $this->withoutMiddleware(LogActivity::class);
        $this->withoutExceptionHandling();
        Notification::fake();
    }

    public function test_request_screen_and_syntax_error_keep_email_available_for_correction(): void
    {
        $this->get(route('password.request'))->assertOk()->assertSee('Passwort vergessen');

        Livewire::test(RequestPasswordResetLink::class)
            ->set('email', 'ungültige-Adresse')
            ->call('sendResetLink')
            ->assertHasErrors(['email' => 'email'])
            ->assertSet('email', 'ungültige-Adresse')
            ->assertDontSee(self::NOTICE);

        Notification::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_known_and_unknown_addresses_get_the_same_response_and_broker_issues_one_token(): void
    {
        $user = $this->account('HistorischesKonto@example.test');

        foreach ([$user->email, 'unbekannt@example.test', $user->email] as $email) {
            $this->requestLink($email);
        }

        Notification::assertSentToTimes($user, CustomResetPasswordNotification::class, 1);
        Notification::assertSentTimes(CustomResetPasswordNotification::class, 1);
        $this->assertDatabaseCount('password_reset_tokens', 1);
    }

    public function test_repeat_requests_are_limited_per_identity_after_the_broker_cooldown(): void
    {
        $user = $this->account();
        $this->freezeTime();

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->requestLink($user->email);
            $this->travel(61)->seconds();
        }

        Notification::assertSentToTimes($user, CustomResetPasswordNotification::class, 3);
        $this->assertDatabaseCount('password_reset_tokens', 1);
    }

    public function test_request_limit_also_applies_across_addresses_for_a_guest(): void
    {
        $user = $this->account();

        for ($attempt = 0; $attempt < 12; $attempt++) {
            $this->requestLink('unbekannt-'.$attempt.'@example.test');
        }

        $this->requestLink($user->email);

        Notification::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_valid_link_allows_one_reset_and_returns_to_login_with_success(): void
    {
        $user = $this->account();
        $rememberToken = $user->getRememberToken();
        $this->requestLink($user->email);
        $link = Notification::sent($user, CustomResetPasswordNotification::class)->sole()->toMail($user)->actionUrl;
        $token = basename(parse_url($link, PHP_URL_PATH));

        $this->get($link)->assertOk()->assertSee('Passwort bestätigen');

        $secondTab = Livewire::withQueryParams(['email' => $user->email])->test(ResetPassword::class, ['token' => $token]);

        Event::fake([PasswordReset::class]);

        Livewire::withQueryParams(['email' => $user->email])->test(ResetPassword::class, ['token' => $token])
            ->assertSet('email', $user->email)
            ->set('password', 'NeuesPasswort!')
            ->set('password_confirmation', 'AbweichendesPasswort!')
            ->call('resetPassword')
            ->assertHasErrors(['password_confirmation' => 'same'])
            ->set('password_confirmation', 'NeuesPasswort!')
            ->call('resetPassword')
            ->assertHasNoErrors()
            ->assertRedirect(route('login'));

        $this->assertSame('Dein Passwort wurde erfolgreich zurückgesetzt!', session('status'));
        $this->assertTrue(Hash::check('NeuesPasswort!', $user->fresh()->password));
        $this->assertNotSame($rememberToken, $user->fresh()->getRememberToken());
        Event::assertDispatched(PasswordReset::class, fn (PasswordReset $event): bool => $event->user->is($user));
        $this->assertDatabaseCount('password_reset_tokens', 0);

        $secondTab->set('password', 'AnderesPasswort!')
            ->set('password_confirmation', 'AnderesPasswort!')
            ->call('resetPassword')
            ->assertRedirect(route('password.request'));

        $this->assertTrue(Hash::check('NeuesPasswort!', $user->fresh()->password));
        Event::assertDispatchedTimes(PasswordReset::class, 1);

        $this->get($link)->assertRedirect(route('password.request'))->assertSessionHas('password-reset-link-error', self::INVALID_LINK);
    }

    public function test_a_link_that_expires_after_opening_returns_to_link_request_when_saved(): void
    {
        $user = $this->account();
        $originalHash = $user->password;
        $token = Password::createToken($user);

        $form = Livewire::withQueryParams(['email' => $user->email])->test(ResetPassword::class, ['token' => $token]);
        $this->travel(61)->minutes();

        $form->set('password', 'NeuesPasswort!')
            ->set('password_confirmation', 'NeuesPasswort!')
            ->call('resetPassword')
            ->assertRedirect(route('password.request'));

        $this->assertSame(self::INVALID_LINK, session('password-reset-link-error'));
        $this->assertSame($originalHash, $user->fresh()->password);
    }

    public function test_existing_set_password_notifications_open_the_same_recovery_form(): void
    {
        $user = $this->account();
        $link = (new SetPasswordNotification($user, Password::createToken($user)))->toMail($user)->actionUrl;

        $this->get($link)->assertOk()->assertSee('Passwort bestätigen');
    }

    private function account(string $email = 'konto@example.test'): User
    {
        return User::query()->create([
            'name' => 'Testkonto',
            'email' => $email,
            'password' => Hash::make('BisherigesPasswort!'),
        ]);
    }

    private function requestLink(string $email): void
    {
        Livewire::test(RequestPasswordResetLink::class)
            ->set('email', $email)
            ->call('sendResetLink')
            ->assertHasNoErrors()
            ->assertSee(self::NOTICE);
    }
}
