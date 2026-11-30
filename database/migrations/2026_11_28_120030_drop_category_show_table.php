<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Drops the old link table between shows and categories. `taggables` holds these links now.
     */
    public function up(): void
    {
        Schema::drop('category_show');
    }

    /**
     * Creates the old link table again and fills it from `taggables`. A tag is found in `categories` by its name.
     */
    public function down(): void
    {
        Schema::create('category_show', function (Blueprint $table): void {
            $table->foreignId('show_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['show_id', 'category_id']);
        });

        // The join on shows skips the rows of deleted shows, which the foreign key would refuse
        DB::table('category_show')->insertUsing(
            ['show_id', 'category_id', 'created_at', 'updated_at'],
            DB::table('taggables')
                ->join('shows', 'shows.id', '=', 'taggables.taggable_id')
                ->join('tags', 'tags.id', '=', 'taggables.tag_id')
                ->join('categories', function (JoinClause $join): void {
                    $join->on(DB::raw('lower(categories.name)'), '=', DB::raw('lower(tags.name)'));
                })
                ->where('taggables.taggable_type', 'show')
                ->where('tags.type', 'show')
                ->select('taggables.taggable_id', 'categories.id', 'taggables.created_at', 'taggables.updated_at'),
        );
    }
};
