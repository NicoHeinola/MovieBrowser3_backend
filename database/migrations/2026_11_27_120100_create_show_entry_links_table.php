<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('show_entry_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('show_entry_id')->constrained()->cascadeOnDelete();
            $table->string('url', 2048)->comment('An outside page about the entry, such as its MyAnimeList page');
            $table->unsignedInteger('sort_order');
            $table->timestamps();

            $table->index(['show_entry_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('show_entry_links');
    }
};
