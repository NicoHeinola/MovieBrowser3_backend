<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Drops the old link table between websites and website tags. `taggables` holds these links now.
     */
    public function up(): void
    {
        Schema::drop('website_website_tag');
    }

    /**
     * Creates the old link table again and fills it from `taggables`. A tag is found in `website_tags` by its name.
     */
    public function down(): void
    {
        Schema::create('website_website_tag', function (Blueprint $table): void {
            $table->foreignId('website_id')->constrained()->cascadeOnDelete();
            $table->foreignId('website_tag_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['website_id', 'website_tag_id']);
        });

        // The join on websites skips the rows of deleted websites, which the foreign key would refuse
        DB::table('website_website_tag')->insertUsing(
            ['website_id', 'website_tag_id', 'created_at', 'updated_at'],
            DB::table('taggables')
                ->join('websites', 'websites.id', '=', 'taggables.taggable_id')
                ->join('tags', 'tags.id', '=', 'taggables.tag_id')
                ->join('website_tags', function (JoinClause $join): void {
                    $join->on(DB::raw('lower(website_tags.name)'), '=', DB::raw('lower(tags.name)'));
                })
                ->where('taggables.taggable_type', 'website')
                ->select('taggables.taggable_id', 'website_tags.id', 'taggables.created_at', 'taggables.updated_at'),
        );
    }
};
