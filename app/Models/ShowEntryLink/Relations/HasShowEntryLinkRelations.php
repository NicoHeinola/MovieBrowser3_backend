<?php

namespace App\Models\ShowEntryLink\Relations;

use App\Models\ShowEntry\ShowEntry;
use App\Models\Tag\Concerns\HasTags;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A link has at most one tag, such as "Trailer". The entry requests check it.
 *
 * @mixin Model
 */
trait HasShowEntryLinkRelations
{
    use HasTags;

    /**
     * @return BelongsTo<ShowEntry, $this>
     */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(ShowEntry::class, 'show_entry_id');
    }
}
