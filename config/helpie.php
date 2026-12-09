<?php

return [
    'admin_email' => env('HELPIE_ADMIN_EMAIL', 'admin@gmail.com'),
    'admin_password' => env('HELPIE_ADMIN_PASSWORD', 'admin'),
    'seed_demo' => env('HELPIE_SEED_DEMO', false),
    'local_otp_preview' => env('HELPIE_LOCAL_OTP_PREVIEW', false),
    'geocoder' => env('HELPIE_GEOCODER', 'https://photon.komoot.io'),
    'public_geocoding_fallback' => env('HELPIE_LOCALITY_FALLBACK', true),
    'map_tiles' => env('HELPIE_MAP_TILES', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
    'ice_servers' => json_decode(env('HELPIE_ICE_SERVERS', '[{"urls":"stun:stun.l.google.com:19302"}]'), true) ?? [],
];
