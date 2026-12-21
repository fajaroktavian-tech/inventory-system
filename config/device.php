<?php

return [
    // Token bersama yang dikirim script heartbeat dari tiap komputer
    // operasional. Isi di .env server, jangan commit nilainya.
    'heartbeat_token' => env('DEVICE_HEARTBEAT_TOKEN'),
];
