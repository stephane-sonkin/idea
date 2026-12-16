<?php

use App\Models\User;

it('logs in a user', function () {
    $user = User::factory()->create(['password' => 'password123!@#']);

    visit('/login')
        ->fill('email', $user->email)
        ->fill('password', 'password123!@#')
        ->press('@login-button')
        ->assertPathIs('/ideas');

    $this->assertAuthenticated();
});

it('logs out user', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    visit('/')->press('Log out');

    $this->assertGuest();
});
