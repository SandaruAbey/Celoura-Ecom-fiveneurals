<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Neura Commerce Interface Bridge & Widget Configuration
    |--------------------------------------------------------------------------
    |
    | shop_token: Secret bearer token checked by /neura/v1/* endpoints.
    | currency:   Optional ISO-4217 override (defaults to Currency::base()->code).
    | chat_url:   Public base URL of the Neura API (e.g. http://localhost:8010).
    | chat_key:   Public widget key (fn_pk_...) locked to this store's origin.
    |
    */
    'shop_token' => env('NEURA_SHOP_TOKEN', ''),
    'currency' => env('NEURA_CURRENCY', ''),
    'chat_url' => env('NEURA_CHAT_URL', ''),
    'chat_key' => env('NEURA_CHAT_KEY', ''),
];
