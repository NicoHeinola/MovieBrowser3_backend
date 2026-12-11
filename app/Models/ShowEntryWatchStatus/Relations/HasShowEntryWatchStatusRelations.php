<?php

namespace App\Models\ShowEntryWatchStatus\Relations;

use App\Models\ShowEntry\ShowEntry;
use App\Models\User\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait HasShowEntryWatchStatusRelations
{
    /**
     * @return BelongsTo<ShowEntry, $this>
     */
    public function showEntry(): BelongsTo
    {
        return $this->belongsTo(ShowEntry::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
