<?php

namespace App\Enums;

/**
 * How AniList relates one anime to another, such as a sequel.
 */
enum AniListRelationType: string
{
    case Adaptation = 'adaptation';
    case Prequel = 'prequel';
    case Sequel = 'sequel';
    case Parent = 'parent';
    case SideStory = 'side_story';
    case Character = 'character';
    case Summary = 'summary';
    case Alternative = 'alternative';
    case SpinOff = 'spin_off';
    case Other = 'other';
    case Source = 'source';
    case Compilation = 'compilation';
    case Contains = 'contains';

    /**
     * The case of a value as AniList names it, such as `SEQUEL`. Null for a value the app doesn't know yet, or none.
     */
    public static function fromAniListValue(?string $value): ?self
    {
        return $value !== null ? self::tryFrom(strtolower($value)) : null;
    }
}
