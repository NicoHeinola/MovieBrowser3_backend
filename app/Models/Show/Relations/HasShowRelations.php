<?php

namespace App\Models\Show\Relations;

use App\Models\Download\Download;
use App\Models\Episode\Episode;
use App\Models\ShowEntry\ShowEntry;
use App\Models\ShowLink\ShowLink;
use App\Models\ShowTitle\ShowTitle;
use App\Models\ShowWatchProgress\ShowWatchProgress;
use App\Models\Tag\Concerns\HasTags;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

trait HasShowRelations
{
    use HasTags;

    /**
     * @return HasMany<ShowTitle, $this>
     */
    public function titles(): HasMany
    {
        return $this->hasMany(ShowTitle::class)->orderByDesc('is_primary')->orderBy('id');
    }

    /**
     * @return HasMany<ShowEntry, $this>
     */
    public function entries(): HasMany
    {
        return $this->hasMany(ShowEntry::class)->chaperone('show')->orderBy('sort_order');
    }

    /**
     * Episodes across all entries; used for counting, so it carries no ordering.
     *
     * @return HasManyThrough<Episode, ShowEntry, $this>
     */
    public function episodes(): HasManyThrough
    {
        return $this->hasManyThrough(Episode::class, ShowEntry::class);
    }

    /**
     * Watch progress of every user (at most one per user); constrain by user_id when loading for a specific user.
     *
     * @return HasMany<ShowWatchProgress, $this>
     */
    public function watchProgress(): HasMany
    {
        return $this->hasMany(ShowWatchProgress::class);
    }

    /**
     * Links where this show is the source (i.e. outgoing links)
     *
     * @return HasMany<ShowLink, $this>
     */
    public function outgoingLinks(): HasMany
    {
        return $this->hasMany(ShowLink::class, 'source_show_id');
    }

    /**
     * Links where this show is the target (i.e. incoming links)
     *
     * @return HasMany<ShowLink, $this>
     */
    public function incomingLinks(): HasMany
    {
        return $this->hasMany(ShowLink::class, 'target_show_id');
    }

    /**
     * @return HasMany<Download, $this>
     */
    public function downloads(): HasMany
    {
        return $this->hasMany(Download::class);
    }
}
