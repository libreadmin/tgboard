<?php
/**
 * Created by PhpStorm.
 * Date: 2024/5/5 09:05
 */
return [
    'enabled' => env('TG_PROXY_ENABLED', false),
    'database' =>  env('TG_DATABASE', false),
    'http' => [
        [
            'address' => env('TG_PROXY_HTTP', '127.0.0.1'),
            'port' => env('TG_PROXY_HTTP_PORT', 7890),
            'username' => '',
            'password' => ''
        ]
    ],
    'socks' => [
        [
            'address' => env('TG_PROXY_SOCKS', '127.0.0.1'),
            'port' => env('TG_PROXY_SOCKS_PORT', 7890),
            'username' => '',
            'password' => ''
        ]
    ]
];
