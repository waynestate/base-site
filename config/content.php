<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Content Source Mode
    |--------------------------------------------------------------------------
    |
    | Controls where Base reads page, menu, promo, profile, news, and event data.
    | - 'legacy': Reads JSON files from storage/app/public and hits live APIs with cache.
    | - 'local':  Reads exclusively from the local synced content store (0 runtime API calls).
    |
    */
    'source' => env('CONTENT_SOURCE', 'legacy'),

    /*
    |--------------------------------------------------------------------------
    | Primary CMS Site ID
    |--------------------------------------------------------------------------
    |
    | The primary CMS site_id synced by `php artisan content:sync`.
    |
    */
    'site_id' => env('CONTENT_SITE_ID') !== null && env('CONTENT_SITE_ID') !== ''
        ? (int) env('CONTENT_SITE_ID')
        : null,

    /*
    |--------------------------------------------------------------------------
    | Database Connection
    |--------------------------------------------------------------------------
    |
    | Defaults to the application's default DB connection (sqlite locally,
    | mysql on Laravel Cloud).
    |
    */
    'connection' => env('CONTENT_DB_CONNECTION', env('DB_CONNECTION', 'sqlite')),

    /*
    |--------------------------------------------------------------------------
    | Signed CMS Webhook Configuration
    |--------------------------------------------------------------------------
    |
    | mode:
    | - 'after_response': Returns 202 immediately and pulls after response flush (no queue worker needed).
    | - 'queue': Dispatches SyncContentJob to the configured queue (e.g. Redis on Laravel Cloud).
    | - 'sync': Executes inline before returning (useful for local testing).
    |
    */
    'webhook' => [
        'secret' => env('CMS_WEBHOOK_SECRET', ''),
        'mode' => env('CMS_WEBHOOK_MODE', 'after_response'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Static Sitemap Path
    |--------------------------------------------------------------------------
    */
    'sitemap_path' => env('CONTENT_SITEMAP_PATH', public_path('sitemap.xml')),

    /*
    |--------------------------------------------------------------------------
    | Debug Headers
    |--------------------------------------------------------------------------
    */
    'debug_headers' => (bool) env('CONTENT_DEBUG_HEADERS', env('APP_DEBUG', false)),
];
