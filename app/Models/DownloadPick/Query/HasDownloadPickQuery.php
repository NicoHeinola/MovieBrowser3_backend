<?php

namespace App\Models\DownloadPick\Query;

use Illuminate\Database\Eloquent\Builder;

trait HasDownloadPickQuery
{
    /**
     * Picks whose file is not their episode's video yet.
     *
     * @param  Builder<self>  $query
     */
    public function scopeToImport(Builder $query): void
    {
        $query->whereNull('imported_at');
    }

    /**
     * Picks whose file is their episode's video.
     *
     * @param  Builder<self>  $query
     */
    public function scopeImported(Builder $query): void
    {
        $query->whereNotNull('imported_at');
    }
}
