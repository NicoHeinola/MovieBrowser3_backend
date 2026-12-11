<?php

namespace App\Models\Tag\Query;

use App\Models\Query\CaseInsensitiveLike;
use App\Models\Show\Query\Filters\MetadataFilter;
use Illuminate\Database\Eloquent\Builder;
use Spatie\QueryBuilder\AllowedFilter;

trait HasTagQuery
{
    /**
     * @return array<int, string|AllowedFilter>
     */
    public static function getAllowedFilters(): array
    {
        return [
            AllowedFilter::exact('type'),
            AllowedFilter::scope('search', 'search'),
            AllowedFilter::custom('name', new MetadataFilter),
        ];
    }

    /**
     * Tags whose name contains every word of the term, ignoring case.
     *
     * @param  Builder<self>  $query
     */
    public function scopeSearch(Builder $query, string ...$terms): void
    {
        foreach (CaseInsensitiveLike::words(...$terms) as $word) {
            CaseInsensitiveLike::where($query, 'tags.name', $word);
        }
    }

    /**
     * @return array<int, string>
     */
    public static function getAllowedSorts(): array
    {
        return ['id', 'name', 'created_at', 'updated_at'];
    }
}
