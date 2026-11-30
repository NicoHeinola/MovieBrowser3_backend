<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Drops the old categories table. `tags` holds these categories now, with the type `show`.
     */
    public function up(): void
    {
        Schema::drop('categories');
    }

    /**
     * Creates the old categories table again and fills it from the category tags. Each category gets the slug of its
     * name as its value, with the tag id added when another category has that slug already.
     */
    public function down(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->comment('Used for displaying categories in the frontend')->unique();
            $table->string('value')->comment('Used for identifying categories in the backend')->unique();
            $table->string('icon')->nullable()->comment('Used for displaying an optional icon in the frontend');
            $table->timestamps();
        });

        $values = [];

        foreach (DB::table('tags')->where('type', 'show')->orderBy('id')->get() as $tag) {
            $value = Str::slug($tag->name);
            $value = $value === '' || in_array($value, $values, true) ? "{$value}-{$tag->id}" : $value;
            $values[] = $value;

            DB::table('categories')->insert([
                'name' => $tag->name,
                'value' => $value,
                'icon' => $tag->icon,
                'created_at' => $tag->created_at,
                'updated_at' => $tag->updated_at,
            ]);
        }
    }
};
