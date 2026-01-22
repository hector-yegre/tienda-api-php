<?php
namespace Middleware;

use Core\JwtHelper;

class AuthJwt
{
    public static function verificar()
    {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

        if (!preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
            http_response_code(401);
            echo json_encode(['error' => 'Token no proporcionado']);
            exit;
        }

        $token = $matches[1];
        $payload = JwtHelper::verificar($token);

        if (!$payload || !isset($payload['usuario_id']) || $payload['exp'] < time()) {
            http_response_code(401);
            echo json_encode(['error' => 'Token inválido o expirado']);
            exit;
        }

        return $payload['usuario_id'];
    }
}
