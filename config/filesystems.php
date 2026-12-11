<?php

return [

    'disks' => [
        'base' => [
            'driver' => 'local',
            'root' => base_path(),
        ],
    ],

    'links' => [
        public_path('_static') => storage_path('app/public'),
    ],

];
