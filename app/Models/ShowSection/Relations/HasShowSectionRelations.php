<?php

namespace App\Models\ShowSection\Relations;

use App\Models\Tag\Tag;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait HasShowSectionRelations
{
    /**
     * The show tag (category) whose shows the section lists.
     *
     * @return BelongsTo<Tag, $this>
     */
    public function tag(): BelongsTo
    {
        return $this->belongsTo(Tag::class);
    }
}
