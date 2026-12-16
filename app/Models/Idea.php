<?php

declare(strict_types=1);

namespace App\Models;

use App\IdeaStatus;
use Database\Factories\IdeaFactory;
use Illuminate\Database\Eloquent\Casts\AsArrayObject;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Idea extends Model
{
    /** @use HasFactory<IdeaFactory> */
    use HasFactory;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => IdeaStatus::PENDING,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'links' => AsArrayObject::class,
            'status' => IdeaStatus::class,
        ];
    }

    /**
     * Count the given user's ideas per status, plus an "all" total.
     *
     * @return Collection<string, int>
     */
    public static function statusCounts(User $user): Collection
    {
        $counts = $user->ideas()
            ->selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->map(fn (mixed $count): int => is_numeric($count) ? (int) $count : 0);

        $statusCounts = collect(IdeaStatus::cases())
            ->mapWithKeys(fn (IdeaStatus $status): array => [
                $status->value => $counts->get($status->value, 0),
            ]);

        return $statusCounts->put('all', array_sum($statusCounts->all()));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Step, $this>
     */
    public function steps(): HasMany
    {
        return $this->hasMany(Step::class);
    }

    /**
     * The description converted from markdown to safe HTML.
     *
     * @return Attribute<string, never>
     */
    public function formattedDescription(): Attribute
    {
        return Attribute::get(fn (): string => str($this->description)->markdown([
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ])->toString());
    }
}
