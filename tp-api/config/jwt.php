<?php

return [
    'secret' => env('JWT_SECRET', 'nova-admin-jwt-secret-change-me-please-use-32bytes+'),
    'ttl'    => (int) env('JWT_TTL', 7200),
    'issuer' => 'nova-admin',
];
