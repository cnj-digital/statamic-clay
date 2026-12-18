<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Master Switch
    |--------------------------------------------------------------------------
    |
    | When disabled, all Clay API endpoints return 503 Service Unavailable.
    |
    */
    'enabled' => (bool) env('CLAY_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Optional Environment Secret Override
    |--------------------------------------------------------------------------
    |
    | When set, this secret takes precedence over the encrypted connection
    | stored in storage/app/clay/connection.json (useful for stateless or
    | multi-replica deployments). Leave empty to use 1-click CP pairing.
    |
    */
    'secret' => env('CLAY_SECRET', env('CLAY_PREVIEW_SECRET')),

    /*
    |--------------------------------------------------------------------------
    | Default Feature Toggles
    |--------------------------------------------------------------------------
    |
    | All capabilities are enabled by default and can also be toggled from
    | Statamic Control Panel -> Tools -> Clay without redeploying.
    |
    */
    'preview_enabled' => (bool) env('CLAY_PREVIEW_ENABLED', true),
    'entry_read_enabled' => (bool) env('CLAY_ENTRY_READ_ENABLED', true),
    'apply_enabled' => (bool) env('CLAY_APPLY_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Apply Mode
    |--------------------------------------------------------------------------
    |
    | Supported: "auto", "draft", "publish"
    | - "auto": creates a Working Copy when Statamic Revisions are enabled on
    |   the collection; otherwise saves and publishes directly.
    | - "draft": requires Revisions to be enabled on the collection.
    | - "publish": saves and publishes directly.
    |
    */
    'apply_mode' => (string) env('CLAY_APPLY_MODE', 'auto'),

    /*
    |--------------------------------------------------------------------------
    | Allowed Collections & Blocked Fields
    |--------------------------------------------------------------------------
    |
    | Use ['*'] to allow all collections, or pass specific handles such as
    | ['pages', 'articles']. Structural fields are always blocked from remote
    | mutation for safety.
    |
    */
    'allowed_collections' => ['*'],

    'blocked_fields' => [
        'id',
        'slug',
        'blueprint',
        'published',
        'template',
        'layout',
        'origin',
        'mount',
        'order',
        'updated_at',
        'updated_by',
    ],

    /*
    |--------------------------------------------------------------------------
    | Encrypted Connection File Path
    |--------------------------------------------------------------------------
    */
    'storage_path' => storage_path('app/clay/connection.json'),
];
