<?php

return [

    // Cinemeta, Stremio's free catalog of IMDb's movies and series: it answers in JSON, without a key
    'api_url' => 'https://v3-cinemeta.strem.io',

    // IMDb's website; a link to one of its title pages names the movie or series to ask Cinemeta about
    'imdb_url' => 'https://www.imdb.com',

    // Seconds to wait for an answer before Cinemeta counts as unavailable
    'timeout_seconds' => 10,

    // How long a catalog page is reused, so browsing the discover page again doesn't ask Cinemeta again
    'cache_seconds' => 3600,

];
