<?php

namespace App\Enums;

/**
 * AniList's anime formats. AniList may add more; an unknown one is null.
 */
enum AniListFormat: string
{
    case Tv = 'tv';
    case TvShort = 'tv_short';
    case Movie = 'movie';
    case Special = 'special';
    case Ova = 'ova';
    case Ona = 'ona';
    case Music = 'music';

    /**
     * The case of a value as AniList names it, such as `TV`. Null for a value the app doesn't know yet, or none.
     */
    public static function fromAniListValue(?string $value): ?self
    {
        return $value !== null ? self::tryFrom(strtolower($value)) : null;
    }
}
