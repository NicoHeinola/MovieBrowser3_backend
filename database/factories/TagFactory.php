<?php

namespace Database\Factories;

use App\Enums\TagType;
use App\Models\Tag\Tag;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tag>
 */
class TagFactory extends Factory
{
    protected $model = Tag::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => TagType::Website,
            'name' => fake()->unique()->words(2, true),
        ];
    }

    public function website(): static
    {
        return $this->state(['type' => TagType::Website]);
    }

    public function showEntryLink(): static
    {
        return $this->state(['type' => TagType::ShowEntryLink]);
    }

    public function show(): static
    {
        return $this->state(['type' => TagType::Show]);
    }
}
