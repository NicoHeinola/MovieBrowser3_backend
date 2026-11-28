<?php

namespace App\Models\ShowEntryLink;

use App\Models\ShowEntryLink\Relations\HasShowEntryLinkRelations;
use Database\Factories\ShowEntryLinkFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['show_entry_id', 'url', 'sort_order'])]
class ShowEntryLink extends Model
{
    /** @use HasFactory<ShowEntryLinkFactory> */
    use HasFactory;

    use HasShowEntryLinkRelations;

    protected static function newFactory(): ShowEntryLinkFactory
    {
        return ShowEntryLinkFactory::new();
    }
}
