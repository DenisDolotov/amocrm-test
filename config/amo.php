<?php
return [
    'client_id'     => env('AMO_CLIENT_ID'),
    'client_secret' => env('AMO_CLIENT_SECRET'),
    'long_token'    => env('AMO_LONG_TOKEN'),
    'subdomain'     => env('AMO_SUBDOMAIN'),
    'base_url'      => 'https://' . env('AMO_SUBDOMAIN') . '.amocrm.ru',
    'redirect_uri'  => env('AMO_REDIRECT_URI'),
];
