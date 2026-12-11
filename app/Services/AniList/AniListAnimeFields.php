<?php

namespace App\Services\AniList;

/**
 * The fields of an anime that the app asks AniList for, as a GraphQL fragment. Every request for anime spreads it
 * (`...AnimeFields`), so `AniListAnimeData` always gets the same fields.
 */
final class AniListAnimeFields
{
    public const string FRAGMENT = <<<'GRAPHQL'
        fragment AnimeFields on Media {
          id
          idMal
          title { english romaji native }
          synonyms
          description(asHtml: false)
          coverImage { extraLarge }
          bannerImage
          trailer { id site }
          genres
          averageScore
          episodes
          seasonYear
        }
        GRAPHQL;
}
