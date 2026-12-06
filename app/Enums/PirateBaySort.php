<?php

namespace App\Enums;

/**
 * The fields a Pirate Bay search can be sorted by. The site can't sort, so the app sorts the results it gets.
 */
enum PirateBaySort: string
{
    case Date = 'date';
    case Size = 'size';
    case Seeders = 'seeders';
    case Leechers = 'leechers';

    /**
     * Every `sort` value the API accepts: each field ascending, and with a leading `-` for descending.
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
}
