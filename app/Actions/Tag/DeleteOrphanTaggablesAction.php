<?php

namespace App\Actions\Tag;

use App\Models\Taggable\Taggable;
use Lorisleiva\Actions\Concerns\AsAction;

class DeleteOrphanTaggablesAction
{
    use AsAction;

    /**
     * Deletes the `taggables` rows whose tagged thing is gone. A morph pivot has no foreign key to the tagged table, so
     * the database keeps these rows when the thing is deleted, also through a cascade. Run this after such a delete.
     */
    public function handle(): void
    {
        Taggable::query()->whereDoesntHaveMorph('taggable', '*')->delete();
    }
}
