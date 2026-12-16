<?php

return [

    'default' => env('CACHE_STORE', env('CACHE_DRIVER', 'file')),

    'prefix' => null,

    'ttl' => env('TTL', 600),

    'ttls' => [
        'profile' => env('CACHE_TTL_PROFILE', 86400),
        'menus' => env('CACHE_TTL_MENUS', 86400),
        'promos' => env('CACHE_TTL_PROMOS'),
        'article' => env('CACHE_TTL_ARTICLE', 604800),
        'articles' => env('CACHE_TTL_ARTICLES'),
        'calendar' => env('CACHE_TTL_CALENDAR'),
    ],

    'stale_ttl' => env('CACHE_STALE_TTL', 604800),

];
