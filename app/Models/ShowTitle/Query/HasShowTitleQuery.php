<?php

namespace App\Models\ShowTitle\Query;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Expression;
use Spatie\QueryBuilder\AllowedFilter;

trait HasShowTitleQuery
{
    /**
     * Titles that are one of the given titles, ignoring case.
     *
     * @param  list<string>  $titles
     */
    public function scopeTitleIgnoringCaseIn(Builder $query, array $titles): void
    {
        $query->whereIn(new Expression('lower(title)'), array_map(fn (string $title): string => mb_strtolower($title), $titles));
    }

    /**
     * @return array<int, string|AllowedFilter>
     */
    public static function getAllowedFilters(): array
    {
        return [
            'title',
            AllowedFilter::exact('show_id'),
            AllowedFilter::exact('is_primary'),
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function getAllowedSorts(): array
    {
        return [
            'id',
            'title',
            'is_primary',
            'created_at',
            'updated_at',
        ];
    }
}
