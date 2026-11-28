<?php

namespace App\Actions\Website;

use App\Actions\Tag\DeleteOrphanTaggablesAction;
use App\Models\Website\Website;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

class DeleteWebsiteAction
{
    use AsAction;

    public function __construct(private readonly DeleteOrphanTaggablesAction $deleteOrphanTaggablesAction) {}

    public function handle(Website $website): void
    {
        DB::transaction(function () use ($website): void {
            $website->delete();
            $this->deleteOrphanTaggablesAction->handle();
        });
    }
}
