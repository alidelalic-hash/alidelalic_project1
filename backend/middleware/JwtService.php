<?php

require_once __DIR__ . '/../config/config.php';
require_once dirname(__DIR__) . '/vendor/autoload.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JwtService
{
    public static function issue(array $user)
    {
        $secret = Config::JWT_SECRET();
        if (trim($secret) === '') {
            throw new RuntimeException('JWT_SECRET is not configured.');
        }

        $now = time();
        $ttl = Config::JWT_TTL();
        if ($ttl < 300) {
            $ttl = 3600;
        }

        $payload = [
            'iss' => Config::JWT_ISSUER(),
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + $ttl,
            'sub' => (string) $user['id'],
            'role' => self::normalizeRole($user['role'] ?? ''),
            'name' => $user['name'] ?? '',
        ];

        return JWT::encode($payload, $secret, 'HS256');
    }

    public static function verify($token)
    {
        $secret = Config::JWT_SECRET();
        if (trim($secret) === '') {
            throw new RuntimeException('JWT_SECRET is not configured.');
        }

        $payload = JWT::decode($token, new Key($secret, 'HS256'));
        $data = (array) $payload;

        if (($data['iss'] ?? '') !== Config::JWT_ISSUER()) {
            throw new UnexpectedValueException('Invalid token issuer.');
        }

        $id = filter_var($data['sub'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new UnexpectedValueException('Invalid token subject.');
        }

        return [
            'id' => (int) $id,
            'role' => self::normalizeRole($data['role'] ?? ''),
            'name' => (string) ($data['name'] ?? ''),
        ];
    }

    public static function normalizeRole($role)
    {
        return $role === 'admin' ? 'admin' : 'member';
    }
}
