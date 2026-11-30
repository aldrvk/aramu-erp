<?php

use Laravel\Fortify\Features;

return [

    'guard' => 'web',

    'passwords' => 'users',

    'username' => 'email',

    'email' => 'email',

    'lowercase_usernames' => true,

    'home' => '/',

    'prefix' => '',

    'domain' => null,

    'middleware' => ['web'],

    // Tanpa limiter route, Fortify memakai LoginRateLimiter (5 percobaan per email dan IP)
    // yang mengembalikan pesan di form login, bukan halaman galat 429.
    'limiters' => [
        'login' => null,
    ],

    'views' => true,

    'features' => [
        Features::updateProfileInformation(),
        Features::updatePasswords(),
    ],

];
