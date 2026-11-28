<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One tags table for everything that has tags. Each type has its own names.
     */
    public function up(): void
    {
        Schema::create('tags', function (Blueprint $table): void {
            $table->id();
            $table->string('type')->comment('What the tag goes on, such as "website". Each type has its own names');
            $table->string('name');
            $table->timestamps();
        });

        DB::statement('create unique index tags_type_name_lower_unique on tags (type, lower(name))');
    }

    public function down(): void
    {
        Schema::dropIfExists('tags');
    }
};
