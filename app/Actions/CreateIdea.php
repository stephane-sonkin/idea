<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class CreateIdea
{
    /**
     * Create an idea, with its optional image and steps, for the given user.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(array $attributes, User $user): void
    {
        $attributes = array_filter($attributes, fn (mixed $value): bool => $value !== null);

        $data = [
            'title' => Arr::string($attributes, 'title'),
            'description' => $attributes['description'] ?? null,
            'status' => Arr::string($attributes, 'status'),
            'links' => Arr::array($attributes, 'links', []),
        ];

        $image = $attributes['image'] ?? null;

        if ($image instanceof UploadedFile) {
            $data['image_path'] = $image->store('ideas', 'public');
        }

        DB::transaction(function () use ($user, $data, $attributes): void {
            $idea = $user->ideas()->create($data);

            $idea->steps()->createMany(
                collect(Arr::array($attributes, 'steps', []))
                    ->map(fn (mixed $step): array => ['description' => data_get($step, 'description')])
            );
        });
    }
}
