<?php

return [

    // The Pirate Bay's JSON API, which its own pages read
    'api_url' => 'https://apibay.org',

    // The site itself, for links to a torrent's page
    'site_url' => 'https://thepiratebay.org',

    // Seconds to wait for an answer before the search counts as unavailable
    'timeout_seconds' => 10,

    // How long a search result is reused, so sorting and filtering again doesn't ask the site again
    'cache_seconds' => 600,

    // The API sends only the info hash. The magnet link gets these trackers, the ones the site's own pages add.
    'trackers' => [
        'udp://tracker.opentrackr.org:1337/announce',
        'udp://open.stealth.si:80/announce',
        'udp://tracker.torrent.eu.org:451/announce',
        'udp://tracker.bittor.pw:1337/announce',
        'udp://public.popcorn-tracker.org:6969/announce',
        'udp://tracker.dler.org:6969/announce',
        'udp://exodus.desync.com:6969',
        'udp://open.demonii.com:1337/announce',
    ],

];
