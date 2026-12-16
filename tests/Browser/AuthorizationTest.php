<?php

use App\Models\Idea;
use App\Models\Step;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| IdeaPolicy
|--------------------------------------------------------------------------
*/

it('lets the owner work with their own idea', function () {
    $idea = Idea::factory()->create();

    expect($idea->user->can('workWith', $idea))->toBeTrue();
});

it('does not let another user work with an idea they do not own', function () {
    $idea = Idea::factory()->create();
    $otherUser = User::factory()->create();

    expect($otherUser->can('workWith', $idea))->toBeFalse();
});

/*
|--------------------------------------------------------------------------
| Viewing ideas
|--------------------------------------------------------------------------
*/

it('only lists the ideas of the logged in user', function () {
    $user = User::factory()->create();
    Idea::factory()->for($user)->create(['title' => 'My own idea']);
    Idea::factory()->create(['title' => 'Someone else idea']);

    $this->actingAs($user);

    visit('/ideas')
        ->assertSee('My own idea')
        ->assertDontSee('Someone else idea');
});

it('forbids a user from viewing an idea they do not own', function () {
    $idea = Idea::factory()->create(['title' => 'Secret idea']);

    $this->actingAs(User::factory()->create())
        ->get(route('idea.show', $idea))
        ->assertForbidden()
        ->assertSee('This action is unauthorized.')
        ->assertDontSee('Secret idea');
});

it('shows a not found page for an idea that does not exist', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('idea.show', 99999))
        ->assertNotFound()
        ->assertSee('Not Found');
});

it('sends a guest to the login page when viewing an idea', function () {
    $idea = Idea::factory()->create(['title' => 'Secret idea']);

    $this->followingRedirects()
        ->get(route('idea.show', $idea))
        ->assertOk()
        ->assertSee('Glad to have you back.')
        ->assertDontSee('Secret idea');
});

/*
|--------------------------------------------------------------------------
| Creating ideas
|--------------------------------------------------------------------------
*/

it('sends a guest to the login page when creating an idea', function () {
    $this->followingRedirects()
        ->post(route('idea.store'), [
            'title' => 'Sneaky idea',
            'status' => 'pending',
        ])
        ->assertOk()
        ->assertSee('Glad to have you back.');

    expect(Idea::count())->toBe(0);
});

/*
|--------------------------------------------------------------------------
| Deleting ideas
|--------------------------------------------------------------------------
*/

it('forbids a user from deleting an idea they do not own', function () {
    $idea = Idea::factory()->create();

    $this->actingAs(User::factory()->create())
        ->delete(route('idea.destroy', $idea))
        ->assertForbidden()
        ->assertSee('This action is unauthorized.');

    expect(Idea::find($idea->id))->not->toBeNull();
});

it('shows a not found page when deleting an idea that does not exist', function () {
    $idea = Idea::factory()->create();

    $this->actingAs($idea->user)
        ->delete(route('idea.destroy', 99999))
        ->assertNotFound()
        ->assertSee('Not Found');

    expect(Idea::count())->toBe(1);
});

it('sends a guest to the login page when deleting an idea', function () {
    $idea = Idea::factory()->create();

    $this->followingRedirects()
        ->delete(route('idea.destroy', $idea))
        ->assertOk()
        ->assertSee('Glad to have you back.');

    expect(Idea::find($idea->id))->not->toBeNull();
});

/*
|--------------------------------------------------------------------------
| Completing steps
|--------------------------------------------------------------------------
*/

it('forbids a user from completing a step of an idea they do not own', function () {
    $step = Step::factory()->create(['completed' => false]);

    $this->actingAs(User::factory()->create())
        ->patch(route('step.update', $step))
        ->assertForbidden()
        ->assertSee('This action is unauthorized.');

    expect($step->fresh()->completed)->toBeFalsy();
})->skip('StepController@update does not authorize the step yet.');

it('sends a guest to the login page when completing a step', function () {
    $step = Step::factory()->create(['completed' => false]);

    $this->followingRedirects()
        ->patch(route('step.update', $step))
        ->assertOk()
        ->assertSee('Glad to have you back.');

    expect($step->fresh()->completed)->toBeFalsy();
});
