<?php

namespace App\Enums;

/**
 * Whether an anime airs on AniList: finished, airing, announced, cancelled or on a break.
 */
enum AniListStatus: string
{
    case Finished = 'finished';
    case Releasing = 'releasing';
    case NotYetReleased = 'not_yet_released';
    case Cancelled = 'cancelled';
    case Hiatus = 'hiatus';

    /**
     * The case of a value as AniList names it, such as `FINISHED`. Null for a value the app doesn't know yet, or none.
     */
    public static function fromAniListValue(?string $value): ?self
    {
        return $value !== null ? self::tryFrom(strtolower($value)) : null;
    }
}
