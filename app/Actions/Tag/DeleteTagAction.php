<?php

namespace App\Actions\Tag;

use App\Models\Tag\Tag;
use Lorisleiva\Actions\Concerns\AsAction;

class DeleteTagAction
{
    use AsAction;

    /**
     * Deletes the tag. The things it was on stay, and its `taggables` rows go with it through the foreign key.
     */
    public function handle(Tag $tag): void
    {
        $tag->delete();
    }
}
