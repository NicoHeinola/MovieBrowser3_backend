<?php

namespace App\Models\DownloadPick\Relations;

use App\Models\Download\Download;
use App\Models\Episode\Episode;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait HasDownloadPickRelations
{
    /**
     * @return BelongsTo<Download, $this>
     */
    public function download(): BelongsTo
    {
        return $this->belongsTo(Download::class);
    }

    /**
     * @return BelongsTo<Episode, $this>
     */
    public function episode(): BelongsTo
    {
        return $this->belongsTo(Episode::class);
    }
}
