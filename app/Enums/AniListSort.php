<?php

namespace App\Enums;

/**
 * The fields AniList's anime can be sorted by.
 */
enum AniListSort: string
{
    case Trending = 'trending';
    case Popularity = 'popularity';
    case Score = 'score';

    /**
     * Every `sort` value the API accepts: each field ascending and with a leading `-` for descending.
     *
     * @return list<string>
     */
    public static function queryValues(): array
    {
        return collect(self::cases())
            ->flatMap(fn (self $sort): array => [$sort->value, "-{$sort->value}"])
            ->values()
            ->all();
    }

    /**
     * The order as AniList's `MediaSort` names it, such as `TRENDING_DESC`.
     */
    public function getAniListValue(bool $descending): string
    {
        $field = strtoupper($this->value);

        return $descending ? "{$field}_DESC" : $field;
    }
}
