<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            // Hosts that do not allow folder links keep uploads straight in public/storage (set by the web setup).
            'root' => env('PUBLIC_STORAGE_IN_PUBLIC', false) ? public_path('storage') : storage_path('app/public'),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        /*
         | Images on an ephemeral host (Vercel container, Heroku dyno): uploads are
         | written to Cloudinary and served from its CDN, so nothing is lost when
         | the instance is replaced. Paths in the database stay unchanged.
         */
        'cloudinary' => [
            'driver' => 'cloudinary',
            'cloud_name' => env('CLOUDINARY_CLOUD_NAME', ''),
            'api_key' => env('CLOUDINARY_API_KEY', ''),
            'api_secret' => env('CLOUDINARY_API_SECRET', ''),
            'folder' => env('CLOUDINARY_FOLDER', ''),
            // f_auto/q_auto: WebP/AVIF to the browser that supports it, then the
            // quality Cloudinary computes per image.
            'transform' => env('CLOUDINARY_TRANSFORM', 'f_auto,q_auto'),
            // Reads fall back to the copy baked into the image until it is synced.
            'local_fallback' => storage_path('app/public'),
            'fallback_url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage',
            // Uploads must never fail silently: a lost image is worse than an error.
            'throw' => true,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
