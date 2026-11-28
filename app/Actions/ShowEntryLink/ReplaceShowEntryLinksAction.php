<?php

namespace App\Actions\ShowEntryLink;

use App\Actions\Tag\DeleteOrphanTaggablesAction;
use App\Dtos\ShowEntryLink\ShowEntryLinkData;
use App\Models\ShowEntry\ShowEntry;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

class ReplaceShowEntryLinksAction
{
    use AsAction;

    public function __construct(private readonly DeleteOrphanTaggablesAction $deleteOrphanTaggablesAction) {}

    /**
     * Gives the entry exactly these links, in this order. No other data depends on a link's id, so this deletes the old
     * links and creates new ones.
     *
     * @param  array<int, ShowEntryLinkData>  $links  In the order they show
     */
    public function handle(ShowEntry $showEntry, array $links): void
    {
        DB::transaction(function () use ($showEntry, $links): void {
            $showEntry->links()->delete();
            $this->deleteOrphanTaggablesAction->handle();

            foreach (array_values($links) as $sortOrder => $link) {
                $showEntry->links()->create([
                    'url' => $link->url,
                    'sort_order' => $sortOrder,
                ])->tags()->sync($link->tagIds);
            }
        });
    }
}
