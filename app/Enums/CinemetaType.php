<?php

namespace App\Enums;

/**
 * The two kinds of title Cinemeta describes. Each kind has its own address, and an IMDb link doesn't say which it is.
 */
enum CinemetaType: string
{
    case Series = 'series';
    case Movie = 'movie';
}
