<?php

namespace App\Actions\ShowEntry;

use App\Actions\Episode\DeleteEpisodeVideosAction;
use App\Actions\Tag\DeleteOrphanTaggablesAction;
use App\Models\ShowEntry\ShowEntry;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

class DeleteShowEntryAction
{
    use AsAction;

    public function __construct(
        private readonly DeleteEpisodeVideosAction $deleteEpisodeVideosAction,
        private readonly DeleteOrphanTaggablesAction $deleteOrphanTaggablesAction,
    ) {}

    public function handle(ShowEntry $showEntry): void
    {
        $showEntry->loadMissing('episodes');

        DB::transaction(function () use ($showEntry): void {
            $this->deleteEpisodeVideosAction->handle($showEntry->episodes);

            $showEntry->delete();
            // The links go through a cascade, which leaves their tags in taggables
            $this->deleteOrphanTaggablesAction->handle();
        });
    }
}
