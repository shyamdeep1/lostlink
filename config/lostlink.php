<?php

declare(strict_types=1);

return [
    'item_default_status' => env('LOSTLINK_ITEM_STATUS', 'active'),
    'admin_email' => env('LOSTLINK_ADMIN_EMAIL', 'admin@lostlink.test'),
    'admin_password' => env('LOSTLINK_ADMIN_PASSWORD'),
    'chat_secret' => env('CHAT_SOCKET_SECRET'),
    'socket_url' => env('SOCKET_SERVER_URL', 'http://127.0.0.1:3001'),
];
