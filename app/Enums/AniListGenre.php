<?php

namespace App\Enums;

/**
 * AniList's anime genres, as AniList names them. AniList's adult genre is left out: the discover page never lists
 * adult anime.
 */
enum AniListGenre: string
{
    case Action = 'Action';
    case Adventure = 'Adventure';
    case Comedy = 'Comedy';
    case Drama = 'Drama';
    case Ecchi = 'Ecchi';
    case Fantasy = 'Fantasy';
    case Horror = 'Horror';
    case MahouShoujo = 'Mahou Shoujo';
    case Mecha = 'Mecha';
    case Music = 'Music';
    case Mystery = 'Mystery';
    case Psychological = 'Psychological';
    case Romance = 'Romance';
    case SciFi = 'Sci-Fi';
    case SliceOfLife = 'Slice of Life';
    case Sports = 'Sports';
    case Supernatural = 'Supernatural';
    case Thriller = 'Thriller';
}
