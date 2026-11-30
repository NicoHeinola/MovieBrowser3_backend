<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Points each home section at the show tag with its category's name, as `tag_id`. The unique index goes while
     * the ids change: one section can get an id that another section still holds.
     */
    public function up(): void
    {
        $this->repoint(
            'category_id',
            'tag_id',
            'tags',
            "(select tags.id from categories join tags on lower(tags.name) = lower(categories.name) and tags.type = 'show' where categories.id = show_sections.category_id)",
        );
    }

    /**
     * Points each home section back at the category with its tag's name, as `category_id`.
     */
    public function down(): void
    {
        $this->repoint(
            'tag_id',
            'category_id',
            'categories',
            '(select categories.id from tags join categories on lower(categories.name) = lower(tags.name) where tags.id = show_sections.tag_id)',
        );
    }

    /**
     * Moves a section's id column to another table under another name. The subquery finds a section's new id.
     */
    private function repoint(string $fromColumn, string $toColumn, string $toTable, string $newIdQuery): void
    {
        Schema::table('show_sections', function (Blueprint $table) use ($fromColumn): void {
            $table->dropForeign([$fromColumn]);
            $table->dropUnique([$fromColumn]);
        });

        DB::table('show_sections')->update([$fromColumn => DB::raw($newIdQuery)]);

        Schema::table('show_sections', function (Blueprint $table) use ($fromColumn, $toColumn): void {
            $table->renameColumn($fromColumn, $toColumn);
        });

        Schema::table('show_sections', function (Blueprint $table) use ($toColumn, $toTable): void {
            $table->unique($toColumn);
            $table->foreign($toColumn)->references('id')->on($toTable)->cascadeOnDelete();
        });
    }
};
