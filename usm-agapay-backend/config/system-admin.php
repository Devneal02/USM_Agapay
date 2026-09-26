<?php

return [
    // Inject bootstrap values through deployment secrets. Remove them and rebuild
    // the config cache after provisioning; reruns never reset existing admins.
    'email' => env('SYSTEM_ADMIN_EMAIL'),
    'password' => env('SYSTEM_ADMIN_PASSWORD'),
    'name' => env('SYSTEM_ADMIN_NAME', 'System Administrator'),
    'operator' => env('SYSTEM_ADMIN_OPERATOR'),
];
