<?php

namespace App\Actions\Tag;

use App\Models\Tag\Tag;
use Lorisleiva\Actions\Concerns\AsAction;

class DeleteTagAction
{
    use AsAction;

    /**
     * Deletes the tag. The things it was on stay, and its `taggables` rows go with it through the foreign key. A show
     * tag's Home section goes too, through its foreign key.
     */
    public function handle(Tag $tag): void
    {
        $tag->delete();
    }
}
