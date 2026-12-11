<?php

namespace App\Enums;

/**
 * AniList's anime seasons. Each one is three months, starting with winter in January.
 */
enum AniListSeason: string
{
    case Winter = 'winter';
    case Spring = 'spring';
    case Summer = 'summer';
    case Fall = 'fall';

    /**
     * The season as AniList's `MediaSeason` names it, such as `WINTER`.
     */
    public function getAniListValue(): string
    {
        return strtoupper($this->value);
    }
}
