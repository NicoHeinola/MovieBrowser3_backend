<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Copies the website tags into `tags`, and their websites into `taggables`. The tags get new ids, so a website's
     * tag is found again by its name, which is unique ignoring case.
     */
    public function up(): void
    {
        DB::table('tags')->insertUsing(
            ['type', 'name', 'created_at', 'updated_at'],
            DB::table('website_tags')->selectRaw("'website', name, created_at, updated_at")->orderBy('id'),
        );

        DB::table('taggables')->insertUsing(
            ['tag_id', 'taggable_type', 'taggable_id', 'created_at', 'updated_at'],
            DB::table('website_website_tag')
                ->join('website_tags', 'website_tags.id', '=', 'website_website_tag.website_tag_id')
                ->join('tags', function (JoinClause $join): void {
                    $join->on(DB::raw('lower(tags.name)'), '=', DB::raw('lower(website_tags.name)'))
                        ->where('tags.type', 'website');
                })
                ->selectRaw("tags.id, 'website', website_website_tag.website_id, website_website_tag.created_at, website_website_tag.updated_at"),
        );
    }

    /**
     * Deletes the copied website tags. Their `taggables` rows go with them through the foreign key.
     */
    public function down(): void
    {
        DB::table('tags')->where('type', 'website')->delete();
    }
};
