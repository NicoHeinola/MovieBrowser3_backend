<?php

namespace App\Enums;

/**
 * Cinemeta's genres of movies and series, as Cinemeta names them. The last three are for series only: a movie
 * catalog of one of them is empty.
 */
enum CinemetaGenre: string
{
    case Action = 'Action';
    case Adventure = 'Adventure';
    case Animation = 'Animation';
    case Biography = 'Biography';
    case Comedy = 'Comedy';
    case Crime = 'Crime';
    case Documentary = 'Documentary';
    case Drama = 'Drama';
    case Family = 'Family';
    case Fantasy = 'Fantasy';
    case History = 'History';
    case Horror = 'Horror';
    case Mystery = 'Mystery';
    case Romance = 'Romance';
    case SciFi = 'Sci-Fi';
    case Sport = 'Sport';
    case Thriller = 'Thriller';
    case War = 'War';
    case Western = 'Western';
    case RealityTv = 'Reality-TV';
    case TalkShow = 'Talk-Show';
    case GameShow = 'Game-Show';
}
