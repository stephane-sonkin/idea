<?php

use App\Models\User;

it('creates an idea with one link', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    visit('/ideas')
        ->click("What's the idea?")
        ->fill('title', 'Learn Laravel')
        ->fill('@new-link', 'https://laracasts.com')
        ->click('@submit-new-link-button')
        ->press('Create')
        ->assertPathIs('/ideas');

    expect($user->ideas()->first())
        ->title->toBe('Learn Laravel')
        ->links->getArrayCopy()->toBe(['https://laracasts.com']);
});

it('creates an idea with many links', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    visit('/ideas')
        ->click("What's the idea?")
        ->fill('title', 'Learn Laravel')
        ->fill('@new-link', 'https://laracasts.com')
        ->click('@submit-new-link-button')
        ->fill('@new-link', 'https://laravel.com')
        ->click('@submit-new-link-button')
        ->press('Create')
        ->assertPathIs('/ideas');

    expect($user->ideas()->first()->links->getArrayCopy())
        ->toBe(['https://laracasts.com', 'https://laravel.com']);
});

it('creates an idea without links', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    visit('/ideas')
        ->click("What's the idea?")
        ->fill('title', 'Learn Laravel')
        ->press('Create')
        ->assertPathIs('/ideas');

    expect($user->ideas()->first()->links->getArrayCopy())->toBe([]);
});
