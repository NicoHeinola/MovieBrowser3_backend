<?php

namespace Database\Seeders;

use App\Enums\TagType;
use App\Models\Tag\Tag;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Creates the categories (show tags) that aren't there yet, by name.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Action', 'icon' => 'mdi-lightning-bolt'],
            ['name' => 'Adventure', 'icon' => 'mdi-map'],
            ['name' => 'Comedy', 'icon' => 'mdi-emoticon-happy'],
            ['name' => 'Crime', 'icon' => 'mdi-police-badge'],
            ['name' => 'Drama', 'icon' => 'mdi-drama-masks'],
            ['name' => 'Fantasy', 'icon' => 'mdi-wizard-hat'],
            ['name' => 'Historical', 'icon' => 'mdi-timeline-clock'],
            ['name' => 'Horror', 'icon' => 'mdi-ghost'],
            ['name' => 'Mystery', 'icon' => 'mdi-magnify'],
            ['name' => 'Romance', 'icon' => 'mdi-heart'],
            ['name' => 'Science Fiction', 'icon' => 'mdi-rocket-launch'],
            ['name' => 'Slice of Life', 'icon' => 'mdi-coffee'],
            ['name' => 'Sports', 'icon' => 'mdi-volleyball'],
            ['name' => 'Supernatural', 'icon' => 'mdi-auto-fix'],
            ['name' => 'Thriller', 'icon' => 'mdi-flashlight'],
        ];

        foreach ($categories as $category) {
            Tag::query()->firstOrCreate(
                ['type' => TagType::Show, 'name' => $category['name']],
                ['icon' => $category['icon']],
            );
        }
    }
}
