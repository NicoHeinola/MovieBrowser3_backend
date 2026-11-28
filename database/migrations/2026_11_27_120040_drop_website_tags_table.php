<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Drops the old website tags table. `tags` holds these tags now, with the type `website`.
     */
    public function up(): void
    {
        Schema::drop('website_tags');
    }

    /**
     * Creates the old website tags table again and fills it from the website tags in `tags`.
     */
    public function down(): void
    {
        Schema::create('website_tags', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        DB::statement('create unique index website_tags_name_lower_unique on website_tags (lower(name))');

        DB::table('website_tags')->insertUsing(
            ['name', 'created_at', 'updated_at'],
            DB::table('tags')->where('type', 'website')->select('name', 'created_at', 'updated_at')->orderBy('id'),
        );
    }
};
