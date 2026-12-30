<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Alerts;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AccountTest extends TestCase
{
    public function test_a_new_collector_can_register_and_starts_with_an_empty_vault(): void
    {
        $this->post('/register', ['name' => 'Nadia', 'email' => 'nadia@example.com', 'password' => 'secret-123', 'password_confirmation' => 'secret-123'])
            ->assertRedirect('/vault');

        $this->assertAuthenticated();
        $this->get('/vault')->assertOk()->assertSee('Your vault is empty');
    }

    public function test_registering_needs_a_free_email_and_a_matching_password(): void
    {
        $this->post('/register', ['name' => 'X', 'email' => 'alex@pokevault.test', 'password' => 'secret-123', 'password_confirmation' => 'other'])
            ->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    public function test_sign_in_and_sign_out(): void
    {
        $this->post('/login', ['email' => 'alex@pokevault.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => 'alex@pokevault.test', 'password' => 'password'])->assertRedirect('/vault');
        $this->assertAuthenticated();

        $this->post('/logout');
        $this->assertGuest();
    }

    public function test_a_forgotten_password_can_be_reset(): void
    {
        Notification::fake();
        $alex = $this->user('alex');

        $this->post('/password/email', ['email' => $alex->email])->assertSessionHasNoErrors();
        Notification::assertSentTo($alex, ResetPassword::class);

        $this->post('/password/reset', [
            'token' => Password::createToken($alex), 'email' => $alex->email,
            'password' => 'brand-new-1', 'password_confirmation' => 'brand-new-1',
        ])->assertRedirect('/vault');
        $this->assertTrue(Hash::check('brand-new-1', $alex->fresh()->password));
    }

    public function test_profile_changes_are_saved(): void
    {
        $alex = $this->user('alex');

        $this->actingAs($alex)->put('/account', ['name' => 'Alex T.', 'email' => 'alex@pokevault.test', 'bio' => 'Slabs only', 'avatar' => User::AVATARS[2]])
            ->assertRedirect('/account')->assertSessionHasNoErrors();
        $this->assertSame(['Alex T.', 'Slabs only'], [$alex->fresh()->name, $alex->fresh()->bio]);

        $this->put('/account', ['name' => 'A', 'email' => 'mara@pokevault.test', 'avatar' => '../../secret'])->assertSessionHasErrors(['email', 'avatar']);
    }

    public function test_changing_the_password_needs_the_current_one(): void
    {
        $alex = $this->user('alex');
        $new = ['password' => 'brand-new-1', 'password_confirmation' => 'brand-new-1'];

        $this->actingAs($alex)->put('/account/password', ['current_password' => 'nope'] + $new)->assertSessionHasErrorsIn('password', 'current_password');
        $this->put('/account/password', ['current_password' => 'password'] + $new)->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('brand-new-1', $alex->fresh()->password));
    }

    public function test_opening_a_notification_marks_it_as_read(): void
    {
        $mara = $this->user('mara');
        Alerts::send($mara, 'trade', 'Test', 'Body', '/marketplace?tab=offers');
        $note = $mara->notifications()->first();

        $this->actingAs($this->user('ken'))->get('/notifications/'.$note->id)->assertNotFound();
        $this->actingAs($mara)->get('/notifications/'.$note->id)->assertRedirect('/marketplace?tab=offers');
        $this->assertSame(0, $mara->unreadNotifications()->count());
    }

    public function test_mark_all_as_read(): void
    {
        $alex = $this->user('alex');
        $this->assertGreaterThan(0, $alex->unreadNotifications()->count());

        $this->actingAs($alex)->post('/notifications/read');
        $this->assertSame(0, $alex->unreadNotifications()->count());
    }
}
