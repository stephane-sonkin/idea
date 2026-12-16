<?php

use App\Models\Idea;

it('shows a single idea', function () {
    $idea = Idea::factory()->create([
        'title' => 'Build a rocket',
        'links' => ['https://example.com/rocket'],
    ]);

    $this->actingAs($idea->user);

    visit(route('idea.show', $idea))
        ->assertSee('Build a rocket')
        ->assertSee($idea->description)
        ->assertSee('https://example.com/rocket')
        ->assertSee('Back to Ideas');
});

it('deletes an idea', function () {
    $idea = Idea::factory()->create();

    $this->actingAs($idea->user);

    visit(route('idea.show', $idea))
        ->press('@delete-idea-button')
        ->assertPathIs('/ideas');

    expect(Idea::find($idea->id))->toBeNull();
});
