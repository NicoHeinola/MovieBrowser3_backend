<?php

namespace Database\Factories;

use App\Models\ShowEntry\ShowEntry;
use App\Models\ShowEntryLink\ShowEntryLink;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShowEntryLink>
 */
class ShowEntryLinkFactory extends Factory
{
    protected $model = ShowEntryLink::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'show_entry_id' => ShowEntry::factory(),
            'url' => 'https://myanimelist.net/anime/'.fake()->unique()->numberBetween(1, 100000),
            'sort_order' => fake()->unique()->numberBetween(0, 100000),
        ];
    }
}
