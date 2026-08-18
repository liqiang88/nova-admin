<?php
declare(strict_types=1);

namespace app\service;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use think\facade\Config;

class JwtService
{
    public static function encode(array $payload): string
    {
        $now = time();
        $ttl = (int) Config::get('jwt.ttl', 7200);
        $token = array_merge($payload, [
            'iss' => Config::get('jwt.issuer', 'nova-admin'),
            'iat' => $now,
            'exp' => $now + $ttl,
        ]);
        return JWT::encode($token, (string) Config::get('jwt.secret'), 'HS256');
    }

    public static function decode(string $token): object
    {
        return JWT::decode($token, new Key((string) Config::get('jwt.secret'), 'HS256'));
    }
}
