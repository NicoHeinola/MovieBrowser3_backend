<?php

return [

    // AniList's GraphQL API, a free anime database: it answers without a key
    'api_url' => 'https://graphql.anilist.co',

    // AniList's website, whose anime pages (`/anime/16498`) are show template links
    'base_url' => 'https://anilist.co',

    // Seconds to wait for an answer before AniList counts as unavailable
    'timeout_seconds' => 10,

    // How long a page of anime is reused. AniList allows about 30 requests a minute, and the discover page asks for
    // several catalogs at once
    'cache_seconds' => 3600,

];
