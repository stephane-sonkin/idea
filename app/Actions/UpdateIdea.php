<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Idea;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UpdateIdea
{
    /**
     * Update an idea, replacing its image when a new one is uploaded and syncing its steps.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(array $attributes, Idea $idea): void
    {
        $attributes = array_filter($attributes, fn (mixed $value): bool => $value !== null);

        $data = [
            'title' => Arr::string($attributes, 'title'),
            'description' => $attributes['description'] ?? null,
            'status' => Arr::string($attributes, 'status'),
            'links' => Arr::array($attributes, 'links', []),
        ];

        $oldImagePath = $idea->image_path;
        $image = $attributes['image'] ?? null;

        if ($image instanceof UploadedFile) {
            $data['image_path'] = $image->store('ideas', 'public');
        }

        DB::transaction(function () use ($idea, $data, $attributes): void {
            $idea->update($data);

            $idea->steps()->delete();

            $idea->steps()->createMany(
                collect(Arr::array($attributes, 'steps', []))
                    ->map(fn (mixed $step): array => [
                        'description' => data_get($step, 'description'),
                        'completed' => (bool) data_get($step, 'completed', false),
                    ])
            );
        });

        if (isset($data['image_path']) && is_string($oldImagePath)) {
            Storage::disk('public')->delete($oldImagePath);
        }
    }
}
