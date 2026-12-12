<?php

namespace App\Enums;

/**
 * The fields AniList's anime can be sorted by. `Relevance` is the best match of a search first. It has no other
 * direction, and it needs a search.
 */
enum AniListSort: string
{
    case Trending = 'trending';
    case Popularity = 'popularity';
    case Score = 'score';
    case Relevance = 'relevance';

    /**
     * Every `sort` value the API accepts: each field ascending and with a leading `-` for descending, but only
     * `relevance` without one.
     *
     * @return list<string>
     */
    public static function queryValues(): array
    {
        return collect(self::cases())
            ->flatMap(fn (self $sort): array => $sort === self::Relevance ? [$sort->value] : [$sort->value, "-{$sort->value}"])
            ->values()
            ->all();
    }

    /**
     * The order as AniList's `MediaSort` names it, such as `TRENDING_DESC`.
     */
    public function getAniListValue(bool $descending): string
    {
        if ($this === self::Relevance) {
            return 'SEARCH_MATCH';
        }

        $field = strtoupper($this->value);

        return $descending ? "{$field}_DESC" : $field;
    }
}
