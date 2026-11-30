<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives tags an optional icon, shown next to their name.
     */
    public function up(): void
    {
        Schema::table('tags', function (Blueprint $table): void {
            $table->string('icon')->nullable()->comment('An optional mdi icon name, such as "mdi-rocket"');
        });
    }

    public function down(): void
    {
        Schema::table('tags', function (Blueprint $table): void {
            $table->dropColumn('icon');
        });
    }
};
