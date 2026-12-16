<?php

use App\Models\User;
use App\Notifications\EmailChanged;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();

    $this->user = User::factory()->create([
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'password' => 'old-password',
    ]);
});

/*
|--------------------------------------------------------------------------
| Successful updates
|--------------------------------------------------------------------------
*/

it('shows the profile form filled with the current account details', function () {
    $this->actingAs($this->user);

    visit('/ideas')
        ->click('Edit Profile')
        ->assertPathIs('/profile/edit')
        ->assertValue('[name="name"]', 'John Doe')
        ->assertValue('[name="email"]', 'john@example.com');
});

it('updates the name without sending a notification nor changing the password', function () {
    $this->actingAs($this->user);

    visit('/profile/edit')
        ->fill('name', 'Jane Doe')
        ->press('Update Account')
        ->assertPathIs('/profile/edit')
        ->assertSee('Profile updated');

    $user = $this->user->fresh();

    expect($user)
        ->name->toBe('Jane Doe')
        ->email->toBe('john@example.com')
        ->and(Hash::check('old-password', $user->password))->toBeTrue();

    Notification::assertNothingSent();
});

it('updates the email and notifies the old email address', function () {
    $this->actingAs($this->user);

    visit('/profile/edit')
        ->fill('email', 'jane@example.com')
        ->press('Update Account')
        ->assertPathIs('/profile/edit')
        ->assertSee('Profile updated');

    expect($this->user->fresh()->email)->toBe('jane@example.com');

    Notification::assertSentOnDemandTimes(EmailChanged::class, 1);

    Notification::assertSentOnDemand(
        EmailChanged::class,
        function (EmailChanged $notification, array $channels, AnonymousNotifiable $notifiable): bool {
            $mail = $notification->toMail($notifiable);

            return $notifiable->routes['mail'] === 'john@example.com'
                && $mail->subject === 'Your email address was changed'
                && str_contains($mail->introLines[0], 'from john@example.com to jane@example.com');
        },
    );
});

it('updates the password', function () {
    $this->actingAs($this->user);

    visit('/profile/edit')
        ->fill('password', 'new-password')
        ->press('Update Account')
        ->assertPathIs('/profile/edit')
        ->assertSee('Profile updated');

    $password = $this->user->fresh()->password;

    expect(Hash::check('new-password', $password))->toBeTrue()
        ->and(Hash::check('old-password', $password))->toBeFalse();

    Notification::assertNothingSent();
});

/*
|--------------------------------------------------------------------------
| Invalid data
|--------------------------------------------------------------------------
*/

it('rejects invalid profile data', function (array $fields, string $message) {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->actingAs($this->user);

    $page = visit('/profile/edit');

    foreach ($fields as $field => $value) {
        $page->fill($field, $value);
    }

    $page->press('Update Account')
        ->assertPathIs('/profile/edit')
        ->assertSee($message);

    $user = $this->user->fresh();

    expect($user)
        ->name->toBe('John Doe')
        ->email->toBe('john@example.com')
        ->and(Hash::check('old-password', $user->password))->toBeTrue();

    Notification::assertNothingSent();
})->with([
    'missing name' => [['name' => ''], 'The name field is required.'],
    'name too long' => [['name' => str_repeat('a', 256)], 'The name field must not be greater than 255 characters.'],
    'missing email' => [['email' => ''], 'The email field is required.'],
    'email taken by another user' => [['email' => 'taken@example.com'], 'The email has already been taken.'],
    'password too short' => [['password' => 'short'], 'The password field must be at least 8 characters.'],
]);

/**
 * The browser blocks these values itself (type="email"), so the request is sent
 * directly to make sure the server refuses them too. An email over 255 characters
 * also breaks the email format rules, so the page shows the format message first.
 */
it('rejects an email the browser would block', function (string $email, string $message) {
    $data = ['name' => 'Jane Doe', 'email' => $email];

    $this->actingAs($this->user)
        ->from('/profile/edit')
        ->followingRedirects()
        ->patch(route('profile.update'), $data)
        ->assertSee('The email field must be a valid email address.');

    $this->from('/profile/edit')
        ->patch(route('profile.update'), $data)
        ->assertRedirect('/profile/edit')
        ->assertSessionHasErrors(['email' => $message]);

    expect($this->user->fresh())
        ->name->toBe('John Doe')
        ->email->toBe('john@example.com');

    Notification::assertNothingSent();
})->with([
    'invalid format' => ['not-an-email', 'The email field must be a valid email address.'],
    'email too long' => [
        str_repeat('a', 64).'@'.str_repeat('b', 63).'.'.str_repeat('c', 63).'.'.str_repeat('d', 60).'.com',
        'The email field must not be greater than 255 characters.',
    ],
]);

/*
|--------------------------------------------------------------------------
| Guests
|--------------------------------------------------------------------------
*/

it('redirects a guest to the login page', function () {
    visit('/profile/edit')->assertPathIs('/login');
});

it('does not let a guest update a profile', function () {
    $this->patch(route('profile.update'), [
        'name' => 'Hacker',
        'email' => 'hacker@example.com',
    ])->assertRedirect('/login');

    expect($this->user->fresh())
        ->name->toBe('John Doe')
        ->email->toBe('john@example.com');

    Notification::assertNothingSent();
});
