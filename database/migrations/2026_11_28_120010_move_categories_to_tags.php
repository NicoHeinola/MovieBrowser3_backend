<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Copies the categories into `tags`, and their shows into `taggables`. The tags get new ids, so a show's category
     * is found again by its name, which is unique per type ignoring case.
     */
    public function up(): void
    {
        DB::table('tags')->insertUsing(
            ['type', 'name', 'icon', 'created_at', 'updated_at'],
            DB::table('categories')->selectRaw("'show', name, icon, created_at, updated_at")->orderBy('id'),
        );

        DB::table('taggables')->insertUsing(
            ['tag_id', 'taggable_type', 'taggable_id', 'created_at', 'updated_at'],
            DB::table('category_show')
                ->join('categories', 'categories.id', '=', 'category_show.category_id')
                ->join('tags', function (JoinClause $join): void {
                    $join->on(DB::raw('lower(tags.name)'), '=', DB::raw('lower(categories.name)'))
                        ->where('tags.type', 'show');
                })
                ->selectRaw("tags.id, 'show', category_show.show_id, category_show.created_at, category_show.updated_at"),
        );
    }

    /**
     * Deletes the copied category tags. Their `taggables` rows go with them through the foreign key.
     */
    public function down(): void
    {
        DB::table('tags')->where('type', 'show')->delete();
    }
};
