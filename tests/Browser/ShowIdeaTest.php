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

/*
|--------------------------------------------------------------------------
| Markdown description
|--------------------------------------------------------------------------
*/

it('renders the description as markdown', function () {
    $idea = Idea::factory()->create([
        'description' => "## The plan\n\nThis is **important**.\n\n- Buy parts\n- Build it\n\n[Docs](https://laravel.com)",
    ]);

    $this->actingAs($idea->user);

    visit(route('idea.show', $idea))
        ->assertSee('The plan')
        ->assertSee('important')
        ->assertDontSee('**important**')
        ->assertDontSee('## The plan');

    $this->get(route('idea.show', $idea))
        ->assertSee('<h2>The plan</h2>', false)
        ->assertSee('<strong>important</strong>', false)
        ->assertSee('<li>Buy parts</li>', false)
        ->assertSee('<li>Build it</li>', false)
        ->assertSee('<a href="https://laravel.com">Docs</a>', false);
});

it('splits the description into paragraphs on blank lines', function () {
    $idea = Idea::factory()->create([
        'description' => "First paragraph\n\nSecond paragraph",
    ]);

    $this->actingAs($idea->user)
        ->get(route('idea.show', $idea))
        ->assertSee('<p>First paragraph</p>', false)
        ->assertSee('<p>Second paragraph</p>', false);
});

it('does not show the description block when the idea has no description', function () {
    $idea = Idea::factory()->create(['description' => null]);

    $this->actingAs($idea->user)
        ->get(route('idea.show', $idea))
        ->assertOk()
        ->assertDontSee('prose prose-invert', false);
});

it('does not render html typed in the description', function (string $description, string $forbiddenHtml) {
    $idea = Idea::factory()->create(['description' => $description]);

    $this->actingAs($idea->user)
        ->get(route('idea.show', $idea))
        ->assertOk()
        ->assertDontSee($forbiddenHtml, false);
})->with([
    'script tag' => ["<script>alert('hacked')</script>", "<script>alert('hacked')</script>"],
    'image with onerror' => ['<img src="x" onerror="alert(1)">', '<img src="x" onerror="alert(1)">'],
    'javascript link' => ['[Click me](javascript:alert(1))', 'href="javascript:alert(1)"'],
]);
