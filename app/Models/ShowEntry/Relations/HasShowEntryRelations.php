<?php

namespace App\Models\ShowEntry\Relations;

use App\Models\Episode\Episode;
use App\Models\Show\Show;
use App\Models\ShowEntryLink\ShowEntryLink;
use App\Models\ShowEntryWatchStatus\ShowEntryWatchStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

trait HasShowEntryRelations
{
    /**
     * @return BelongsTo<Show, $this>
     */
    public function show(): BelongsTo
    {
        return $this->belongsTo(Show::class);
    }

    /**
     * Watch statuses of every user (at most one per user); constrain by user_id when loading for a specific user.
     *
     * @return HasMany<ShowEntryWatchStatus, $this>
     */
    public function watchStatuses(): HasMany
    {
        return $this->hasMany(ShowEntryWatchStatus::class);
    }

    /**
     * @return HasMany<Episode, $this>
     */
    public function episodes(): HasMany
    {
        return $this->hasMany(Episode::class)->chaperone('entry')->orderBy('sequence_number');
    }

    /**
     * @return HasMany<ShowEntryLink, $this>
     */
    public function links(): HasMany
    {
        return $this->hasMany(ShowEntryLink::class)->orderBy('sort_order');
    }
}
