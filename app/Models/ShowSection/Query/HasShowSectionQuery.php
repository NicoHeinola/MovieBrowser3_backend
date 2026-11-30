<?php

namespace App\Models\ShowSection\Query;

use App\Models\Show\Query\Filters\MetadataFilter;
use Spatie\QueryBuilder\AllowedFilter;

trait HasShowSectionQuery
{
    /**
     * @return array<int, string|AllowedFilter>
     */
    public static function getAllowedFilters(): array
    {
        return [
            AllowedFilter::custom('tag_id', new MetadataFilter),
            AllowedFilter::custom('description', new MetadataFilter),
            AllowedFilter::custom('sort_order', new MetadataFilter),
            AllowedFilter::custom('tag.name', new MetadataFilter),
        ];
    }

    /**
     * @return list<string>
     */
    public static function getAllowedSorts(): array
    {
        return ['id', 'tag_id', 'sort_order', 'created_at', 'updated_at'];
    }
}
