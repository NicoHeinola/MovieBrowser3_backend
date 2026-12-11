<?php

namespace App\Enums;

/**
 * Cinemeta's catalogs of movies and series. `Year` needs a year as its genre.
 */
enum CinemetaCatalog: string
{
    case Top = 'top';
    case Year = 'year';
    case ImdbRating = 'imdb_rating';

    /**
     * The catalog's id in Cinemeta's addresses.
     */
    public function getCatalogId(): string
    {
        return match ($this) {
            self::Top => 'top',
            self::Year => 'year',
            self::ImdbRating => 'imdbRating',
        };
    }
}
